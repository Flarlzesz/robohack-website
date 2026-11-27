<?php
/**
 * Minimal front-controller router.
 *
 * Usage (see config/routes.php):
 *   $router->get('/livemap', [LiveMapController::class, 'index']);
 *   $router->redirect('/live-map', '/livemap');
 *   $router->notFound([ErrorController::class, 'notFound']);
 */
class Router {
    private array $routes = [];
    private array $redirects = [];
    private ?array $notFound = null;

    public function get(string $path, array $handler): self {
        $this->routes[$this->normalize($path)] = $handler;
        return $this;
    }

    public function redirect(string $from, string $to, int $status = 301): self {
        $this->redirects[$this->normalize($from)] = [$to, $status];
        return $this;
    }

    public function notFound(array $handler): self {
        $this->notFound = $handler;
        return $this;
    }

    public function dispatch(string $requestUri, string $method = 'GET'): void {
        $path = $this->normalize($this->stripBase(parse_url($requestUri, PHP_URL_PATH) ?: '/'));

        if (!in_array(strtoupper($method), ['GET', 'HEAD'], true)) {
            http_response_code(405);
            header('Allow: GET, HEAD');
            echo '405 Method Not Allowed';
            return;
        }

        if (isset($this->redirects[$path])) {
            [$to, $status] = $this->redirects[$path];
            header('Location: ' . url($to), true, $status);
            return;
        }

        if (isset($this->routes[$path])) {
            $this->call($this->routes[$path]);
            return;
        }

        if ($this->notFound) {
            $this->call($this->notFound);
            return;
        }
        http_response_code(404);
        echo '404 Not Found';
    }

    private function call(array $handler): void {
        [$class, $action] = $handler;
        (new $class())->$action();
    }

    /** Remove the folder the app is served from, and a leading index.php */
    private function stripBase(string $path): string {
        if (BASE_URL !== '' && stripos($path, BASE_URL) === 0) {
            $path = substr($path, strlen(BASE_URL));
        }
        if (stripos($path, '/index.php') === 0) {
            $path = substr($path, strlen('/index.php'));
        }
        return $path;
    }

    /** '/LiveMap/' -> '/livemap' ; '' -> '/' */
    private function normalize(string $path): string {
        $path = '/' . trim($path, '/');
        return strtolower($path);
    }
}
