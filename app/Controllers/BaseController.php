<?php
class BaseController {
    protected function render(string $view, array $data = [], string $layout = 'main'): void {
        // Extract data to make variables available in views
        extract($data);

        // Capture view content
        ob_start();
        require APP_PATH . '/Views/' . $view . '.php';
        $content = ob_get_clean();

        // Render with layout
        require APP_PATH . '/Views/layouts/' . $layout . '.php';
    }

    protected function json(array $data): void {
        header('Content-Type: application/json');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_SLASHES);
    }

    /** ?session=<id> pins a session; otherwise the newest one is shown */
    protected function pinnedSession(): ?int {
        $id = filter_input(INPUT_GET, 'session', FILTER_VALIDATE_INT);
        return $id ? $id : null;
    }

    /**
     * Answer to a page poll: freshly rendered page parts plus new map points.
     * If the session changed since the page was rendered, the page simply reloads.
     */
    protected function liveResponse(array $snap, array $fragments, array $extra = []): void {
        $seen  = filter_input(INPUT_GET, 'seen', FILTER_VALIDATE_INT);
        $after = filter_input(INPUT_GET, 'after', FILTER_VALIDATE_INT);
        $now   = $snap['session']['id'] ?? null;
        if (($seen ?: null) !== $now) {
            $this->json(['reload' => true]);
            return;
        }
        $this->json([
            'fragments' => $fragments + [
                'pill'    => partial('chrome_pill', ['snap' => $snap]),
                'session' => partial('chrome_session', ['snap' => $snap]),
                'footer'  => partial('chrome_footer', ['snap' => $snap]),
            ],
            'points' => Telemetry::track($snap['records'], $after === false || $after === null ? -1 : $after),
            'after'  => $snap['lastSeq'] ?? ($after ?: -1),
        ] + $extra);
    }

    /** Settings for public/js/live.js, printed by the layout */
    protected function liveConfig(string $api, array $snap, array $query = []): array {
        return [
            'api'      => url($api) . '?' . http_build_query($query + ['seen' => $snap['session']['id'] ?? 0]),
            'after'    => $snap['lastSeq'] ?? -1,
            'track'    => Telemetry::track($snap['records'], -1),
            'map'      => MAP_API_KEY !== '' ? ['apiKey' => MAP_API_KEY] : (object)[],
            'interval' => 1000,
            'colors'   => array_map(fn($s) => $s['color'], SURFACES),   // one source of truth: helpers.php
        ];
    }
}
