-- RoboHack test data covering the spec's scenarios.
-- Run in Supabase -> SQL Editor AFTER schema.sql. Safe to run again: earlier test sessions are deleted first.
-- Remove it all later with:   delete from public.sessions where name like 'TEST %';

delete from public.sessions where name like 'TEST %';

-- ------------------------------------------------------------------ session 1: ends in a controller reset
-- 3 min of dry/wet. The next session starts again at seq 0 (spec: header line = restart).
insert into public.sessions (name, source, schema_ver, started_at, ended_at)
values ('TEST before reset', 'bench', 1, now() - interval '16 minutes', now() - interval '12 minutes');

insert into public.readings (session_id, seq, received_at, t_ms, fix, lat_e7, lon_e7, z_mv, opt_a, opt_b, opt_d,
                             temp_c100, ax_mg, ay_mg, az_mg, slip, reflectance, surface_pred, fault_flags, truth)
select s.id, i, now() - interval '15 minutes' + i * interval '200 ms', 1200 + i * 200, 1,
       round((56.9480 + i * 0.0000015) * 1e7)::int, round((24.1100 - i * 0.0000020) * 1e7)::int,
       case when (i / 150) % 2 = 0 then 25 else 450 end,
       case when (i / 150) % 2 = 0 then 1500 else 1900 end,
       case when (i / 150) % 2 = 0 then 1480 else 1420 end,
       40, 250, 10, -2, 1001, 0,
       case when (i / 150) % 2 = 0 then round(1460 / 1440.0, 3) else round(1860 / 1380.0, 3) end,
       case when (i / 150) % 2 = 0 then 'dry' else 'wet' end, '{}',
       case when (i / 150) % 2 = 0 then 'dry' else 'wet' end
from public.sessions s, generate_series(0, 899) i
where s.name = 'TEST before reset';

-- ------------------------------------------------------------------ session 2: every scenario, 10 minutes
-- Newest session, so the website shows it by default. Phases (seconds from start):
--   0-300    dry, wet, salted, ice (with slips), snow; GNSS fix types 1, 2, 4, 5
--   300-330  GNSS dropout: fix 0, lat/lon null                 (spec 5.3)
--   330-375  temperature null: sensor absent / 85 C power-on   (spec Table 2)
--   375-405  dead optical channel -> reflectance null          (spec 5.3)
--   405-435  saturated impedance channel (2047 mV)             (spec 5.3)
--   435-465  misclassified: truth ice, prediction dry          (spec Table 3 overlap)
--   465-480  impedance between the assumed bands (~200 mV)
--   480-540  lost records: every 7th seq missing + a 5 s gap
--   540-600  salted with slip bursts and acceleration spikes
insert into public.sessions (name, source, schema_ver, started_at)
values ('TEST all scenarios', 'bench', 1, now() - interval '10 minutes');

with phases (phase, t0, t1, truth, pred, fix, z_lo, z_hi, a, b, d, temp, faults) as (values
  ('dry',           0,   60, 'dry',    'dry',     1,   10,   50, 1500, 1480, 40,  350, '{}'::text[]),
  ('wet',           60,  120, 'wet',    'wet',     2,  300,  600, 1900, 1420, 40,  180, '{}'),
  ('salted',        120, 180, 'salted', 'salted',  4,  800, 1500, 1830, 1215, 42, -235, '{}'),
  ('ice',           180, 240, 'ice',    'ice',     5,   20,   80,  900, 1440, 40, -400, '{}'),
  ('snow',          240, 300, 'snow',   'snow',    1,   30,  100, 1650, 1430, 40, -300, '{}'),
  ('gnss_dropout',  300, 330, 'wet',    'wet',     0,  300,  600, 1900, 1420, 40,  150, '{}'),
  ('temp_absent',   330, 360, 'dry',    'dry',     1,   10,   50, 1500, 1480, 40, null, '{temp_absent}'),
  ('temp_power_on', 360, 375, 'dry',    'dry',     1,   10,   50, 1500, 1480, 40, null, '{temp_power_on}'),
  ('opt_dead',      375, 405, 'salted', 'unknown', 1,  800, 1500,    0,    0,  0, -200, '{opt_dead}'),
  ('z_saturated',   405, 435, 'wet',    'unknown', 1, 2047, 2047, 1900, 1420, 40,  120, '{z_saturated}'),
  ('misclassified', 435, 465, 'ice',    'dry',     1,   30,   60, 1500, 1470, 40, -150, '{}'),
  ('between_bands', 465, 480, 'wet',    'wet',     1,  180,  250, 1750, 1420, 40,  100, '{}'),
  ('lost_records',  480, 540, 'snow',   'snow',    1,   30,  100, 1650, 1430, 40, -300, '{}'),
  ('slips',         540, 601, 'salted', 'salted',  4,  800, 1500, 1830, 1215, 42, -235, '{}')
),
gen as (
  select g.i, g.i * 0.2 as t, ((g.i * 7919) % 101) / 100.0 as r, p.*,
         case when (p.phase = 'ice'   and g.i % 50 = 0)                -- one slip every 10 s
                or (p.phase = 'slips' and g.i % 25 in (0, 3)) then 1   -- bursts every 5 s
              else 0 end as slip
  from generate_series(0, 2999) as g(i)
  join phases p on g.i * 0.2 >= p.t0 and g.i * 0.2 < p.t1
  where not (g.i * 0.2 >= 480 and g.i * 0.2 < 540 and g.i % 7 = 3)    -- lost on the serial link
    and not (g.i between 2600 and 2624)                                -- 5 s gap
)
insert into public.readings (session_id, seq, received_at, t_ms, fix, lat_e7, lon_e7, z_mv, opt_a, opt_b, opt_d,
                             temp_c100, ax_mg, ay_mg, az_mg, slip, reflectance, surface_pred, fault_flags, truth)
select s.id, r.i, now() - (2999 - r.i) * interval '200 ms', 1200 + r.i * 200, r.fix,
       case when r.fix = 0 then null else round((56.9465 + r.i * 0.0000018) * 1e7)::int end,
       case when r.fix = 0 then null else round((24.1057 + 0.0008 * sin(r.i / 300.0) + r.i * 0.0000012) * 1e7)::int end,
       r.z_lo + round((r.z_hi - r.z_lo) * r.r)::int,
       case when r.a = 0 then 0 else r.a + round(r.r * 20)::int end, r.b, r.d,
       case when r.temp is null then null else r.temp + round(r.r * 10)::int end,
       case when r.slip = 1 then (case when r.i % 2 = 0 then 380 else -360 end) else 12 + round(r.r * 6)::int end,
       case when r.slip = 1 then -250 else -3 end,
       1002 - round(r.r * 4)::int,
       r.slip,
       case when r.b - r.d > 0 then round((r.a + round(r.r * 20) - r.d) / (r.b - r.d)::numeric, 3) end,
       r.pred, r.faults, r.truth
from gen r
cross join public.sessions s
where s.name = 'TEST all scenarios';

-- Camera frame matched to the second-last record. The image shows only if you upload any JPG
-- to Storage -> frames as  test/sample.jpg  (otherwise the camera panel shows a broken image).
insert into public.frames (session_id, captured_at, seq, offset_ms, path)
select id, now() - interval '377 ms', 2998, 23, 'test/sample.jpg'
from public.sessions where name = 'TEST all scenarios';

-- ------------------------------------------------------------------ check
select s.name, count(r.*) as readings, min(r.seq) as first_seq, max(r.seq) as last_seq,
       max(r.seq) - min(r.seq) + 1 - count(r.*) as lost,
       count(*) filter (where r.fix = 0) as dropouts,
       count(*) filter (where r.slip = 1) as slips,
       count(*) filter (where r.temp_c100 is null) as temp_null,
       count(*) filter (where r.reflectance is null) as reflectance_null,
       count(*) filter (where cardinality(r.fault_flags) > 0) as with_faults
from public.sessions s join public.readings r on r.session_id = s.id
where s.name like 'TEST %'
group by s.name order by s.name;
