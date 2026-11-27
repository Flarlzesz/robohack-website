/* Overview: only the route mini-map is drawn in the browser; everything else on the page is PHP. */
(function () {
  'use strict';
  const el = document.getElementById('ov-route');
  if (!el || !window.L || !window.RHTrack) { return; }
  const cfg = window.RH_LIVE || {};
  const map = L.map(el, { zoomControl: false, preferCanvas: true }).setView([56.9465, 24.1057], 16);
  RHTiles(map, cfg.map);
  const track = RHTrack(map, { colors: cfg.colors, weight: 5 });
  let fitted = false, userMoved = false;
  map.on('dragstart zoomstart', function (e) { if (e.hard !== false && fitted) { userMoved = true; } });

  document.addEventListener('rh:points', function (e) {
    track.addAll(e.detail);
    if (!track.bounds) { return; }
    if (!fitted) { map.fitBounds(track.bounds, { padding: [20, 20], maxZoom: 18, animate: false }); fitted = true; userMoved = false; }
    else if (!userMoved && track.last && !map.getBounds().pad(-0.1).contains(track.last.ll)) { map.panTo(track.last.ll); }
  });
})();
