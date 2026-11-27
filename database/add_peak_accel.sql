-- Adds the peak acceleration fields the sensor suite now sends (ax_pk_mg, ay_pk_mg, az_pk_mg).
-- Run once in Supabase -> SQL Editor. Safe to run again. Existing rows get null.
alter table public.readings add column if not exists ax_pk_mg smallint,
                            add column if not exists ay_pk_mg smallint,
                            add column if not exists az_pk_mg smallint;

-- tell the REST API about the new columns right away
notify pgrst, 'reload schema';
