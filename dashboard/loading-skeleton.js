/* Shared loading feedback. Never reload or hide an already rendered page. */
(function (g) {
  'use strict';
  if (g.PortalLoading) return;
  const d = document;
  const style = d.createElement('style');
  style.textContent = `
.portal-loading{visibility:visible!important;position:fixed;z-index:2147483645;box-sizing:border-box;font:14px Inter,Arial,sans-serif;color:#40365d;pointer-events:none}
.portal-loading-initial{inset:0;background:#f7f7fb;display:grid;grid-template-columns:210px 1fr;gap:28px;padding:24px}
.portal-loading-side{background:#e8e3f5;border-radius:16px;padding:24px 18px}
.portal-loading-main{padding:24px;min-width:0}
.portal-loading-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin:28px 0}
.portal-loading-card{background:white;border:1px solid #ebe8f2;border-radius:16px;padding:24px}
.portal-loading-bar{height:14px;border-radius:6px;background:linear-gradient(90deg,#eae7f0 25%,#f6f4fa 50%,#eae7f0 75%);background-size:200% 100%;animation:portal-shimmer 1.5s ease-in-out infinite;margin:0 0 18px}
.portal-loading-chart{height:220px;margin-top:24px}
.portal-loading-caption{margin:0 0 20px;font-weight:600}
.portal-loading-update{right:20px;bottom:20px;width:260px;background:#fff;border:1px solid #e2dcf0;border-radius:14px;padding:18px;box-shadow:0 6px 24px #34225a18}
.portal-loading-update .portal-loading-bar{height:9px;margin-bottom:10px}
.portal-loading[hidden]{display:none!important}

/* Upload uses a centered form, matching upload/page.html instead of a dashboard. */
.portal-loading-upload{display:block;padding:0;overflow:auto;background:#f4f4f4;color:#1f2430}
.portal-loading-upload-header{height:56px;padding:0 28px;display:flex;align-items:center;justify-content:space-between;background:#fff;border-bottom:1px solid #e6e6e6}
.portal-loading-upload-header .portal-loading-bar{margin:0;width:120px;height:21px}
.portal-loading-upload-header .portal-loading-bar:last-child{width:160px;height:16px}
.portal-loading-upload-main{padding:38px 16px 48px}
.portal-loading-upload-nav{max-width:616px;margin:0 auto 16px;display:flex;justify-content:space-between;gap:12px}
.portal-loading-upload-nav .portal-loading-bar{width:140px;height:38px;margin:0;border-radius:10px}
.portal-loading-upload-nav .portal-loading-bar:last-child{width:100px}
.portal-loading-upload-card{box-sizing:border-box;max-width:616px;margin:0 auto;background:#fff;border-radius:24px;padding:32px 32px 36px;box-shadow:0 1px 3px #0000000d}
.portal-loading-upload-card .portal-loading-bar{background-image:linear-gradient(90deg,#e8eaee 25%,#f5f6f8 50%,#e8eaee 75%)}
.portal-loading-upload-title{width:220px;max-width:80%;height:25px;margin-bottom:30px}
.portal-loading-upload-field{margin-top:28px}
.portal-loading-upload-label{width:135px;height:12px;margin-bottom:8px}
.portal-loading-upload-select{height:42px;border-radius:10px;margin:0}
.portal-loading-upload-template{height:76px;margin-top:20px;border:1px solid #e3e7ee;background:#f8fafc;border-radius:12px;padding:20px}
.portal-loading-upload-template .portal-loading-bar{width:55%;height:11px;margin:0 0 10px}
.portal-loading-upload-template .portal-loading-bar:last-child{width:38%}
.portal-loading-upload-drop{min-height:224px;box-sizing:border-box;border:2px dashed #e6c9ca;border-radius:12px;background:#fffbfb;display:flex;flex-direction:column;justify-content:center;align-items:center;padding:24px}
.portal-loading-upload-icon{width:56px;height:56px;border-radius:50%;margin-bottom:18px}
.portal-loading-upload-drop .portal-loading-bar:not(.portal-loading-upload-icon){width:65%;height:12px;margin:0 0 10px}
.portal-loading-upload-submit{width:145px;height:42px;border-radius:10px;margin:28px 0 0 auto}
.portal-loading-sr{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap}
@media(max-width:480px){.portal-loading-upload-main{padding:24px 12px}.portal-loading-upload-card{padding:24px 20px}.portal-loading-upload-header{padding:0 16px}.portal-loading-upload-header .portal-loading-bar:last-child{width:100px}}

@keyframes portal-shimmer{to{background-position:-200% 0}}
@media(prefers-reduced-motion:reduce){.portal-loading-bar{animation:none}}
@media(max-width:700px){.portal-loading-initial{grid-template-columns:1fr;padding:16px;gap:0}.portal-loading-side{display:none}.portal-loading-main{padding:8px}.portal-loading-cards{grid-template-columns:1fr}.portal-loading-chart{height:140px}.portal-loading-update{right:12px;bottom:12px;width:230px}}
`;
  d.head.appendChild(style);
  let panel, initial = true, loaded = d.readyState === 'complete', sessionReady = !g.PortalSession;
  let count = 0, timer;
  function mount() {
    if (panel || !d.body) return;
    panel = d.createElement('div');
    panel.setAttribute('role', 'status');
    panel.setAttribute('aria-live', 'polite');
    d.body.appendChild(panel);
    paint();
  }
  function paint() {
    if (!panel) return;
    panel.className = 'portal-loading ' + (initial ? 'portal-loading-initial' : 'portal-loading-update');
    panel.hidden = !initial && count === 0;
    if(initial && d.body?.getAttribute?.('data-loading-layout') === 'upload'){
      panel.className += ' portal-loading-upload';
      const bar = cls => '<div class="portal-loading-bar '+cls+'"></div>';
      const field = () => '<div class="portal-loading-upload-field">'+bar('portal-loading-upload-label')+bar('portal-loading-upload-select')+'</div>';
      panel.innerHTML = '<span class="portal-loading-sr">Memuat halaman upload…</span><div aria-hidden="true"><div class="portal-loading-upload-header">'+bar('')+bar('')+'</div><div class="portal-loading-upload-main"><div class="portal-loading-upload-nav">'+bar('')+bar('')+'</div><div class="portal-loading-upload-card">'+bar('portal-loading-upload-title')+field()+field()+'<div class="portal-loading-upload-template">'+bar('')+bar('')+'</div><div class="portal-loading-upload-field">'+bar('portal-loading-upload-label')+'<div class="portal-loading-upload-drop">'+bar('portal-loading-upload-icon')+bar('')+bar('')+'</div></div>'+bar('portal-loading-upload-submit')+'</div></div></div>';
      return;
    }
    const bars = '<div class="portal-loading-bar"></div><div class="portal-loading-bar" style="width:65%"></div>';
    panel.innerHTML = initial
      ? '<aside class="portal-loading-side" aria-hidden="true">' + bars.repeat(4) + '</aside><div class="portal-loading-main"><p class="portal-loading-caption">Memuat halaman…</p><div aria-hidden="true">' + bars + '<div class="portal-loading-cards">' + ('<div class="portal-loading-card">' + bars + '</div>').repeat(3) + '</div><div class="portal-loading-card portal-loading-chart">' + bars.repeat(3) + '</div></div></div>'
      : '<p class="portal-loading-caption">Memproses data…</p><div aria-hidden="true">' + bars + '</div>';
  }
  function settle() {
    clearTimeout(timer);
    if (initial && loaded && sessionReady && count === 0) initial = false;
    if (initial || count === 0) paint();
    else timer = setTimeout(paint, 250); // Fast/cache reads do not flash a skeleton.
  }
  function begin() {
    count++;
    settle();
    let done = false;
    return function () {
      if (done) return;
      done = true;
      // Let DOM/chart updates queued by the response run before feedback disappears.
      g.requestAnimationFrame(() => g.requestAnimationFrame(() => { count--; settle(); }));
    };
  }
  function foreground(input) {
    try {
      const url = new URL(typeof input === 'string' || input instanceof URL ? input : input.url, location.href);
      return (url.origin === location.origin || location.protocol === 'file:' && url.origin === 'http://127.0.0.1:8000')
        && /\/(?:api|dashboard|upload)\//.test(url.pathname)
        && !/(?:user_access|analysis_locks)_api/.test(url.href);
    } catch (_) { return false; }
  }
  const fetch = g.fetch.bind(g);
  g.fetch = async function (input, options) {
    if (!foreground(input)) return fetch(input, options);
    const end = begin();
    try {
      const response = await fetch(input, options);
      // Reading JSON/files may take longer than receiving HTTP headers.
      for (const method of ['json', 'text', 'blob', 'arrayBuffer', 'formData']) {
        if (typeof response[method] !== 'function') continue;
        const read = response[method].bind(response);
        response[method] = async function (...args) {
          const finish = begin();
          try { return await read(...args); } finally { finish(); }
        };
      }
      return response;
    } finally { end(); }
  };
  if (g.XMLHttpRequest) {
    const open = g.XMLHttpRequest.prototype.open, send = g.XMLHttpRequest.prototype.send;
    const tracked = new WeakSet();
    g.XMLHttpRequest.prototype.open = function (method, url, ...args) {
      if (foreground(String(url))) tracked.add(this); else tracked.delete(this);
      return open.call(this, method, url, ...args);
    };
    g.XMLHttpRequest.prototype.send = function (...args) {
      if (!tracked.has(this)) return send.apply(this, args);
      const end = begin();
      this.addEventListener('loadend', end, {once:true});
      try { return send.apply(this, args); } catch (error) { end(); throw error; }
    };
  }
  g.PortalLoading = {begin, async run(task) { const end = begin(); try { return await task(); } finally { end(); } }};
  if (g.PortalSession) Promise.resolve(g.PortalSession.ready).finally(() => {sessionReady = true; settle();});
  d.addEventListener('DOMContentLoaded', mount, {once:true});
  g.addEventListener('load', () => {loaded = true; settle();}, {once:true});
  g.addEventListener('pageshow', () => {if (d.readyState === 'complete') {loaded = true; settle();}});
  mount();
})(window);
