const fs = require('fs'), vm = require('vm'), assert = require('node:assert/strict');
const source = fs.readFileSync('dashboard/loading-skeleton.js', 'utf8');
const events = {}, frames = [], timers = new Map(), nodes = []; let next = 0, handler;
const element = () => ({hidden:false, setAttribute(){}, appendChild(node){nodes.push(node);}});
const document = {head:element(), body:element(), readyState:'loading', createElement:element, addEventListener(name, fn){events[name]=fn;}};
const window = {fetch:(...args)=>handler(...args), requestAnimationFrame:fn=>frames.push(fn), addEventListener(name, fn){events[name]=fn;}};
const flush = () => {while(frames.length) frames.shift()();};
const advance = () => {for(const [id, fn] of [...timers]) {timers.delete(id); fn();}};
vm.runInNewContext(source, {window,document,URL,location:new URL('https://example.test/dashboard/UPB.html'),setTimeout:fn=>{timers.set(++next,fn);return next;},clearTimeout:id=>timers.delete(id)});
(async()=>{
 const panel=nodes[1]; assert(panel.className.includes('initial'));
 events.load(); assert(panel.hidden,'Initial shell disappears after load');
 let resolve; handler=()=>new Promise(r=>resolve=r);
 const request=window.fetch('../api/report.php?endpoint=bod_mnj_api'); advance(); assert(!panel.hidden); assert(panel.className.includes('update'));
 resolve({json:async()=>({success:true})}); await request; flush(); assert(panel.hidden);
 const a=window.PortalLoading.begin(), b=window.PortalLoading.begin(); advance(); a(); a(); flush(); assert(!panel.hidden,'Concurrent work remains visible; finish is idempotent'); b(); flush(); assert(panel.hidden);
 handler=()=>Promise.reject(Error('offline')); await assert.rejects(window.fetch('../api/report.php')); flush(); assert(panel.hidden,'Errors clear loading');
 handler=async()=>({json:()=>new Promise(r=>resolve=r)}); const response=await window.fetch('../api/report.php'); const body=response.json(); advance(); flush(); assert(!panel.hidden,'Reading response body remains tracked'); resolve({}); await body; flush(); assert(panel.hidden);
 handler=()=>new Promise(r=>resolve=r); const background=window.fetch('../api/report.php?endpoint=user_access_api'); advance(); assert(panel.hidden,'Background login revalidation stays quiet'); resolve({}); await background;
 await assert.rejects(window.PortalLoading.run(()=>Promise.reject(Error('render failed')))); flush(); assert(panel.hidden);
 for(const dir of ['dashboard','menu','upload'])for(const file of fs.readdirSync(dir).filter(f=>f.endsWith('.html'))){const html=fs.readFileSync(dir+'/'+file,'utf8');if(html.includes('session-guard.js')){assert(html.includes('loading-skeleton.js'),file);assert(html.indexOf('session-guard.js')<html.indexOf('loading-skeleton.js'));}}
 assert(!source.includes('location.reload')); assert(source.includes('prefers-reduced-motion'));
 console.log('PASS skeleton: initial load, concurrent requests, body reads, errors, background session, render tasks, protected pages. Synthetic requests only.');
})().catch(e=>{console.error(e);process.exitCode=1;});
