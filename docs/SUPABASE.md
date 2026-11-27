# Sidewalk Hazard Monitor: how the data flows

RobotHack 2026. The robot's sensor suite sends one JSON record every 200 ms (5 Hz) over USB serial
(format: *Serial Record Format Specification*, schema `rh26` v1). A Python script on the laptop stores
every record in **Supabase**. The **website** (PHP) reads Supabase on the server; the browser only talks to the website.

```
Arduino Mega ──USB serial──▶ Python bridge ──writes──▶ Supabase ◀──reads── PHP website ◀──polls 1/s── Browser
  JSON lines, 5 Hz            secret key                Postgres + Storage   publishable key      no key, no Supabase
```

## 1. Supabase: the shared database

Project: `https://wlgencggupxqtqmflydr.supabase.co`. Everything is created by `database/schema.sql`
(Supabase → SQL Editor → paste → Run; safe to run again).

| Part | What it holds |
|---|---|
| `sessions` | One row per run: `name`, `source` (`bench`/`field`), `schema_ver`, `started_at`, `ended_at`. |
| `readings` | One row per record. The spec's raw integers unchanged (`seq`, `t_ms`, `fix`, `lat_e7` … `slip`, `truth`) and the sensor team's peak acceleration `ax_pk_mg`, `ay_pk_mg`, `az_pk_mg` (not in spec v1; added by `database/add_peak_accel.sql`), plus `received_at` (laptop clock) and what the bridge derives: `reflectance`, `surface_pred`, `fault_flags`. `(session_id, seq)` is unique, so re-sending a record is harmless. |
| `frames` | One row per camera photo: `captured_at`, `path` in the bucket, nearest record `seq`, `offset_ms`. |
| `sim_runs`, `sim_predictions` | Gazebo simulation results (camera + sensor fusion, risk level), uploaded by `bridge/import_sim.py`. Created by `database/add_simulation.sql`. |
| Storage bucket `frames` | The photo files (public URLs). |
| Realtime | `readings` and `frames` are in the Realtime publication. The website does not use it now (it polls), but it can later. |

**Keys and security.** Supabase has two keys:

- **Publishable key** (`sb_publishable_…`): in `config/local.php`, used **only by PHP on the server**. It never appears in a page. Row Level Security also limits it to reading.
- **Secret key** (`sb_secret_…`): **only** on the robot laptop, used by the Python bridge. It bypasses all security. Never put it in the website, git or chat.

## 2. Python bridge: the only writer

Runs on the laptop next to the robot. The spec defines what it reads; the website only depends on what it writes.
Script: `bridge/bridge.py` (Python 3, standard library only; `pyserial` only for the real robot).
Settings go in `~/.robohack-bridge.env`, outside the website folder (copy `bridge/env.example`).

```
python3 bridge/bridge.py --replay ~/Documents/sample_records.jsonl     # recorded file, real speed
python3 bridge/bridge.py --replay FILE --dry-run --speed 0 -v           # no Supabase, print rows
python3 bridge/bridge.py --port /dev/cu.usbmodem1101                     # the robot
```

Other options: `--speed 10`, `--loop`, `--name`, `--truth-as-prediction`. The last one is test only: it colours the map from the bench label while the sensors are placeholders.
The classifier thresholds at the top of `bridge.py` are provisional and need tuning on the bench.

What it does:

1. **Read** the serial port at 115200 baud, 8N1, one line at a time.
2. **Filter** lines. Skip lines starting with `#` and anything that is not valid JSON (spec 2.2).
3. **Header** `{"schema":"rh26","ver":1}` is not a record. It means the controller (re)started and `seq` restarts at 0, so **insert a new `sessions` row** and write to it from then on. Otherwise a reset would overwrite the earlier rows.
4. **Store each record** in `readings` (upsert on `session_id, seq`), adding:
   - `received_at`: laptop time on arrival. `t_ms` wraps and is not wall-clock time.
   - `temp_c100` = `null` if the sensor sent 8500 (its 85 °C power-on value).
   - `reflectance` = `(opt_a − opt_d) / (opt_b − opt_d)`, `null` if the denominator is ≤ 0.
   - `surface_pred`: classifier result, one of `dry | wet | salted | ice | snow | unknown`. It uses impedance, reflectance and temperature. Impedance alone cannot separate dry/ice/snow (spec Table 3). **`truth` must never be a classifier input** (spec 5.1); store it only to score the classifier.
   - `fault_flags`: e.g. `{z_saturated, opt_dead}` for dead or saturated channels (spec 5.3). Never drop a bad record; store it with nulls and flags.
5. **Camera** (spec 6): upload each frame to the `frames` bucket, then insert a `frames` row with the nearest record's `seq` and the time difference in `offset_ms`.
6. Settings (`SUPABASE_URL`, `SUPABASE_SECRET_KEY`, `SERIAL_PORT`) come from `~/.robohack-bridge.env` in the home folder, never a file next to the script.

## 3. Website: PHP does the work

PHP (ServBay, `https://robohack.local`) reads Supabase, decodes the values and renders the HTML.
The browser receives no Supabase URL or key.

- **`app/Core/Supabase.php`**: tiny REST client (curl) with the key, server side only.
- **`app/Models/Telemetry.php`**, once per request:
  - picks the session: the newest, or `?session=<id>` to pin one;
  - fetches only the readings it hasn't seen (`id > last id`) and caches the session on the server (system temp folder, `robohack-cache/`), so each poll costs one small query;
  - decodes raw integers to real units (spec Table 1);
  - decides the link status.
- **`app/Models/Overview.php`** computes the Overview:
  - KPIs, run time on the current surface, lost records (gaps in `seq`);
  - hazard events and the 4-minute timeline;
  - the four charts as finished SVG paths. Hovering a chart shows values through SVG tooltips, with no JavaScript.
- **`app/Views/partials/*.php`**: each refreshable part of a page (KPI tiles, charts, events, camera, Live Map detail, header pill, footer).
- **Endpoints:**
  - `GET /api/overview` and `GET /api/livemap` return those parts, freshly rendered, plus new map points;
  - `GET /api/livemap/point?seq=N` returns the detail panel for a clicked point.
- **Browser JavaScript, only what PHP can't do:**
  - `live.js` asks the endpoint once a second and swaps in the returned HTML. If the bridge started a new session, it reloads the page.
  - `track.js`, `livemap.js` and `overview.js` draw the trail on the Leaflet maps and handle the map buttons and layer toggles.
- **Simulation layer** (Live Map): `app/Models/Simulation.php` sends the newest run's points with each poll; clicking one shows `partials/sim_detail.php`.
- **Chart window** (Live 60 s / 5 min / Session) is a plain link, `?window=60|300|session`.
- **Header pill**, the connection status shown on every page:

| Pill | Meaning |
|---|---|
| **Live · 5.0 Hz** | New readings arrived within the last 3 s. |
| **No data N s** | Nothing new for more than 3 s (bridge stopped, cable, robot off). |
| **Not live** | An old session is shown; nothing new since the page opened. |
| **Waiting for data** | Connected, no session yet. |
| **Setup needed** | Tables missing. Run `database/schema.sql`, then reload. |
| **Supabase error** | See the PHP error log (`[telemetry]` lines). |

The footer shows schema version, record rate and last `seq`. Times are shown in Europe/Riga (`config/config.php`).

## 4. Quick checks

- **Database reachable:** `curl "$URL/rest/v1/sessions?select=*" -H "apikey: $PUBLISHABLE_KEY"` returns `[]` or rows, not an error.
- **Live updates:** with the website open, insert a row into `readings` in the Supabase Table Editor. It appears within about a second.
- **Files:**
  - `config/local.php`: URL and keys;
  - `database/schema.sql`: database;
  - `app/Models/`: data and calculations;
  - `app/Views/partials/`: page parts;
  - `public/js/`: polling and maps only.
- **Note:** ServBay runs Caddy, which ignores `.htaccess`. Files like `database/schema.sql` can be downloaded from the site. There are no secrets in them, but don't add any there.
