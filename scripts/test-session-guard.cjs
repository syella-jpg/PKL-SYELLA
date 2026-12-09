const fs=require('fs'),vm=require('vm'),path=require('path'),assert=require('node:assert/strict');
const source=fs.readFileSync('dashboard/session-guard.js','utf8'),token='a'.repeat(64),user={username:'synthetic-user',uploadToken:token};
const valid=()=>new Response(JSON.stringify({success:true,access:{revision:1,permissions:['account:login']}}),{headers:{'Content-Type':'application/json'}});
const denied=()=>new Response('{}',{status:401});
function fixture(record,handler,href='https://example.test/dashboard/Rev%20SI(UNIT).html'){
 const data=new Map(),events=new Map(),attrs=new Map([['data-session-pending','']]),calls=[],redirects=[];
 if(record!==undefined)data.set('konimex_login_user',typeof record==='string'?record:JSON.stringify(record));
 const storage={get length(){return data.size;},key:i=>[...data.keys()][i],getItem:k=>data.get(k)||null,setItem:(k,v)=>data.set(k,v),removeItem:k=>data.delete(k)};
 function element(){return {children:[],style:{},setAttribute(){},append(...nodes){this.children.push(...nodes);},remove(){this.removed=true;}};}
 const document={documentElement:{setAttribute:(k,v)=>attrs.set(k,v),removeAttribute:k=>attrs.delete(k)},body:element(),addEventListener:(k,v)=>events.set(k,v),createElement:element};
 const url=new URL(href),location={href,protocol:url.protocol,origin:url.origin,replace:v=>redirects.push(v)};
 const window={fetch:async(input,options)=>{calls.push([String(input),options]);return handler(input,options);},addEventListener:(k,v)=>events.set(k,v)};
 vm.runInNewContext(source,{window,document,sessionStorage:storage,location,URL,Response,AbortController,setTimeout,clearTimeout});
 return {window,storage,events,attrs,calls,redirects,document};
}
(async()=>{
 for(const record of [undefined,'{broken',{}, {username:'synthetic-user'}, {...user,uploadToken:'invalid'}, {uploadToken:token}]){
  const f=fixture(record,()=>{throw Error('API called without session');});await f.window.PortalSession.ready;assert.equal(f.calls.length,0);assert.equal(f.redirects.length,1);assert(f.redirects[0].endsWith('/login/login.html'));assert(f.attrs.has('data-session-pending'));
 }
 for(const href of ['https://example.test/upload/kelola-file.html','https://example.test/menu/users.html','file:///home/user/Laporan%20Korporat/dashboard/TM%20BOD.html']){
  const f=fixture(undefined,valid,href);assert(f.redirects[0].endsWith('/login/login.html'));assert(!f.redirects[0].includes('/dashboard/login'));
 }
 for(const status of [401,403]){const f=fixture(user,()=>new Response('{}',{status}));await f.window.PortalSession.ready;assert.equal(f.storage.getItem('konimex_login_user'),null);assert(f.attrs.has('data-session-pending'));assert.equal(f.redirects.length,1);}
 let release;const f=fixture(user,url=>String(url).includes('user_access_api')?new Promise(resolve=>release=resolve):valid());
 const read=f.window.fetch('../api/report.php?endpoint=unit_api');assert.equal(f.calls.length,1,'Report read waits for verification');assert(f.attrs.has('data-session-pending'));assert.equal(f.calls[0][1].headers.Authorization,'Bearer '+token);release(valid());await read;assert.equal(f.calls.length,2);assert(!f.attrs.has('data-session-pending'));assert(f.window.PortalSession.authenticated());
 f.events.get('pagehide')();assert(f.attrs.has('data-session-pending'));assert(f.window.PortalSession.authenticated());
 f.events.get('pageshow')({persisted:true});release(denied());await new Promise(r=>setImmediate(r));assert.equal(f.redirects.length,1,'Back navigation rechecks expiry');assert(f.attrs.has('data-session-pending'));
 // Returning from a file picker or minimized window must not blank a verified page.
 let resume;let initial=true;const focus=fixture(user,()=>initial?valid():new Promise(resolve=>resume=resolve));
 await focus.window.PortalSession.ready;initial=false;focus.events.get('focus')();
 assert(!focus.attrs.has('data-session-pending'),'Focus revalidation stays visible');
 assert(focus.window.PortalSession.authenticated(),'Verified session remains usable during recheck');
 resume(new Response('{}',{status:503}));await new Promise(r=>setImmediate(r));
 assert(!focus.attrs.has('data-session-pending'),'Temporary background failure does not hide page');
 assert.equal(focus.document.body.children.length,0,'No blocking overlay for background failure');
 focus.events.get('pagehide')();focus.events.get('pageshow')({persisted:true});
 assert(!focus.attrs.has('data-session-pending'),'Back navigation immediately restores verified page');
 resume(denied());await new Promise(r=>setImmediate(r));assert.equal(focus.redirects.length,1,'Expired background session redirects');
 const offline=fixture(user,()=>Promise.reject(Error('offline')));await offline.window.PortalSession.ready;assert(offline.storage.getItem('konimex_login_user'),'Temporary failures preserve session');assert(offline.attrs.has('data-session-pending'));assert.equal(offline.document.body.children.length,1,'Retry message visible');assert.equal((await offline.window.fetch('../api/report.php?endpoint=unit_api')).status,503);assert.equal(offline.calls.length,1,'No report reads while verification unavailable');
 let alive=true;const expiry=fixture(user,()=>alive?valid():denied());await expiry.window.PortalSession.ready;alive=false;await expiry.window.fetch('../api/report.php?endpoint=unit_api');assert.equal(expiry.redirects.length,1,'API 401 redirects');
 const logout=fixture(user,valid);await logout.window.PortalSession.ready;logout.storage.removeItem('konimex_login_user');logout.events.get('focus')();assert.equal(logout.redirects.length,1,'Missing session on focus redirects');
 let pages=0;for(const folder of ['dashboard','menu','upload'])for(const file of fs.readdirSync(folder).filter(name=>name.endsWith('.html'))){const html=fs.readFileSync(path.join(folder,file),'utf8');assert(/<html\b[^>]*data-session-pending/.test(html),file+' is initially concealed');assert(/<head\b[^>]*><style>html\[data-session-pending\]/.test(html),file+' early visibility rule');const scripts=[...html.matchAll(/<script\b[^>]*src="([^"]+)"/g)];assert(scripts[0][1].includes('session-guard.js'),file+' guard loads first');assert(fs.existsSync(path.resolve(folder,scripts[0][1].split('?')[0])),file+' guard resolves');pages++;}
 assert(!fs.readFileSync('login/login.html','utf8').includes('session-guard.js'),'Login stays public');
 console.log('PASS '+pages+' protected pages: missing/malformed/expired sessions, API gating, valid login, back/focus checks, local/Vercel paths, temporary failures and public login. Synthetic sessions only.');
})().catch(error=>{console.error(error);process.exitCode=1;});
