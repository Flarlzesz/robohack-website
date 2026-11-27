-- RoboHack: Supabase setup for the live map.
-- Run once: Supabase dashboard -> SQL Editor -> paste -> Run.  Safe to run again.
--
-- Who can do what
--   browser (publishable key, role anon)   read-only: sessions, readings, frames, and photos in the 'frames' bucket
--   Python bridge (secret key, role service_role; keep it on the laptop only)
--                           the only one that writes. It bypasses RLS, so no write policies exist on purpose.

-- ---------------------------------------------------------------- sessions
create table if not exists public.sessions (
  id          bigint generated always as identity primary key,
  name        text        not null,                       -- e.g. 'Riga test route'
  source      text        not null default 'bench' check (source in ('bench', 'field')),
  schema_ver  int         not null default 1,             -- "ver" from the {"schema":"rh26","ver":1} header
  started_at  timestamptz not null default now(),
  ended_at    timestamptz
);

-- ---------------------------------------------------------------- readings
-- One row per 200 ms record. Raw integers exactly as in the serial spec (scaling happens in code),
-- plus what the bridge derives from them.
-- Spec 2.2 / 5.3: any value may be null and dead or saturated channels are injected on purpose,
-- so columns that come from the hardware accept null and have no CHECK: a bad record must still be stored.
create table if not exists public.readings (
  id            bigint generated always as identity primary key,
  session_id    bigint      not null references public.sessions (id) on delete cascade,
  seq           bigint      not null,                     -- uint32 in the spec, so bigint
  received_at   timestamptz not null,                     -- laptop clock on arrival (t_ms wraps and is not wall time)
  t_ms          bigint,
  fix           smallint,                                 -- 0 none, 1 GPS, 2 DGPS, 4 RTK fixed, 5 RTK float
  lat_e7        integer,                                  -- degrees x 1e7, null when fix = 0
  lon_e7        integer,
  z_mv          integer,
  opt_a         integer,
  opt_b         integer,
  opt_d         integer,
  temp_c100     smallint,                                 -- null if sensor absent / 85 C power-on value
  ax_mg         smallint,
  ay_mg         smallint,
  az_mg         smallint,
  slip          smallint,                                 -- 0 or 1
  ax_pk_mg      smallint,                                 -- peak |acceleration| since the previous record (not in spec v1)
  ay_pk_mg      smallint,
  az_pk_mg      smallint,
  -- derived by the bridge
  reflectance   real,                                     -- (opt_a - opt_d) / (opt_b - opt_d), null if denominator is 0
  surface_pred  text check (surface_pred in ('dry', 'wet', 'salted', 'ice', 'snow', 'unknown')),
  fault_flags   text[]      not null default '{}',        -- e.g. {'z_saturated','opt_dead'}
  -- test bench only: for scoring the classifier, never an input to it
  truth         text,                                     -- dry | wet | salted | ice | snow
  unique (session_id, seq)                                -- makes bridge retries idempotent (upsert)
);
create index if not exists readings_session_time on public.readings (session_id, received_at);
-- for databases created before the peak columns existed
alter table public.readings add column if not exists ax_pk_mg smallint,
                            add column if not exists ay_pk_mg smallint,
                            add column if not exists az_pk_mg smallint;

-- ---------------------------------------------------------------- frames (camera photos)
-- The image file lives in Storage; this row says which record it belongs to.
create table if not exists public.frames (
  id           bigint generated always as identity primary key,
  session_id   bigint      not null references public.sessions (id) on delete cascade,
  captured_at  timestamptz not null,
  seq          bigint,                                    -- nearest record, matched by the bridge
  offset_ms    int,                                       -- frame time minus record time (the "+23 ms" in the UI)
  path         text        not null,                      -- object path inside the 'frames' bucket
  unique (session_id, path)
);
create index if not exists frames_session_seq on public.frames (session_id, seq);

-- ---------------------------------------------------------------- row level security
alter table public.sessions enable row level security;
alter table public.readings enable row level security;
alter table public.frames   enable row level security;

drop policy if exists "read sessions" on public.sessions;
drop policy if exists "read readings" on public.readings;
drop policy if exists "read frames"   on public.frames;
create policy "read sessions" on public.sessions for select to anon, authenticated using (true);
create policy "read readings" on public.readings for select to anon, authenticated using (true);
create policy "read frames"   on public.frames   for select to anon, authenticated using (true);

-- ---------------------------------------------------------------- grants
-- New Supabase projects no longer expose tables to the API automatically (changelog, April/May 2026),
-- so the access is granted explicitly: read-only for the browser, full access for the bridge.
-- RLS above still decides which rows the browser may read.
grant select on public.sessions, public.readings, public.frames to anon, authenticated;
grant select, insert, update, delete on public.sessions, public.readings, public.frames to service_role;

-- ---------------------------------------------------------------- realtime
-- Postgres Changes only streams tables that are in this publication.
do $$
begin
  if not exists (select 1 from pg_publication_tables
                 where pubname = 'supabase_realtime' and schemaname = 'public' and tablename = 'readings') then
    alter publication supabase_realtime add table public.readings;
  end if;
  if not exists (select 1 from pg_publication_tables
                 where pubname = 'supabase_realtime' and schemaname = 'public' and tablename = 'frames') then
    alter publication supabase_realtime add table public.frames;
  end if;
end $$;

-- ---------------------------------------------------------------- photo storage
-- Public bucket: anyone with a photo's URL can view it, uploads need the service_role key.
-- Fine for the hackathon; photos can show passers-by, so make it private (and use signed URLs)
-- before this ever runs outside the event.
insert into storage.buckets (id, name, public)
values ('frames', 'frames', true)
on conflict (id) do nothing;

-- ---------------------------------------------------------------- first session (optional)
-- insert into public.sessions (name, source) values ('Riga test route', 'bench') returning id;

-- ---------------------------------------------------------------- simulation results
-- The Gazebo simulation tables (sim_runs, sim_predictions) are in database/add_simulation.sql.
