#!/usr/bin/env python3
"""
RoboHack 2026: upload Gazebo simulation results to Supabase, for the "Simulation" layer on the Live Map.

Reads the simulation's hazard log (hazard_log.jsonl or hazard_log.csv, one fusion result every 200 ms)
and stores it in the sim_runs / sim_predictions tables (database/add_simulation.sql).

  Upload a finished log once:
      python3 import_sim.py ~/winter_robot_ws/hazard_log.jsonl
  Keep watching the log while the simulation runs (live on the map), Ctrl+C to stop:
      python3 import_sim.py ~/winter_robot_ws/hazard_log.jsonl --follow
  Only check the file, upload nothing:
      python3 import_sim.py hazard_log.jsonl --dry-run

- The log's seq restarts at 0 for every simulation run; each run becomes its own sim_runs row.
- Importing the same file again does not create duplicates (runs are recognised by their first line).
- current_map_layout.json next to the log (or --layout FILE) is uploaded as the surface tiles of the
  latest run, converted to map coordinates the same way the simulation converts positions.
- Settings (SUPABASE_URL, SUPABASE_SECRET_KEY) come from ~/.robohack-bridge.env, like bridge.py.
  Standard library only; bridge.py must be in the same folder.
"""
import argparse
import csv
import hashlib
import json
import math
import os
import signal
import sys
import time

from bridge import Supabase, load_env, log, now_iso

# Same projection as the simulation (sensor_emulator_node.py): x -> east, y -> north
REF_LAT, REF_LON = 56.9496, 24.1052
M_PER_DEG_LAT = 111320.0
M_PER_DEG_LON = M_PER_DEG_LAT * math.cos(math.radians(REF_LAT))

SURFACES = ("dry", "wet", "salted", "ice", "snow")
RISKS = ("low", "medium", "high", "critical")
BATCH = 500


def num(x):
    """Number or None (CSV gives strings; '', 'None', 'nan' mean no value)."""
    if x is None or isinstance(x, bool):
        return None
    try:
        v = float(x)
    except (TypeError, ValueError):
        return None
    return None if math.isnan(v) or math.isinf(v) else v


def flag(x):
    if isinstance(x, bool):
        return x
    if x is None:
        return None
    s = str(x).strip().lower()
    return True if s in ("true", "1", "yes") else False if s in ("false", "0", "no") else None


def label(x, allowed):
    s = str(x).strip().lower() if x is not None else ""
    return s if s in allowed else None


def to_row(rec):
    """One log record (JSONL or CSV) -> a sim_predictions row. None if it has no seq."""
    seq = num(rec.get("seq"))
    if seq is None:
        return None
    lat, lon = num(rec.get("gnss_lat")), num(rec.get("gnss_lon"))
    x, y = num(rec.get("odom_x")), num(rec.get("odom_y"))
    if num(rec.get("gnss_fix")) == 0:
        lat = lon = None
    if (lat is None or lon is None) and x is not None and y is not None:
        lat, lon = REF_LAT + y / M_PER_DEG_LAT, REF_LON + x / M_PER_DEG_LON   # same projection, no jitter
    score = num(rec.get("risk_score"))
    conf = rec.get("confidence", rec.get("fused_confidence"))
    return {
        "seq": int(seq),
        "t_s": num(rec.get("timestamp")),
        "lat": lat, "lon": lon,
        "odom_x": x, "odom_y": y, "odom_yaw": num(rec.get("odom_yaw")),
        "surface": label(rec.get("surface_class", rec.get("fused_class")), SURFACES),
        "confidence": num(conf),
        "risk_level": label(rec.get("risk_level"), RISKS),
        "risk_score": None if score is None else max(0, min(100, round(score))),
        "camera_class": label(rec.get("camera_class"), SURFACES),
        "camera_conf": num(rec.get("camera_confidence")),
        "sensor_class": label(rec.get("sensor_class"), SURFACES),
        "sensor_conf": num(rec.get("sensor_confidence")),
        "disagreement": flag(rec.get("disagreement")),
        "slip": flag(rec.get("slip_flag")),
        "refreeze_risk": flag(rec.get("refreeze_risk")),
        "temp_c": num(rec.get("temp_c")),
        "gt_label": label(rec.get("gt_label"), SURFACES),
    }


def load_tiles(path):
    """current_map_layout.json -> [{surface, south, west, north, east}] in map coordinates."""
    if not path or not os.path.isfile(path):
        return None
    try:
        with open(path, encoding="utf-8") as f:
            layout = json.load(f)
        tiles = []
        for p in layout.get("patches", []):
            half = float(p["size"]) / 2
            x, y = float(p["x"]), float(p["y"])
            tiles.append({
                "surface": label(p.get("surface"), SURFACES) or "unknown",
                "south": round(REF_LAT + (y - half) / M_PER_DEG_LAT, 8),
                "north": round(REF_LAT + (y + half) / M_PER_DEG_LAT, 8),
                "west": round(REF_LON + (x - half) / M_PER_DEG_LON, 8),
                "east": round(REF_LON + (x + half) / M_PER_DEG_LON, 8),
            })
        return tiles
    except (OSError, ValueError, KeyError, TypeError) as e:
        log(f"WARNING: could not read the layout {path}: {e}")
        return None


class LineParser:
    """Turns lines of a .jsonl or .csv hazard log into dicts (CSV: the header line names the columns)."""

    def __init__(self):
        self.header = None

    def parse(self, line):
        line = line.strip()
        if not line or line.startswith("#"):
            return None
        if line.startswith("{"):
            try:
                rec = json.loads(line)
            except ValueError:
                return None
            return rec if isinstance(rec, dict) else None
        cells = next(csv.reader([line]))
        if "seq" in cells:                       # (repeated) CSV header
            self.header = [c.strip() for c in cells]
            return None
        if not self.header or len(cells) != len(self.header):
            return None
        return dict(zip(self.header, cells))


class Importer:
    def __init__(self, db, args):
        self.db, self.args = db, args
        self.base = args.name or os.path.splitext(os.path.basename(args.file))[0]
        self.run_id = None
        self.run_no = 0
        self.last_seq = None
        self.pending = []
        self.last_flush = time.time()
        self.stats = []                          # per run: {name, rows, risk counts, correct, scored}

    # ---- runs
    def start_run(self, first_line, tiles=None):
        self.flush()
        self.end_run()
        self.run_no += 1
        name = f"{self.base} · run {self.run_no}"
        body = {"run_key": hashlib.sha1(first_line.strip().encode()).hexdigest(),
                "name": name, "source_file": os.path.basename(self.args.file)}
        if tiles is not None:
            body["tiles"] = tiles
        if self.args.dry_run:
            self.run_id = self.run_no
        else:
            rows = self.retry(lambda: self.db.request("POST", "sim_runs?on_conflict=run_key", body,
                                                      prefer="resolution=merge-duplicates,return=representation"))
            self.run_id = rows[0]["id"]
        self.stats.append({"name": name, "rows": 0, "risk": dict.fromkeys(RISKS, 0), "correct": 0, "scored": 0})
        log(f"run {self.run_no}: sim_runs #{self.run_id}")

    def end_run(self):
        if self.run_id is not None and not self.args.dry_run:
            rid = self.run_id
            self.retry(lambda: self.db.request("PATCH", f"sim_runs?id=eq.{rid}", {"ended_at": now_iso()},
                                               prefer="return=minimal"))
        self.run_id = None

    def set_tiles(self, tiles):
        if tiles is None or self.run_id is None:
            return
        log(f"surface tiles ({len(tiles)}) attached to run {self.run_no}")
        if not self.args.dry_run:
            rid = self.run_id
            self.retry(lambda: self.db.request("PATCH", f"sim_runs?id=eq.{rid}", {"tiles": tiles},
                                               prefer="return=minimal"))

    # ---- rows
    def add(self, line, rec, live):
        row = to_row(rec)
        if row is None:
            return
        if self.run_id is None or self.last_seq is None or row["seq"] <= self.last_seq:
            self.start_run(line, load_tiles(self.layout_path()) if live else None)
        self.last_seq = row["seq"]
        row["run_id"] = self.run_id
        self.pending.append(row)
        s = self.stats[-1]
        s["rows"] += 1
        if row["risk_level"]:
            s["risk"][row["risk_level"]] += 1
        if row["gt_label"] and row["surface"]:
            s["scored"] += 1
            s["correct"] += row["surface"] == row["gt_label"]
        if len(self.pending) >= BATCH:
            self.flush()

    def flush(self):
        rows, self.pending = self.pending, []
        self.last_flush = time.time()
        if not rows:
            return
        if self.args.dry_run:
            if self.args.verbose:
                for r in rows:
                    print("   ", json.dumps(r, separators=(",", ":")))
            return
        # same columns in every row of a batch (PostgREST requirement): to_row always returns all keys
        self.retry(lambda: self.db.request("POST", "sim_predictions?on_conflict=run_id,seq", rows,
                                           prefer="resolution=merge-duplicates,return=minimal"))

    def retry(self, fn):
        while True:
            try:
                return fn()
            except Exception as e:                 # network / API error: wait and try again
                msg = str(e)
                if "PGRST205" in msg or "42P01" in msg:
                    sys.exit("The simulation tables are missing. Run database/add_simulation.sql in Supabase first.")
                log(f"upload failed, retrying in 3 s: {msg[:200]}")
                time.sleep(3)

    def layout_path(self):
        if self.args.layout:
            return os.path.expanduser(self.args.layout)
        return os.path.join(os.path.dirname(os.path.abspath(self.args.file)), "current_map_layout.json")

    # ---- reading the file
    def run(self):
        path = self.args.file
        parser = LineParser()
        f = open(path, encoding="utf-8", errors="replace")
        partial = ""
        caught_up = False
        try:
            while True:
                chunk = f.readline()
                if chunk.endswith("\n"):
                    line, partial = partial + chunk, ""
                    rec = parser.parse(line)
                    if rec is not None:
                        self.add(line, rec, live=caught_up)
                    if caught_up and time.time() - self.last_flush > 0.5:
                        self.flush()
                    continue
                partial += chunk                     # end of file (maybe half a line still being written)
                if not caught_up:
                    caught_up = True
                    self.flush()
                    self.set_tiles(load_tiles(self.layout_path()))
                    self.report()
                    if not self.args.follow:
                        return
                    log("following the log for new lines (Ctrl+C to stop)")
                self.flush()
                time.sleep(0.5)
                if os.path.getsize(path) < f.tell():   # the simulation started a new, empty log file
                    log("log file was restarted, reading it from the top")
                    f.close()
                    f = open(path, encoding="utf-8", errors="replace")
                    partial, parser = "", LineParser()
                    self.last_seq = None
        except KeyboardInterrupt:
            log("stopping...")
        finally:
            f.close()
            self.flush()
            self.end_run()
            if self.args.follow:
                self.report()

    def report(self):
        for s in self.stats:
            risk = ", ".join(f"{k} {v}" for k, v in s["risk"].items() if v)
            acc = f", correct {100 * s['correct'] / s['scored']:.1f}%" if s["scored"] else ""
            log(f"{s['name']}: {s['rows']} rows ({risk or 'no risk levels'}{acc})")
        log(("checked" if self.args.dry_run else "uploaded") + f" {sum(s['rows'] for s in self.stats)} rows "
            f"in {len(self.stats)} run(s)" + (" (dry run, nothing sent)" if self.args.dry_run else ""))


def main():
    p = argparse.ArgumentParser(description="Upload Gazebo simulation results (hazard_log.jsonl/.csv) to Supabase.")
    p.add_argument("file", help="hazard_log.jsonl or hazard_log.csv")
    p.add_argument("--follow", action="store_true", help="keep watching the file and upload new lines live")
    p.add_argument("--layout", help="surface layout JSON (default: current_map_layout.json next to the log)")
    p.add_argument("--name", help="run name shown on the website (default: the file name)")
    p.add_argument("--dry-run", action="store_true", help="only read and check the file, upload nothing")
    p.add_argument("--env", default=os.path.expanduser("~/.robohack-bridge.env"), help="settings file")
    p.add_argument("-v", "--verbose", action="store_true", help="with --dry-run: print every row")
    args = p.parse_args()
    args.file = os.path.expanduser(args.file)
    if not os.path.isfile(args.file):
        sys.exit(f"File not found: {args.file}")

    db = None
    if not args.dry_run:
        env = load_env(args.env)
        url, key = env.get("SUPABASE_URL"), env.get("SUPABASE_SECRET_KEY")
        if not url or not key:
            sys.exit(f"SUPABASE_URL and SUPABASE_SECRET_KEY are missing. Put them in {args.env} "
                     f"(see env.example), or run with --dry-run.")
        if key.startswith("sb_publishable_"):
            sys.exit("That is the publishable (read-only) key. The importer needs the SECRET key (sb_secret_...).")
        db = Supabase(url, key)
        try:
            db.request("GET", "sim_runs?select=id&limit=1")
        except Exception as e:
            if "PGRST205" in str(e) or "42P01" in str(e):
                sys.exit("The simulation tables are missing. Run database/add_simulation.sql in Supabase first.")
            sys.exit(f"Cannot use Supabase: {e}")

    def interrupt(*_):
        raise KeyboardInterrupt
    signal.signal(signal.SIGINT, interrupt)        # Ctrl+C, also when started in the background
    signal.signal(signal.SIGTERM, interrupt)       # closing the terminal / kill: still finish cleanly
    log(f"reading {args.file}" + (" (dry run)" if args.dry_run else ""))
    Importer(db, args).run()


if __name__ == "__main__":
    main()
