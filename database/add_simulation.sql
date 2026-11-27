-- Simulation results (Gazebo robot: camera + emulated sensors + fusion -> risk), uploaded by
-- bridge/import_sim.py from hazard_log.jsonl / hazard_log.csv. Shown as a layer on the Live Map.
-- Run once in Supabase -> SQL Editor. Safe to run again; existing data is kept.

-- one row per simulation run (the log's seq restarts at 0 for every run)
create table if not exists public.sim_runs (
  id           bigint generated always as identity primary key,
  run_key      text        not null unique,             -- fingerprint of the run's first line, so re-imports don't duplicate
  name         text        not null,
  source_file  text,
  started_at   timestamptz not null default now(),
  ended_at     timestamptz,
  tiles        jsonb                                    -- simulated surface tiles: [{surface, south, west, north, east}]
);

-- one row per 200 ms fusion result
create table if not exists public.sim_predictions (
  id            bigint generated always as identity primary key,
  run_id        bigint      not null references public.sim_runs (id) on delete cascade,
  seq           bigint      not null,
  received_at   timestamptz not null default now(),     -- upload time
  t_s           double precision,                       -- simulation clock, seconds
  lat           double precision,
  lon           double precision,
  odom_x        real,                                   -- position in the simulated world, metres
  odom_y        real,
  odom_yaw      real,
  surface       text check (surface in ('dry', 'wet', 'salted', 'ice', 'snow')),   -- fused camera + sensors
  confidence    real,
  risk_level    text check (risk_level in ('low', 'medium', 'high', 'critical')),
  risk_score    smallint,                               -- 0-100 (newer logs only)
  camera_class  text,
  camera_conf   real,
  sensor_class  text,
  sensor_conf   real,
  disagreement  boolean,                                -- camera and sensors disagree
  slip          boolean,
  refreeze_risk boolean,
  temp_c        real,
  gt_label      text,                                   -- correct answer from the simulated world
  unique (run_id, seq)
);
create index if not exists sim_predictions_run_seq on public.sim_predictions (run_id, seq);

-- website (publishable key) may only read; the importer uses the secret key
alter table public.sim_runs        enable row level security;
alter table public.sim_predictions enable row level security;
drop policy if exists "read sim runs"        on public.sim_runs;
drop policy if exists "read sim predictions" on public.sim_predictions;
create policy "read sim runs"        on public.sim_runs        for select to anon, authenticated using (true);
create policy "read sim predictions" on public.sim_predictions for select to anon, authenticated using (true);
grant select on public.sim_runs, public.sim_predictions to anon, authenticated;
grant select, insert, update, delete on public.sim_runs, public.sim_predictions to service_role;

-- tell the REST API about the new tables right away
notify pgrst, 'reload schema';
