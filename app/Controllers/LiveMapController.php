<?php
class LiveMapController extends BaseController {
    /** Everything the Live Map panels show, from one snapshot */
    private function parts(array $snap): array {
        $recs = $snap['records'];
        $last = $recs ? end($recs) : null;
        $lastFix = null;
        for ($i = count($recs) - 1; $i >= 0; $i--) {
            if ($recs[$i]['fix'] > 0 && $recs[$i]['lat'] !== null) { $lastFix = $recs[$i]; break; }
        }
        $now = $last['ts'] ?? microtime(true) * 1000;
        return ['last' => $last, 'lastFix' => $lastFix, 'timeline' => Overview::timeline($recs, $now, Overview::TIMELINE_MS)];
    }

    public function index(): void {
        $pinned = $this->pinnedSession();
        $snap = Telemetry::snapshot($pinned);
        $live = $this->liveConfig('api/livemap', $snap, array_filter(['session' => $pinned]));
        $live['pointApi'] = url('api/livemap/point') . '?' . http_build_query(array_filter(['session' => $pinned]));
        // simulation layer: newest Gazebo run (or ?sim=<id>), sent along with every poll
        $sim = Simulation::snapshot($this->pinnedSim());
        $live['sim'] = $sim;
        $live['simApi'] = url('api/livemap/sim');
        $live['riskColors'] = array_map(fn($r) => $r['color'], RISK_LEVELS);
        $live['params'] = array_filter(['sim' => $this->pinnedSim()]) + ['simRun' => $sim['run']['id'] ?? 0, 'simAfter' => $sim['after'] ?? -1];
        $this->render('livemap', $this->parts($snap) + [
            'sim'        => $sim,
            'pageTitle'  => 'Live Map',
            'activePage' => 'live-map',
            'snap'       => $snap,
            'live'       => $live,
            'styles'     => [asset('vendor/leaflet/leaflet.css')],
            'scripts'    => [asset('vendor/leaflet/leaflet.js'), asset('js/track.js'), asset('js/livemap.js')],
        ]);
    }

    /** GET /api/livemap: page parts re-rendered for the poll */
    public function live(): void {
        $snap = Telemetry::snapshot($this->pinnedSession());
        $p = $this->parts($snap);
        $simRun   = filter_input(INPUT_GET, 'simRun', FILTER_VALIDATE_INT);
        $simAfter = filter_input(INPUT_GET, 'simAfter', FILTER_VALIDATE_INT);
        $sim = Simulation::snapshot($this->pinnedSim(), is_int($simAfter) ? $simAfter : -1, is_int($simRun) ? $simRun : null);
        $this->liveResponse($snap, [
            'chip'     => partial('lm_chip', ['r' => $p['last'], 'lastFix' => $p['lastFix']]),
            'clock'    => $p['last'] ? fmt_time($p['last']['ts']) : '--:--:--',
            'timeline' => partial('timeline', ['blocks' => $p['timeline']]),
            'detail'   => partial('lm_detail', ['r' => $p['last'], 'label' => 'Latest point']),
            'camera'   => partial('camera', ['frame' => $snap['frame'], 'compact' => true]),
            'sim'      => partial('sim_status', ['sim' => $sim]),
        ], ['sim' => $sim]);
    }

    /** GET /api/livemap/point?seq=N: detail panel for a clicked point */
    public function point(): void {
        $seq = filter_input(INPUT_GET, 'seq', FILTER_VALIDATE_INT);
        $snap = Telemetry::snapshot($this->pinnedSession());
        $rec = null;
        foreach ($snap['records'] as $r) {
            if ($r['seq'] === $seq) { $rec = $r; break; }
        }
        $this->json(['html' => partial('lm_detail', ['r' => $rec, 'label' => 'Selected point'])]);
    }

    /** GET /api/livemap/sim?run=R&seq=N: detail panel for a clicked simulation point */
    public function simPoint(): void {
        $run = filter_input(INPUT_GET, 'run', FILTER_VALIDATE_INT);
        $seq = filter_input(INPUT_GET, 'seq', FILTER_VALIDATE_INT);
        $p = is_int($run) && is_int($seq) ? Simulation::point($run, $seq) : null;
        $this->json(['html' => partial('sim_detail', ['p' => $p])]);
    }

    /** ?sim=<id> pins a simulation run; otherwise the newest one is shown */
    private function pinnedSim(): ?int {
        $id = filter_input(INPUT_GET, 'sim', FILTER_VALIDATE_INT);
        return $id ? $id : null;
    }
}
