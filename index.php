<?php
// Front controller — every request that is not a real file ends up here (.htaccess)
define('BASE_PATH', __DIR__);
define('APP_PATH', BASE_PATH . '/app');

require_once BASE_PATH . '/config/config.php';
require_once APP_PATH . '/Core/helpers.php';

spl_autoload_register(function (string $class): void {
    foreach (['Core', 'Models', 'Controllers'] as $dir) {
        $file = APP_PATH . "/$dir/$class.php";
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

$router = require BASE_PATH . '/config/routes.php';
$router->dispatch($_SERVER['REQUEST_URI'] ?? '/', $_SERVER['REQUEST_METHOD'] ?? 'GET');
