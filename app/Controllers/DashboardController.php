<?php
class DashboardController extends BaseController {
    /** Chart window from ?window=60|300|session (default: Live = 60 s) */
    private function window(): int {
        $w = $_GET['window'] ?? '60';
        return $w === 'session' ? 0 : (in_array((int)$w, [60, 300], true) ? (int)$w : 60);
    }

    public function index(): void {
        $pinned = $this->pinnedSession();
        $snap = Telemetry::snapshot($pinned);
        $ov = Overview::build($snap, $this->window());
        $this->render('dashboard', [
            'pageTitle'  => 'Overview',
            'activePage' => 'overview',
            'snap'       => $snap,
            'ov'         => $ov,
            'pinned'     => $pinned,
            'live'       => $this->liveConfig('api/overview', $snap, array_filter(['window' => $ov['window'] ?: 'session', 'session' => $pinned])),
            'styles'     => [asset('vendor/leaflet/leaflet.css')],
            'scripts'    => [asset('vendor/leaflet/leaflet.js'), asset('js/track.js'), asset('js/overview.js')],
        ]);
    }

    /** GET /api/overview: page parts re-rendered for the poll */
    public function live(): void {
        $snap = Telemetry::snapshot($this->pinnedSession());
        $ov = Overview::build($snap, $this->window());
        $this->liveResponse($snap, [
            'kpis'     => partial('ov_kpis', ['ov' => $ov]),
            'now'      => partial('ov_now', ['ov' => $ov]),
            'timeline' => partial('timeline', ['blocks' => $ov['timeline']]),
            'charts'   => partial('ov_charts', ['ov' => $ov]),
            'events'   => partial('ov_events', ['ov' => $ov]),
            'camera'   => partial('camera', ['frame' => $ov['frame']]),
        ]);
    }
}
