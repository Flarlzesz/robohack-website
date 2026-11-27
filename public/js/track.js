/*
 * track.js: draws the robot's trail on a Leaflet map (both pages use it).
 * Points come from PHP as [seq, lat, lon, surface, ts]; lat/lon null = GNSS dropout.
 * One coloured line per run of equal surface, a thin grey route line underneath,
 * and dashed amber lines across dropouts (instead of a false straight line).
 */
(function () {
  'use strict';
  const AMBER = '#B45309';

  window.RHTrack = function (map, opts) {
    opts = opts || {};
    const colors = opts.colors || {};
    const layers = { route: L.layerGroup().addTo(map), dropouts: L.layerGroup().addTo(map), surfaces: {} };
    Object.keys(colors).forEach(function (k) { layers.surfaces[k] = L.layerGroup().addTo(map); });

    const drawn = [];              // { ll, seq } of every vertex, for "nearest point" clicks
    let last = null, seg = null, route = null, gap = null, bounds = null;

    function color(key) { return colors[key] || colors.unknown || '#9CA3AF'; }
    function group(key) { return layers.surfaces[key] || layers.surfaces.unknown || layers.route; }

    function add(p) {
      const seq = p[0], lat = p[1], lon = p[2], surface = p[3];
      if (lat === null || lon === null) {                    // dropout starts / continues
        if (!gap) {
          gap = { from: last ? last.ll : null };
          if (last) { layers.dropouts.addLayer(L.circleMarker(last.ll, { radius: 6, color: AMBER, weight: 2, fillColor: '#FBBF24', fillOpacity: 1 }).bindTooltip('GNSS dropout')); }
        }
        return;
      }
      const ll = L.latLng(lat, lon);
      let reconnect = false;
      if (gap) {
        if (gap.from) { layers.dropouts.addLayer(L.polyline([gap.from, ll], { color: AMBER, weight: 3, dashArray: '4 8', interactive: false })); }
        gap = null; route = null; seg = null; reconnect = true;
      }
      if (route) { route.addLatLng(ll); }
      else { route = L.polyline([ll], { color: '#1F2937', weight: 3, opacity: 0.55, interactive: false }); layers.route.addLayer(route); }
      if (seg && seg.surface === surface) { seg.poly.addLatLng(ll); }
      else {
        const poly = L.polyline(last && !reconnect ? [last.ll, ll] : [ll], { color: color(surface), weight: opts.weight || 6, opacity: 0.95, lineCap: 'round', lineJoin: 'round' });
        if (opts.onClick) { poly.on('click', function (e) { opts.onClick(nearest(e.latlng)); }); }
        group(surface).addLayer(poly);
        seg = { surface: surface, poly: poly };
      }
      drawn.push({ ll: ll, seq: seq });
      last = { ll: ll, seq: seq };
      bounds = bounds ? bounds.extend(ll) : L.latLngBounds(ll, ll);
    }

    function nearest(latlng) {
      let best = null, bestD = Infinity;
      drawn.forEach(function (p) { const d = p.ll.distanceTo(latlng); if (d < bestD) { bestD = d; best = p; } });
      return best;
    }

    return {
      layers: layers,
      addAll: function (points) { points.forEach(add); },
      get last() { return last; },
      get bounds() { return bounds; }
    };
  };

  /** Basemap shared by both pages */
  window.RHTiles = function (map, mapCfg) {
    const key = (mapCfg && mapCfg.apiKey) || '';
    L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png' + (key ? '?key={apiKey}' : ''), {
      subdomains: 'abcd', maxZoom: 22, maxNativeZoom: 20, apiKey: key,   // 21-22: enlarged, for the small simulation area
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors &copy; <a href="https://carto.com/attributions">CARTO</a>'
    }).addTo(map);
  };
})();
