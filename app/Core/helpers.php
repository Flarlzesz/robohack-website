<?php
/** Absolute URL path inside the app, e.g. url('livemap') -> /livemap or /RoboHack/livemap */
function url(string $path = ''): string {
    return BASE_URL . '/' . ltrim($path, '/');
}

/** URL of a file inside /public, e.g. asset('css/app.css') */
function asset(string $path): string {
    $path = ltrim($path, '/');
    $file = BASE_PATH . '/public/' . $path;
    // ?v=<modified time> so browsers fetch a file again as soon as it changes
    return url('public/' . $path) . (is_file($file) ? '?v=' . filemtime($file) : '');
}

/** HTML-escape */
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Sidebar link classes (active / inactive) — same look as the Overview page */
function navClass(string $key, string $activePage): string {
    if ($key === $activePage) {
        return 'flex items-center gap-space-sm px-space-lg py-2 transition-colors bg-surface-container-low text-secondary border-l-[3px] border-secondary font-semibold';
    }
    return 'flex items-center gap-space-sm px-space-lg py-2 text-on-surface-variant hover:bg-surface-container-low hover:text-on-surface font-headline-sm text-headline-sm transition-colors border-l-[3px] border-transparent';
}

/** Sidebar link target; pages that are not built yet have no path and stay '#' */
function navHref(array $item): string {
    return empty($item['path']) ? '#' : url($item['path']);
}

// ---------------------------------------------------------------- telemetry display
/** Surface classes: colour on map/charts, icon, light tint + dark ink for badges */
const SURFACES = [
    'dry'     => ['label' => 'Dry',     'color' => '#6B7280', 'icon' => 'wb_sunny',      'tint' => '#F3F4F6', 'ink' => '#374151'],
    'wet'     => ['label' => 'Wet',     'color' => '#2563EB', 'icon' => 'water_drop',    'tint' => '#EFF6FF', 'ink' => '#1D4ED8'],
    'salted'  => ['label' => 'Salted',  'color' => '#0F9D8A', 'icon' => 'grain',         'tint' => '#F0FDFA', 'ink' => '#0F766E'],
    'ice'     => ['label' => 'Ice',     'color' => '#38BDF8', 'icon' => 'ac_unit',       'tint' => '#F0F9FF', 'ink' => '#0369A1'],
    'snow'    => ['label' => 'Snow',    'color' => '#7C5CFF', 'icon' => 'weather_snowy', 'tint' => '#F5F3FF', 'ink' => '#6D28D9'],
    'unknown' => ['label' => 'Unknown', 'color' => '#9CA3AF', 'icon' => 'help',          'tint' => '#F3F4F6', 'ink' => '#4B5563'],
];
/** GNSS fix codes from the NMEA GGA sentence (spec Table 2) */
const FIX_LABELS = [0 => 'No fix', 1 => 'GPS', 2 => 'DGPS', 4 => 'RTK fixed', 5 => 'RTK float'];

/** Risk levels of the Gazebo simulation (low -> critical) */
const RISK_LEVELS = [
    'low'      => ['label' => 'Low',      'color' => '#16A34A'],
    'medium'   => ['label' => 'Medium',   'color' => '#CA8A04'],
    'high'     => ['label' => 'High',     'color' => '#EA580C'],
    'critical' => ['label' => 'Critical', 'color' => '#DC2626'],
];

function surface(string $key): array { return SURFACES[$key] ?? SURFACES['unknown']; }
function risk(?string $key): array { return RISK_LEVELS[$key] ?? ['label' => 'Unknown', 'color' => '#9CA3AF']; }
function fix_label(int $fix): string { return FIX_LABELS[$fix] ?? "fix $fix"; }

/** 56.9465° N, 24.1057° E */
function fmt_pos(?float $lat, ?float $lon): string {
    if ($lat === null || $lon === null) return 'No fix';
    return sprintf('%.4f° %s, %.4f° %s', abs($lat), $lat >= 0 ? 'N' : 'S', abs($lon), $lon >= 0 ? 'E' : 'W');
}
/** ms since epoch -> 14:32:08 (or 14:32:08.412) in the server's timezone */
function fmt_time(float $ts, bool $ms = false): string {
    $d = DateTimeImmutable::createFromFormat('U.u', sprintf('%.6F', $ts / 1000))
        ->setTimezone(new DateTimeZone(date_default_timezone_get()));
    return $ms ? $d->format('H:i:s.v') : $d->format('H:i:s');
}
/** 74000 -> "1 min 14 s" */
function fmt_dur(float $ms): string {
    $s = max(0, (int)round($ms / 1000));
    if ($s < 60) return "$s s";
    if ($s < 3600) return intdiv($s, 60) . ' min ' . ($s % 60) . ' s';
    return intdiv($s, 3600) . ' h ' . intdiv($s % 3600, 60) . ' min';
}
/** 74000 -> "01:14" */
function fmt_ago(float $ms): string {
    $s = max(0, (int)round($ms / 1000));
    return sprintf('%02d:%02d', intdiv($s, 60), $s % 60);
}
/** Render a view file to a string (used for page parts the browser refreshes) */
function partial(string $name, array $vars = []): string {
    extract($vars);
    ob_start();
    require APP_PATH . '/Views/partials/' . $name . '.php';
    return ob_get_clean();
}
