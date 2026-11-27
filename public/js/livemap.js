/*
 * Live Map: map-only behaviour. The panels (position chip, detail, timeline, camera) are
 * rendered by PHP and refreshed by live.js; this file draws the trail, handles the map
 * buttons and layer toggles, and asks PHP for the detail panel of a clicked point.
 * It also draws the Gazebo simulation layer (risk-coloured points + simulated surface tiles).
 */
(function () {
  'use strict';
  if (!window.L || !window.RHTrack) { console.error('[livemap] Leaflet did not load'); return; }
  const el = document.getElementById('lm-map');
  if (!el) { return; }
  const cfg = window.RH_LIVE || {};
  const ZOOM = 18;

  const map = L.map(el, { zoomControl: false, preferCanvas: true }).setView([56.946512, 24.105678], ZOOM);
  RHTiles(map, cfg.map);
  const track = RHTrack(map, { colors: cfg.colors, onClick: select });

  // ---------- follow the robot ----------
  let following = true, first = true;
  map.on('dragstart', function () { following = false; });
  document.addEventListener('rh:points', function (e) {
    track.addAll(e.detail);
    const here = track.last && track.last.ll;
    if (!here) { return; }
    if (first) { map.setView(here, ZOOM); first = false; }
    else if (following && !map.getBounds().pad(-0.2).contains(here)) { map.panTo(here); }
    applyVisibility();
  });

  // ---------- clicked point -> detail panel rendered by PHP ----------
  let ring = null;
  function select(p) {
    if (p) { showDetail(p.ll, cfg.pointApi + (cfg.pointApi.indexOf('?') < 0 ? '?' : '&') + 'seq=' + p.seq); }
  }
  async function showDetail(ll, api) {
    if (ring) { ring.setLatLng(ll); }
    else { ring = L.circleMarker(ll, { radius: 10, color: '#0B1C30', weight: 2.5, fillOpacity: 0, interactive: false, pane: 'simPoints' }).addTo(map); }
    if (window.RHLive) { window.RHLive.skip.add('detail'); }       // keep showing the selection
    try {
      const res = await fetch(api, { cache: 'no-store' });
      const data = await res.json();
      document.querySelectorAll('[data-fragment="detail"]').forEach(function (n) { n.innerHTML = data.html; });
    } catch (e) { console.warn('[livemap] point failed', e); }
  }

  // ---------- simulation layer (points + tiles come from PHP, see Simulation.php) ----------
  map.createPane('simTiles').style.zIndex = 350;      // under the robot trail
  map.createPane('simPoints').style.zIndex = 450;     // above it
  const sim = { points: L.layerGroup(), tiles: L.layerGroup(), run: null, bounds: null };
  const riskColors = cfg.riskColors || {};
  cfg.params = cfg.params || {};
  function simExtend(ll) { sim.bounds = sim.bounds ? sim.bounds.extend(ll) : L.latLngBounds(ll, ll); }
  function onSim(s) {
    if (!s || !s.run) { return; }
    if (s.reset || sim.run !== s.run.id) {
      sim.points.clearLayers(); sim.tiles.clearLayers(); sim.bounds = null; sim.run = s.run.id;
      (s.run.tiles || []).forEach(function (t) {
        const b = L.latLngBounds([t.south, t.west], [t.north, t.east]);
        const c = (cfg.colors || {})[t.surface] || '#9CA3AF';
        sim.tiles.addLayer(L.rectangle(b, { pane: 'simTiles', color: c, weight: 1, opacity: 0.6, fillColor: c, fillOpacity: 0.22 })
          .bindTooltip('Simulated surface: ' + t.surface, { sticky: true }));
        simExtend(b.getSouthWest()); simExtend(b.getNorthEast());
      });
    }
    (s.points || []).forEach(function (p) {              // [seq, lat, lon, risk, surface]
      if (p[1] === null || p[2] === null) { return; }
      const ll = L.latLng(p[1], p[2]), seq = p[0], run = sim.run;
      sim.points.addLayer(L.circleMarker(ll, { pane: 'simPoints', radius: 4, color: '#FFFFFF', weight: 1, fillColor: riskColors[p[3]] || '#9CA3AF', fillOpacity: 0.95 })
        .on('click', function () { showDetail(ll, cfg.simApi + '?run=' + run + '&seq=' + seq); }));
      simExtend(ll);
    });
    cfg.params.simRun = sim.run;
    cfg.params.simAfter = s.after;
  }
  document.addEventListener('rh:data', function (e) { onSim(e.detail.sim); });
  onSim(cfg.sim);
  document.addEventListener('click', function (e) {
    if (!e.target.closest('[data-detail-close]')) { return; }
    if (ring) { map.removeLayer(ring); ring = null; }
    if (window.RHLive) { window.RHLive.skip.delete('detail'); }    // next poll shows the latest point again
  });

  // ---------- layers on / off ----------
  function setLayer(group, on) { if (on) { group.addTo(map); } else { map.removeLayer(group); } }
  const isOn = function (id) { const b = document.getElementById(id); return !b || b.getAttribute('data-active') === 'true'; };
  function applyVisibility() {
    const shown = {};
    document.querySelectorAll('.surface-row').forEach(function (row) {
      const name = row.querySelector('.font-medium'), cb = row.querySelector('.surface-checkbox');
      if (name && cb) { shown[name.textContent.trim().toLowerCase()] = cb.checked; }
    });
    setLayer(track.layers.route, isOn('toggle-route'));
    setLayer(track.layers.dropouts, isOn('toggle-gnss'));
    setLayer(sim.tiles, isOn('toggle-sim-tiles'));
    setLayer(sim.points, isOn('toggle-sim'));
    Object.keys(track.layers.surfaces).forEach(function (k) {
      setLayer(track.layers.surfaces[k], isOn('toggle-hazards') && shown[k] !== false);
    });
  }
  document.addEventListener('livemap:toggle', applyVisibility);
  document.querySelectorAll('.surface-checkbox').forEach(function (cb) { cb.addEventListener('change', applyVisibility); });
  applyVisibility();

  // ---------- map buttons ----------
  function onClick(id, fn) { const b = document.getElementById(id); if (b) { b.addEventListener('click', fn); } }
  onClick('lm-zoom-in', function () { map.zoomIn(); });
  onClick('lm-zoom-out', function () { map.zoomOut(); });
  onClick('lm-recenter', function () {
    following = true;
    if (track.last) { map.flyTo(track.last.ll, Math.max(map.getZoom(), ZOOM - 1)); }
  });
  onClick('lm-fullscreen', function () {
    const area = document.getElementById('lm-area');
    if (!document.fullscreenElement) { if (area && area.requestFullscreen) { area.requestFullscreen(); } }
    else { document.exitFullscreen(); }
  });
  onClick('sim-show', function () {
    if (sim.bounds) { following = false; map.flyToBounds(sim.bounds, { padding: [40, 40], maxZoom: 22 }); }
  });
  // no robot trail yet: start on the simulation instead
  if (!(cfg.track || []).some(function (p) { return p[1] !== null; }) && sim.bounds) {
    following = false;                                // a robot trail arriving later still takes over the view
    map.fitBounds(sim.bounds, { padding: [40, 40], maxZoom: 22 });
  }
  document.addEventListener('fullscreenchange', function () { setTimeout(function () { map.invalidateSize(); }, 100); });
})();
