<?php
define('APP_NAME', 'Sidewalk Hazard Monitor');
define('APP_VERSION', '1.2.0');

// Times on the pages are shown in this zone (the bench is in Riga).
date_default_timezone_set('Europe/Riga');

// Secrets and per-machine settings: environment variables (hosting, e.g. Render) win,
// otherwise config/local.php (local ServBay, never committed).
$local = is_file(__DIR__ . '/local.php') ? require __DIR__ . '/local.php' : [];
$setting = fn(string $env, string $key): string => (string)(getenv($env) ?: ($local[$key] ?? ''));
define('MAP_API_KEY',  $setting('MAP_API_KEY', 'map_api_key'));
define('SUPABASE_URL', rtrim($setting('SUPABASE_URL', 'supabase_url'), '/'));
define('SUPABASE_KEY', $setting('SUPABASE_KEY', 'supabase_key'));   // publishable (read-only) key only

// BASE_URL is detected from where index.php is served, so links work both on a
// virtual host root (http://robohack.local/ -> '') and in a subfolder
// (http://localhost/RoboHack/ -> '/RoboHack'). No trailing slash.
if (!defined('BASE_URL')) {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    define('BASE_URL', rtrim($scriptDir, '/'));
}
