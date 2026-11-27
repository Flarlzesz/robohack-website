/*
 * live.js: the only "live" logic in the browser, and it holds no data logic.
 * Once a second it asks this app's PHP endpoint (window.RH_LIVE.api) for freshly rendered
 * page parts and swaps them into every [data-fragment="name"] element. New map points are
 * passed on as a 'rh:points' event for the map scripts, the whole answer as 'rh:data'.
 * Pages can add query parameters through window.RH_LIVE.params. Supabase is never contacted from here.
 */
(function () {
  'use strict';
  const cfg = window.RH_LIVE;
  if (!cfg || !cfg.api) { return; }
  let after = cfg.after;
  const skip = new Set();          // fragments a page wants to keep (e.g. a selected detail panel)
  window.RHLive = { skip: skip };

  async function poll() {
    try {
      const params = Object.assign({}, cfg.params || {}, { after: after });
      const query = Object.keys(params).map(function (k) { return encodeURIComponent(k) + '=' + encodeURIComponent(params[k]); }).join('&');
      const url = cfg.api + (cfg.api.indexOf('?') < 0 ? '?' : '&') + query;
      const res = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (!res.ok) { throw new Error('HTTP ' + res.status); }
      const data = await res.json();
      if (data.reload) { location.reload(); return; }          // a new session started
      Object.keys(data.fragments || {}).forEach(function (name) {
        if (skip.has(name)) { return; }
        document.querySelectorAll('[data-fragment="' + name + '"]').forEach(function (el) {
          if (el.innerHTML !== data.fragments[name]) { el.innerHTML = data.fragments[name]; }
        });
      });
      if (data.points && data.points.length) {
        document.dispatchEvent(new CustomEvent('rh:points', { detail: data.points }));
      }
      document.dispatchEvent(new CustomEvent('rh:data', { detail: data }));
      after = data.after;
    } catch (e) {
      console.warn('[live] poll failed', e);
    }
    setTimeout(poll, cfg.interval || 1000);
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.dispatchEvent(new CustomEvent('rh:points', { detail: cfg.track || [] }));   // history rendered with the page
    setTimeout(poll, cfg.interval || 1000);
  });
})();
