<?php
/**
 * Everything the pages know about the robot comes from here.
 *
 * - picks the session (?session=<id> pins one, otherwise the newest)
 * - keeps an incremental cache of its readings on the server, so each page poll asks
 *   Supabase only for rows it has not seen yet (id > last id)
 * - decodes the spec's raw integers into real units (spec Table 1)
 * - decides the link status shown in the header
 *
 * The browser never talks to Supabase; it only calls this app's /api/* endpoints.
 */
class Telemetry {
    public const STALE_MS   = 3000;    // no new reading for this long -> "No data"
    public const KEEP_ROWS  = 20000;   // readings kept per session (~66 min at 5 Hz)
    private const PAGE      = 1000;    // PostgREST page size

    private Supabase $db;

    public function __construct(?Supabase $db = null) {
        $this->db = $db ?? Supabase::fromConfig();
    }

    /**
     * Current state for a page.
     * @return array{state:string, text:string, session:?array, records:array, frame:?array, rate:float, lastSeq:?int}
     */
    public static function snapshot(?int $pinned = null): array {
        $out = ['state' => 'waiting', 'text' => 'Waiting for data', 'session' => null,
                'records' => [], 'frame' => null, 'rate' => 0.0, 'lastSeq' => null];
        try {
            $t = new self();
            $session = $t->session($pinned);
            if (!$session) {
                return $out;
            }
            [$records, $lastNewAt] = $t->records((int)$session['id'], (string)$session['started_at']);
            $out['session'] = $session;
            $out['records'] = $records;
            $out['frame']   = $t->latestFrame((int)$session['id']);
            $last = $records ? end($records) : null;
            $out['lastSeq'] = $last['seq'] ?? null;

            $sinceNew = (microtime(true) * 1000) - $lastNewAt;
            if ($last && $sinceNew < self::STALE_MS) {
                $out['rate']  = self::rate($records);
                $out['state'] = 'live';
                $out['text']  = 'Live · ' . number_format($out['rate'], 1) . ' Hz';
            } elseif ($last) {
                $out['state'] = 'stale';
                $out['text']  = $lastNewAt > 0 ? 'No data ' . (int)round($sinceNew / 1000) . ' s' : 'Not live';
            }
        } catch (SupabaseException $e) {
            error_log('[telemetry] ' . $e->getMessage());
            $out['state'] = $e->isMissingTable() ? 'setup' : 'error';
            $out['text']  = $e->isMissingTable() ? 'Setup needed' : 'Supabase error';
        }
        return $out;
    }

    public function session(?int $pinned): ?array {
        $q = $pinned
            ? ['id' => 'eq.' . $pinned, 'limit' => 1]
            : ['order' => 'started_at.desc,id.desc', 'limit' => 1];
        return $this->db->select('sessions', $q)[0] ?? null;
    }

    public function latestFrame(int $sessionId): ?array {
        return $this->db->select('frames', [
            'session_id' => 'eq.' . $sessionId, 'order' => 'captured_at.desc', 'limit' => 1,
        ])[0] ?? null;
    }

    /**
     * Decoded readings of a session, oldest first, plus when new rows last arrived
     * (server clock, ms; 0 = none since the cache was created).
     * @return array{0: array, 1: float}
     */
    public function records(int $sessionId, string $startedAt = ''): array {
        $dir = sys_get_temp_dir() . '/robohack-cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        $file = "$dir/session-$sessionId.json";
        $lock = fopen("$file.lock", 'c');
        flock($lock, LOCK_EX);          // one poll at a time updates the cache
        try {
            $cache = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
            // a cache from another session with the same id (tables emptied, ids reused) is thrown away
            if (!is_array($cache) || ($cache['startedAt'] ?? null) !== $startedAt) {
                $cache = ['startedAt' => $startedAt, 'lastId' => 0, 'lastNewAt' => 0, 'rows' => []];
            }

            $new = [];
            for ($i = 0; $i < self::KEEP_ROWS / self::PAGE; $i++) {
                $page = $this->db->select('readings', [
                    'session_id' => 'eq.' . $sessionId,
                    'id'         => 'gt.' . (int)$cache['lastId'],
                    'order'      => 'id.asc',
                    'limit'      => self::PAGE,
                ]);
                foreach ($page as $row) {
                    $new[] = self::decode($row);
                    $cache['lastId'] = max($cache['lastId'], (int)$row['id']);
                }
                if (count($page) < self::PAGE) {
                    break;
                }
            }

            if ($new) {
                $first = $cache['rows'] === [] && $cache['lastNewAt'] == 0;
                $rows = array_merge($cache['rows'], $new);
                usort($rows, fn($a, $b) => $a['seq'] <=> $b['seq']);
                $cache['rows'] = array_slice($rows, -self::KEEP_ROWS);
                // a first fill of an old session is history, not live data
                $newest = end($new)['ts'];
                $cache['lastNewAt'] = $first && (microtime(true) * 1000 - $newest) > self::STALE_MS
                    ? 0 : microtime(true) * 1000;
                file_put_contents($file, json_encode($cache), LOCK_EX);
            }
            return [$cache['rows'], (float)$cache['lastNewAt']];
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** One readings row -> real units (spec Table 1). Nulls stay null (spec 2.2, 5.3). */
    public static function decode(array $r): array {
        $per = fn($v, $d) => $v === null ? null : $v / $d;
        $ts = (float)(new DateTimeImmutable($r['received_at']))->format('U.v') * 1000;
        $surface = $r['surface_pred'] ?? null;
        return [
            'seq'   => (int)$r['seq'],
            'ts'    => $ts,                                   // laptop arrival time, ms since epoch
            'fix'   => $r['fix'] === null ? 0 : (int)$r['fix'],
            'lat'   => $per($r['lat_e7'], 1e7),
            'lon'   => $per($r['lon_e7'], 1e7),
            'z_mv'  => $r['z_mv'],
            'opt_a' => $r['opt_a'], 'opt_b' => $r['opt_b'], 'opt_d' => $r['opt_d'],
            'R'     => $r['reflectance'] === null ? null : (float)$r['reflectance'],
            'temp'  => $per($r['temp_c100'], 100),
            'ax'    => $per($r['ax_mg'], 1000), 'ay' => $per($r['ay_mg'], 1000), 'az' => $per($r['az_mg'], 1000),
            'slip'  => (int)($r['slip'] ?? 0),
            'surface' => isset(SURFACES[$surface]) ? $surface : 'unknown',
            'faults'  => $r['fault_flags'] ?? [],
            'truth'   => $r['truth'] ?? null,
        ];
    }

    /** Map points newer than $afterSeq: [seq, lat, lon, surface, ts] (lat/lon null = GNSS dropout) */
    public static function track(array $records, int $afterSeq): array {
        $out = [];
        foreach ($records as $r) {
            if ($r['seq'] <= $afterSeq) continue;
            $ok = $r['fix'] > 0 && $r['lat'] !== null && $r['lon'] !== null;
            $out[] = [$r['seq'], $ok ? $r['lat'] : null, $ok ? $r['lon'] : null, $r['surface'], (int)$r['ts']];
        }
        return $out;
    }

    /** Records per second over the 5 s before the newest record (robot clock, no skew issues). */
    public static function rate(array $records): float {
        if (!$records) {
            return 0.0;
        }
        $end = end($records)['ts'];
        $n = 0;
        for ($i = count($records) - 1; $i >= 0 && $records[$i]['ts'] > $end - 5000; $i--) {
            $n++;
        }
        return $n / 5;
    }
}
