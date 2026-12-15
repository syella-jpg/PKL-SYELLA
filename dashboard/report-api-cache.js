/* Share successful report API reads across menus in this browser tab. */
(() => {
  const nativeFetch = window.fetch.bind(window);
  const prefix = 'corporate_api_cache_v4_mtm_reset:'+JSON.parse(sessionStorage.getItem('konimex_login_user')||'null')?.username+':';
  const revisionKey = 'konimex_report_revision';
  const ttl = 5 * 60 * 1000;
  const pending = new Map();
  const freshPending = new Map();
  const scopedReads = new Map();
  let activeReadScopes = 0;
  // Reuse reads only within a single export operation; never retain an export cache.
  window.ReportReadScope = {async run(task) {
    activeReadScopes++;
    try { return await task(); }
    finally { if (--activeReadScopes === 0) scopedReads.clear(); }
  }};
  let revision = readRevision();
  function readRevision() {
    try { return localStorage.getItem(revisionKey) || ''; } catch (_) { return ''; }
  }
  function clear() {
    pending.clear();
    freshPending.clear();
    scopedReads.clear();
    try {
      for (let i = sessionStorage.length - 1; i >= 0; i--) {
        const key = sessionStorage.key(i);
        if (key.startsWith(prefix)) sessionStorage.removeItem(key);
      }
    } catch (_) { /* Storage may be disabled or full. */ }
  }
  function invalidate() {
    clear();
    revision = String(Date.now()) + Math.random();
    try { localStorage.setItem(revisionKey, revision); } catch (_) {}
  }
  window.addEventListener('storage', event => {
    if(event.storageArea && event.storageArea!==localStorage)return;
    if(event.key?.startsWith(prefix)||event.key?.startsWith('konimex_api_cache_v1:'))return;
    if (event.key === null || event.key === revisionKey || /^konimex_.*(?:processed|target)/.test(event.key || '')) clear();
  });
  window.fetch = async (input, options) => {
    const url = new URL(typeof input === 'string' || input instanceof URL ? input : input.url, location.href);
    const isReport = /\/(?:dashboard|upload)\/[a-z_]+_api(?:\.php)?$/.test(url.pathname)
      || (/\/api\/report(?:\.php)?$/.test(url.pathname)&&/^[a-z_]+_api$/.test(url.searchParams.get('endpoint')||''));
    const method = String(options?.method || input?.method || 'GET').toUpperCase();
    if (method !== 'GET' && (isReport || /\/(?:upload|api)\//.test(url.pathname))) {
      const response = await nativeFetch(input, options);
      // Analysis lock status/renewal does not change report data. Invalidating here
      // makes embedded chart builders trigger one another indefinitely.
      const isAnalysisLock = url.searchParams.get('endpoint') === 'analysis_locks_api'
        || /\/analysis_locks_api(?:\.php)?$/.test(url.pathname);
      const isFileDetection = url.searchParams.get('endpoint') === 'upload_file_detection_api' || /\/upload_file_detection_api(?:\.php)?$/.test(url.pathname);
      const isUploadPrecheck = url.searchParams.get('endpoint') === 'upload_precheck_api' || /\/upload_precheck_api(?:\.php)?$/.test(url.pathname);
      if (response.ok && !isAnalysisLock && !isFileDetection && !isUploadPrecheck) invalidate();
      return response;
    }
    if (!isReport) return nativeFetch(input, options);
    // Explicit reload and cancellable requests keep normal fetch semantics.
    if (options?.signal || input?.signal) return nativeFetch(input, options);
    if (options?.cache === 'reload' || options?.cache === 'no-store' || input?.cache === 'no-store') {
      // Share only identical reads that are already in flight. Never retain a
      // completed response for reload/no-store, so subsequent reads remain fresh.
      if(typeof input!=='string'&&!(input instanceof URL))return nativeFetch(input,options);
      const currentRevision=readRevision();if(revision!==currentRevision){clear();revision=currentRevision;}
      const headers=options?.headers||{};
      const entries=typeof headers.entries==='function'?Array.from(headers.entries()):Array.isArray(headers)?headers:Object.entries(headers);
      entries.sort(([a],[b])=>String(a).localeCompare(String(b)));
      const account=sessionStorage.getItem('konimex_login_user')||'';
      const key=JSON.stringify([url.href,options?.cache,options?.credentials,options?.mode,entries,account,revision]);
      const reads=activeReadScopes>0?scopedReads:freshPending;
      let request=reads.get(key);
      if(!request){
        request=Promise.resolve().then(()=>nativeFetch(input,options));reads.set(key,request);
        request.then(response=>{if(!response.ok&&reads.get(key)===request)reads.delete(key);},()=>{if(reads.get(key)===request)reads.delete(key);});
        if(reads===freshPending)request.finally(()=>{if(reads.get(key)===request)reads.delete(key);}).catch(()=>{});
      }
      return (await request).clone();
    }
    const currentRevision = readRevision();
    if (revision !== currentRevision) { clear(); revision = currentRevision; }
    url.searchParams.sort();
    const key = prefix + url.href;
    let cached;
    try { cached = JSON.parse(sessionStorage.getItem(key) || 'null'); } catch (_) {}
    const restore = record => new Response(record.body, {status: 200, headers: {'Content-Type': 'application/json'}});
    if (cached && cached.revision === revision && Date.now() - cached.time < ttl) return restore(cached);
    if (!pending.has(key)) {
      const startedRevision = revision;
      const request = (async () => {
        const response = await nativeFetch(input, options);
        if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return response;
        const body = await response.clone().text();
        let payload;
        try { payload = JSON.parse(body); } catch (_) { return response; }
        if (payload?.success === false) return response;
        const record = {body, time: Date.now(), revision: startedRevision};
        if (readRevision() === startedRevision && pending.get(key) === request) {
          try { sessionStorage.setItem(key, JSON.stringify(record)); } catch (_) {}
        }
        return response;
      })();
      pending.set(key, request);
      request.finally(() => { if (pending.get(key) === request) pending.delete(key); }).catch(() => {});
    }
    return (await pending.get(key)).clone();
  };
})();
