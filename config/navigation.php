<?php
// Sidebar structure — single source of truth for every page.
// 'key'  must match the $activePage a controller passes to render().
// 'path' is the route from config/routes.php; null = page not built yet.
return [
    'Monitor' => [
        ['key' => 'overview', 'label' => 'Overview', 'icon' => 'dashboard', 'path' => 'dashboard'],
        ['key' => 'live-map', 'label' => 'Live Map', 'icon' => 'map',       'path' => 'livemap'],
        ['key' => 'camera',   'label' => 'Camera',   'icon' => 'videocam',  'path' => null],
    ],
    'Analyse' => [
        ['key' => 'sensors',  'label' => 'Sensors',  'icon' => 'sensors',      'path' => null],
        ['key' => 'records',  'label' => 'Records',  'icon' => 'receipt_long', 'path' => null],
        ['key' => 'sessions', 'label' => 'Sessions', 'icon' => 'history',      'path' => null],
    ],
    'System' => [
        ['key' => 'device-health', 'label' => 'Device Health', 'icon' => 'health_and_safety', 'path' => null],
        ['key' => 'test-bench',    'label' => 'Test Bench',    'icon' => 'build_circle',      'path' => null],
        ['key' => 'settings',      'label' => 'Settings',      'icon' => 'tune',              'path' => null],
    ],
];
