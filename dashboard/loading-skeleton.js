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


/* Page-specific silhouettes, with the same dimensions as their actual workspace. */
.portal-loading-initial.portal-loading-menu{display:block;padding:0;overflow:auto;background:#f3f6fb}
.portal-loading-menu-header{height:76px;background:#fff;border-bottom:1px solid #e3e8f0;display:flex;align-items:center;justify-content:space-between;padding:0 max(24px,calc((100vw - 1240px)/2))}
.portal-loading-menu-header .portal-loading-bar{width:170px;height:28px;margin:0}
.portal-loading-menu-header .portal-loading-bar:last-child{width:125px;height:20px}
.portal-loading-menu-main{box-sizing:border-box;width:min(1240px,100%);margin:0 auto;padding:42px 24px 64px}
.portal-loading-menu-heading{display:flex;justify-content:space-between;align-items:center;gap:24px;margin-bottom:28px}
.portal-loading-menu-heading>div:first-child{flex:1}.portal-loading-menu-title{height:36px;width:280px;max-width:100%;margin-bottom:12px}
.portal-loading-menu-subtitle{width:230px;max-width:100%;height:14px;margin:0}
.portal-loading-menu-actions{display:flex;gap:12px}.portal-loading-menu-action{width:128px;height:42px;margin:0;border-radius:10px}
.portal-loading-menu-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}
.portal-loading-menu-tile{box-sizing:border-box;min-height:128px;padding:18px;background:#fff;border:1px solid #e0e7f1;border-radius:15px}
.portal-loading-menu-tag{width:90px;height:20px;border-radius:14px;margin:2px 0 16px}.portal-loading-menu-name{height:15px;width:92%;margin-bottom:10px}.portal-loading-menu-name-short{height:12px;width:60%;margin:0}
.portal-loading-initial.portal-loading-tm{display:grid;grid-template-columns:226px minmax(0,1fr);gap:0;padding:0;overflow:auto;background:white}
.portal-loading-tm-side{background:#4a3bd4;min-height:100%;padding:38px 22px;box-sizing:border-box}
.portal-loading-tm-logo{height:30px;width:160px;max-width:100%;margin:0 0 34px}.portal-loading-tm-link{height:54px;border-radius:10px;margin-bottom:16px}
.portal-loading-tm-side .portal-loading-bar{background-image:linear-gradient(90deg,#ffffff24 25%,#ffffff40 50%,#ffffff24 75%)}
.portal-loading-tm-workspace{min-width:0}.portal-loading-tm-head{height:120px;box-sizing:border-box;background:#9b8cff;padding:28px 32px 22px;display:flex;justify-content:space-between;align-items:flex-end}
.portal-loading-tm-menu{width:110px;height:30px;margin:0 0 12px}.portal-loading-tm-title{width:110px;height:24px;margin:0}.portal-loading-tm-quarter{width:138px;height:32px;border-radius:10px;margin:0}
.portal-loading-tm-tools{padding:14px 20px 0;display:flex;justify-content:flex-end}.portal-loading-tm-button{width:130px;height:40px;border-radius:10px;margin:0}
.portal-loading-tm-content{padding:10px 28px 48px}.portal-loading-tm-status{width:210px;height:12px;margin:4px 0 30px}
.portal-loading-tm-section{width:130px;height:24px;margin:0 0 24px}.portal-loading-tm-label{width:130px;height:12px;margin:0 0 10px}
.portal-loading-tm-year{width:100px;height:36px;margin:0 0 14px}.portal-loading-tm-date{width:140px;height:40px;margin:0 0 10px}.portal-loading-tm-help{width:70%;height:12px;margin:0 0 26px}
.portal-loading-tm-search{max-width:760px;height:38px;border-radius:10px;margin:0 0 12px}.portal-loading-tm-count{width:180px;height:12px;margin:0 0 24px}
.portal-loading-tm-editor{padding:24px 22px;background:#f7f5ff;border-radius:24px;box-sizing:border-box;min-height:260px}.portal-loading-tm-toolbar{height:42px;border:1px solid #dfdaf0;border-radius:12px 12px 0 0;display:flex;gap:12px;align-items:center;padding:0 16px;background:#fafafa}.portal-loading-tm-tool{width:18px;height:18px;margin:0}
.portal-loading-tm-editor-body{height:170px;border:1px solid #dfdaf0;border-top:0;padding:24px 16px;border-radius:0 0 10px 10px}.portal-loading-tm-editor-body .portal-loading-bar{width:80%}
@media(max-width:960px){.portal-loading-menu-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:820px){.portal-loading-initial.portal-loading-tm{grid-template-columns:1fr}.portal-loading-tm-side{display:none}}
@media(max-width:640px){.portal-loading-menu-header{height:66px;padding:0 18px}.portal-loading-menu-main{padding:30px 18px 48px}.portal-loading-menu-heading{flex-wrap:wrap}.portal-loading-menu-actions{width:100%}.portal-loading-menu-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.portal-loading-menu-tile{padding:14px;min-height:122px}.portal-loading-tm-head{padding:24px 20px}.portal-loading-tm-content{padding:10px 20px 40px}.portal-loading-tm-help{width:95%}}
@media(max-width:390px){.portal-loading-menu-grid{grid-template-columns:1fr}}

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
    const layout = d.body?.getAttribute?.('data-loading-layout');
    if(initial && (layout === 'menu' || layout === 'tm-bod')){
      const bar = cls => '<div class="portal-loading-bar '+cls+'"></div>';
      const label = '<span class="portal-loading-sr">Memuat halaman…</span>';
      if(layout === 'menu'){
        panel.className += ' portal-loading-menu';
        const tile = '<div class="portal-loading-menu-tile">'+bar('portal-loading-menu-tag')+bar('portal-loading-menu-name')+bar('portal-loading-menu-name-short')+'</div>';
        panel.innerHTML = label+'<div aria-hidden="true"><div class="portal-loading-menu-header">'+bar('')+bar('')+'</div><div class="portal-loading-menu-main"><div class="portal-loading-menu-heading"><div>'+bar('portal-loading-menu-title')+bar('portal-loading-menu-subtitle')+'</div><div class="portal-loading-menu-actions">'+bar('portal-loading-menu-action').repeat(2)+'</div></div><div class="portal-loading-menu-grid">'+tile.repeat(20)+'</div></div></div>';
      }else{
        panel.className += ' portal-loading-tm';
        panel.innerHTML = label+'<div class="portal-loading-tm-side" aria-hidden="true">'+bar('portal-loading-tm-logo')+bar('portal-loading-tm-link').repeat(2)+'</div><div class="portal-loading-tm-workspace" aria-hidden="true"><div class="portal-loading-tm-head"><div>'+bar('portal-loading-tm-menu')+bar('portal-loading-tm-title')+'</div>'+bar('portal-loading-tm-quarter')+'</div><div class="portal-loading-tm-tools">'+bar('portal-loading-tm-button')+'</div><div class="portal-loading-tm-content">'+bar('portal-loading-tm-status')+bar('portal-loading-tm-section')+bar('portal-loading-tm-label')+bar('portal-loading-tm-year')+bar('portal-loading-tm-label')+bar('portal-loading-tm-date')+bar('portal-loading-tm-help')+bar('portal-loading-tm-label')+bar('portal-loading-tm-search')+bar('portal-loading-tm-count')+'<div class="portal-loading-tm-editor">'+bar('portal-loading-tm-label')+'<div class="portal-loading-tm-toolbar">'+bar('portal-loading-tm-tool').repeat(8)+'</div><div class="portal-loading-tm-editor-body">'+bar('')+bar('')+'</div></div></div></div>';
      }
      return;
    }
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
