<?php
// All URLs of the app live here. Add a page = add a line (plus a controller + view).
$router = new Router();

$router->get('/',          [DashboardController::class, 'index']);
$router->get('/dashboard', [DashboardController::class, 'index']);
$router->get('/livemap',   [LiveMapController::class,   'index']);

// JSON for the once-a-second page refresh (public/js/live.js). Data never leaves via the browser's own Supabase access.
$router->get('/api/overview',      [DashboardController::class, 'live']);
$router->get('/api/livemap',       [LiveMapController::class,   'live']);
$router->get('/api/livemap/point', [LiveMapController::class,   'point']);
$router->get('/api/livemap/sim',   [LiveMapController::class,   'simPoint']);

// Old / alternative spellings go to the canonical URL
$router->redirect('/live-map', '/livemap');

$router->notFound([ErrorController::class, 'notFound']);

return $router;
