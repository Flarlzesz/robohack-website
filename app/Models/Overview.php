<?php
/**
 * Turns a Telemetry snapshot into everything the Overview page shows: KPI values, hazard events,
 * the surface timeline and the four charts (as ready-made SVG paths). All computed in PHP.
 *
 * "Now" is the newest record's time, so an old session still shows its last minutes and there is
 * no clock difference between the robot laptop and this server.
 */
class Overview {
    public const WINDOWS     = [60 => 'Live', 300 => 'Last 5 min', 0 => 'Session'];   // 0 = whole session
    public const TIMELINE_MS = 240000;                                               // 4 min
    private const HAZARDS    = ['wet', 'salted', 'ice', 'snow'];

    // chart definitions: unit, decimals, minimum y span, series [label, colour, stroke width, dash, value fn]
    public static function charts(): array {
        return [
            'impedance' => ['title' => 'Impedance', 'unit' => 'V', 'dp' => 3, 'span' => 0.1,
                'series' => [['Z', '#1E293B', 2, '', fn($r) => $r['z_mv'] === null ? null : $r['z_mv'] / 1000]],
                'head' => fn($r) => $r['z_mv'] === null ? '—' : number_format($r['z_mv'] / 1000, 3) . ' V'],
            'optical' => ['title' => 'Optical', 'unit' => 'mV', 'dp' => 0, 'span' => 100, 'legend' => true,
                'series' => [['LED A 940 nm', '#1E293B', 1.75, '', fn($r) => $r['opt_a']],
                             ['LED B 660 nm', '#F59E0B', 1.75, '', fn($r) => $r['opt_b']],
                             ['Dark', '#94A3B8', 1.25, '2,2', fn($r) => $r['opt_d']]],
                'head' => fn($r) => 'R ' . ($r['R'] === null ? '—' : number_format($r['R'], 2))],
            'temperature' => ['title' => 'Temperature', 'unit' => '°C', 'dp' => 2, 'span' => 1,
                'series' => [['Temp', '#1E293B', 2, '', fn($r) => $r['temp']]],
                'head' => fn($r) => $r['temp'] === null ? '—' : number_format($r['temp'], 2) . ' °C'],
            'acceleration' => ['title' => 'Acceleration', 'unit' => 'g', 'dp' => 2, 'span' => 0.2, 'legend' => true,
                'series' => [['x', '#F59E0B', 1.25, '', fn($r) => $r['ax']],
                             ['y', '#94A3B8', 1.25, '', fn($r) => $r['ay']],
                             ['z', '#1E293B', 1.75, '', fn($r) => $r['az']]],
                'head' => fn($r) => $r['az'] === null ? '—' : 'z ' . number_format($r['az'], 2) . ' g'],
        ];
    }

    /** @param array $snap Telemetry::snapshot() */
    public static function build(array $snap, int $window): array {
        $recs = $snap['records'];
        $last = $recs ? end($recs) : null;
        $now  = $last['ts'] ?? microtime(true) * 1000;

        return [
            'last'     => $last,
            'now'      => $now,
            'run'      => $last ? self::runMs($recs) : 0,
            'lost'     => $recs ? ($last['seq'] - $recs[0]['seq'] + 1) - count($recs) : 0,
            'rate'     => $snap['rate'],
            'live'     => $snap['state'] === 'live',
            'slipAt'   => self::lastSlip($recs),
            'events'   => array_reverse(array_slice(self::events($recs), -5)),
            'timeline' => self::timeline($recs, $now, self::TIMELINE_MS),
            'charts'   => self::chartViews($recs, $window, $now),
            'window'   => $window,
            'frame'    => $snap['frame'],
        ];
    }

    /** How long the newest surface has been seen without interruption */
    private static function runMs(array $recs): float {
        $i = count($recs) - 1;
        $s = $recs[$i]['surface'];
        while ($i > 0 && $recs[$i - 1]['surface'] === $s) $i--;
        return $recs[count($recs) - 1]['ts'] - $recs[$i]['ts'];
    }

    private static function lastSlip(array $recs): ?float {
        for ($i = count($recs) - 1; $i >= 0; $i--) {
            if ($recs[$i]['slip']) return $recs[$i]['ts'];
        }
        return null;
    }

    /** Entering wet/salted/ice/snow, and slips (one event per 2 s burst) */
    public static function events(array $recs): array {
        $out = []; $prev = null; $slipTs = null;
        foreach ($recs as $r) {
            if ($prev && in_array($r['surface'], self::HAZARDS, true) && $r['surface'] !== $prev['surface']) {
                $out[] = ['type' => $r['surface'], 'ts' => $r['ts'], 'lat' => $r['lat'], 'lon' => $r['lon'], 'seq' => $r['seq']];
            }
            if ($r['slip']) {
                if ($slipTs === null || $r['ts'] - $slipTs > 2000) {
                    $out[] = ['type' => 'slip', 'ts' => $r['ts'], 'lat' => $r['lat'], 'lon' => $r['lon'], 'seq' => $r['seq']];
                }
                $slipTs = $r['ts'];
            }
            $prev = $r;
        }
        return $out;
    }

    /** Blocks of equal surface in the last $windowMs: [left %, width %, colour, title] */
    public static function timeline(array $recs, float $now, int $windowMs): array {
        $start = $now - $windowMs;
        $runs = [];
        $n = count($recs);
        for ($i = 0; $i < $n; $i++) {
            $r = $recs[$i];
            if ($r['ts'] < $start) continue;
            $end = $i + 1 < $n ? $recs[$i + 1]['ts'] : $now;
            $k = count($runs) - 1;
            if ($k >= 0 && $runs[$k]['surface'] === $r['surface'] && $r['ts'] - $runs[$k]['end'] < 2000) {
                $runs[$k]['end'] = $end;
            } else {
                $runs[] = ['surface' => $r['surface'], 'from' => $r['ts'], 'end' => $end];
            }
        }
        return array_map(function ($run) use ($start, $windowMs) {
            $s = surface($run['surface']);
            return [
                'left'  => round(($run['from'] - $start) / $windowMs * 100, 3),
                'width' => round(max($run['end'] - $run['from'], 200) / $windowMs * 100, 3),
                'color' => $s['color'],
                'title' => $s['label'] . ' · ' . number_format(($run['end'] - $run['from']) / 1000, 1) . ' s',
            ];
        }, $runs);
    }

    /** SVG paths, axis labels and hover columns for each chart (viewBox 0 0 180 96) */
    private static function chartViews(array $recs, int $window, float $now): array {
        $to   = $now;
        $from = $window ? $to - $window * 1000 : ($recs[0]['ts'] ?? $to - 60000);
        $span = max($to - $from, 1000);
        $data = array_values(array_filter($recs, fn($r) => $r['ts'] >= $from));
        $last = $recs ? end($recs) : null;
        // ~300 points per line is plenty for a 180-unit-wide chart
        $step = max(1, (int)ceil(count($data) / 300));

        $views = [];
        foreach (self::charts() as $key => $def) {
            $min = INF; $max = -INF;
            foreach ($data as $r) {
                foreach ($def['series'] as $s) {
                    $v = $s[4]($r);
                    if ($v !== null) { $min = min($min, $v); $max = max($max, $v); }
                }
            }
            $view = ['def' => $def, 'head' => $last ? $def['head']($last) : '—', 'empty' => $min === INF,
                     'paths' => [], 'y' => ['', '', ''], 'x' => ['', '', ''], 'cols' => []];
            if (!$view['empty']) {
                if ($max - $min < $def['span']) { $c = ($max + $min) / 2; $min = $c - $def['span'] / 2; $max = $c + $def['span'] / 2; }
                $pad = ($max - $min) * 0.08; $min -= $pad; $max += $pad;
                $X = fn($ts) => round(($ts - $from) / $span * 180, 2);
                $Y = fn($v) => round(96 - ($v - $min) / ($max - $min) * 96, 2);

                foreach ($def['series'] as $s) {
                    $d = ''; $pen = false; $prevTs = null;
                    for ($i = 0; $i < count($data); $i += $step) {
                        $r = $data[$i]; $v = $s[4]($r);
                        if ($v === null || ($prevTs !== null && $r['ts'] - $prevTs > 1500 * $step)) $pen = false;  // gap: lift the pen
                        if ($v !== null) { $d .= ($pen ? 'L' : 'M') . $X($r['ts']) . ',' . $Y($v); $pen = true; }
                        $prevTs = $r['ts'];
                    }
                    $view['paths'][] = ['d' => $d, 'color' => $s[1], 'width' => $s[2], 'dash' => $s[3]];
                }
                $view['y'] = [self::axis($max, $def), self::axis(($max + $min) / 2, $def), self::axis($min, $def)];
                $view['x'] = $window ? ['-' . $window . ' s', '-' . ($window / 2) . ' s', 'now']
                                     : [fmt_time($from), fmt_time($from + $span / 2), fmt_time($to)];
                $view['cols'] = self::hoverColumns($data, $def, $from, $span);
            }
            $views[$key] = $view;
        }
        return $views;
    }

    /** 60 invisible columns; hovering one shows the nearest record's values (SVG <title>, no JS) */
    private static function hoverColumns(array $data, array $def, float $from, float $span): array {
        $cols = []; $j = 0; $n = count($data);
        for ($c = 0; $c < 60; $c++) {
            $ts = $from + ($c + 0.5) / 60 * $span;
            while ($j + 1 < $n && abs($data[$j + 1]['ts'] - $ts) <= abs($data[$j]['ts'] - $ts)) $j++;
            $r = $data[$j];
            $lines = [fmt_time($r['ts'], true) . '  seq ' . $r['seq']];
            foreach ($def['series'] as $s) {
                $v = $s[4]($r);
                $lines[] = $s[0] . ': ' . ($v === null ? 'null' : number_format($v, $def['dp'], '.', '') . ' ' . $def['unit']);
            }
            if (isset($def['legend']) && $def['unit'] === 'mV') $lines[] = 'R: ' . ($r['R'] === null ? '—' : number_format($r['R'], 2));
            $cols[] = ['x' => round($c * 3, 2), 'title' => implode("\n", $lines)];
        }
        return $cols;
    }

    private static function axis(float $v, array $def): string {
        $dp = $def['dp'] === 0 ? 0 : (abs($v) >= 10 ? 1 : ($def['dp'] === 3 ? 2 : 1));
        return number_format($v, $dp, '.', '') . ' ' . $def['unit'];
    }
}
