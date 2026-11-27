<?php
/**
 * Gazebo simulation results (tables sim_runs / sim_predictions, uploaded by bridge/import_sim.py).
 * The Live Map shows the newest run (or ?sim=<id>) as a layer: risk-coloured points plus the
 * simulated surface tiles. Like Telemetry, only PHP talks to Supabase.
 */
class Simulation {
    private const PAGE  = 1000;
    private const PAGES = 10;      // at most 10,000 points per poll

    /**
     * Newest run plus its points after $after. If the browser has a different run ($knownRun),
     * all points are sent again with reset = true.
     * Null when there is no run yet or the tables don't exist (add_simulation.sql not run).
     * @return ?array{run: array, points: array, after: int, reset: bool}
     */
    public static function snapshot(?int $pinned, int $after = -1, ?int $knownRun = null): ?array {
        try {
            $db = Supabase::fromConfig();
            $run = $db->select('sim_runs', $pinned
                ? ['select' => 'id,name,ended_at,tiles', 'id' => 'eq.' . $pinned, 'limit' => 1]
                : ['select' => 'id,name,ended_at,tiles', 'order' => 'id.desc', 'limit' => 1])[0] ?? null;
            if (!$run) {
                return null;
            }
            $id = (int)$run['id'];
            $reset = $knownRun !== $id;
            if ($reset) {
                $after = -1;
            }
            $points = [];
            for ($i = 0; $i < self::PAGES; $i++) {
                $page = $db->select('sim_predictions', [
                    'select' => 'seq,lat,lon,risk_level,surface',
                    'run_id' => 'eq.' . $id,
                    'seq'    => 'gt.' . $after,
                    'order'  => 'seq.asc',
                    'limit'  => self::PAGE,
                ]);
                foreach ($page as $p) {
                    $points[] = [(int)$p['seq'], $p['lat'], $p['lon'], $p['risk_level'], $p['surface']];
                    $after = (int)$p['seq'];
                }
                if (count($page) < self::PAGE) {
                    break;
                }
            }
            return [
                'run'    => ['id' => $id, 'name' => (string)$run['name'], 'live' => $run['ended_at'] === null,
                             'count' => $after + 1, 'tiles' => $reset ? ($run['tiles'] ?? []) : null],
                'points' => $points,
                'after'  => $after,
                'reset'  => $reset,
            ];
        } catch (SupabaseException $e) {
            if (!$e->isMissingTable()) {
                error_log('[simulation] ' . $e->getMessage());
            }
            return null;
        }
    }

    /** One prediction row with all its columns, for the detail panel */
    public static function point(int $runId, int $seq): ?array {
        try {
            $db = Supabase::fromConfig();
            $row = $db->select('sim_predictions', ['run_id' => 'eq.' . $runId, 'seq' => 'eq.' . $seq, 'limit' => 1])[0] ?? null;
            if ($row) {
                $row['run_name'] = $db->select('sim_runs', ['select' => 'name', 'id' => 'eq.' . $runId])[0]['name'] ?? '';
            }
            return $row;
        } catch (SupabaseException $e) {
            error_log('[simulation] ' . $e->getMessage());
            return null;
        }
    }
}
