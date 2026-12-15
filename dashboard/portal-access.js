(function(g){
 const style=document.createElement('style');style.textContent='[hidden]{display:none!important}';document.head.append(style);
 const session=()=>{try{return JSON.parse(sessionStorage.getItem('konimex_login_user')||'null');}catch{return null;}};
 const username=()=>String(session()?.username||'').trim().toLowerCase();
 const access=()=>session()?.access;
 const can=key=>!!session()?.uploadToken&&(!access()||access().permissions.includes(key));
 const reportKey=title=>{if(title==='TM BOD')return 'dashboard:tm';return Object.entries(access()?.catalog||{}).find(([key,item])=>key.startsWith('dashboard:')&&item.label.toUpperCase()===String(title).toUpperCase())?.[0];};
 const reportGranted=title=>!access()||!!reportKey(title)&&can(reportKey(title));
 const gb=()=>/^gb [1-6]$/.test(username())?Number(username().slice(-1)):null;
 const pharma=()=>['pharma','hce','food'].includes(username())||gb()!==null;
 const division=()=>allowedTabs()[0];
 const special=()=>['ethical','ib'].includes(username());
 const restricted=()=>pharma()||special();
 const allowedTabs=()=>special()?(username()==='ethical'?['ETHICAL']:['INTERNATIONAL BUSINESS','IB','EBITDA IB']):(username()==='hce'||gb()&&[2,3].includes(gb()))?['HCE']:(username()==='food'||gb()&&[5,6].includes(gb()))?['FOOD','BISKUIT','CANDY']:['PHARMA','FARMASI'];
 const reports=['Revenue Konimex Selling Out (RP)','MCM Konimex Sell In (RP)','Revenue Konimex Selling In (RP)','Ratio Biaya (Biaya vs Selling in)','RATIO SELL OUT VS SELL IN (RUPIAH)','RATIO SELL OUT VS SELL IN (UNIT)','MTM Contribution','Revenue Konimex sell in (Unit)','Revenue Konimex Sell Out (UNIT)','Achievement & Growth Sell Out & Sell In (RP & UNIT)'];
 const pages=['Revenue SO(RP).html','MCM KX SI.html','Revenue KX SI.html','Ratio Biaya.html','Ratio Sell Out Sell In (Rupiah).html','Ratio Sell Out Sell In (Unit).html','MTM Contribution.html','Rev SI(UNIT).html','Rev SO(UNIT).html','Achievement Growth.html'];
 const sections=['UNIT & Revenue','REVENUE VERSI EDP MNJ','BIAYA','TARGET REVENUE','TARGET UNIT SELL OUT','REVENUE VERSI EDP MNJ Target','BOD KX Sell In'];
 const sectionKey=value=>value==='REVENUE VERSI EDP MNJ'?'UNIT & Revenue':value;
 const allowedSections=()=>(special()?[username().toUpperCase()]:sections).filter(s=>can('menu:upload')&&can('upload:'+sectionKey(s)));
 g.PortalAccess={division,pharma,restricted,username,can,configured:()=>!!access(),managesUsers:()=>access()?can('settings:users'):username()==='admin 2',gbLabel:()=>gb()?'GB '+gb():null,reports:list=>list.filter(r=>reportGranted(r)&&(!!access()||!restricted()||(special()?r==='Ringkasan Bagian':reports.some(name=>name.toUpperCase()===r.toUpperCase())))),tabs:list=>['pharma','hce','food'].includes(username())?list.filter(t=>allowedTabs().includes(t.toUpperCase())||g.PortalAccess.gbs().some(n=>t.toUpperCase()==='GB '+n)):access()?.tabs?.[decodeURIComponent(location.pathname.split('/').pop())]?list.filter(t=>access().tabs[decodeURIComponent(location.pathname.split('/').pop())].some(a=>a.toUpperCase()===t.toUpperCase())):restricted()?(access()?(list.some(t=>allowedTabs().includes(t.toUpperCase()))?list.filter(t=>allowedTabs().includes(t.toUpperCase())):gb()&&list.includes('GB '+gb())?list.filter(t=>t==='GB '+gb()):list):list.filter(t=>allowedTabs().includes(t.toUpperCase()))):list,gbs:()=>gb()?[gb()]:pharma()?({hce:[2,3],food:[5,6]}[username()]||[1,4]):[1,2,3,4,5,6],section:value=>can('menu:upload')&&can('upload:'+sectionKey(value))&&(!!access()||!restricted()||allowedSections().includes(value))};
 const page=decodeURIComponent(location.pathname.split('/').pop());
 if(!access()&&restricted()&&location.pathname.includes('/dashboard/')&&!(special()?page==='Department.html':pages.includes(page)))location.replace('../menu/page.html');
 if(!can('action:analysis')){const rule=document.createElement('style');rule.textContent='#noteToolbar,.note-toolbar,#note,#save,.note-edit,.note-delete{display:none!important}';document.head.append(rule);}
 if(!can('action:tm-transfer')){const rule=document.createElement('style');rule.textContent='.note-to-tm-bod{display:none!important}';document.head.append(rule);}
 const originalGet=Storage.prototype.getItem;
 Storage.prototype.getItem=function(key){if(this===localStorage&&restricted()&&/^konimex_/.test(key)&&key!=='konimex_report_revision')return null;return originalGet.call(this,key);};
 function createLocalReadQueue(limit=2){
  let active=0;const waiting=[];
  const drain=()=>{while(active<limit&&waiting.length){const job=waiting.shift();active++;Promise.resolve().then(job.task).then(job.resolve,job.reject).finally(()=>{active--;drain();});}};
  return task=>new Promise((resolve,reject)=>{waiting.push({task,resolve,reject});drain();});
 }
 // Share the local read budget with an embedded report builder when accessible.
 let localQueueHost=g;try{if(g.top&&g.top.location.href)localQueueHost=g.top;}catch{}
 const localReadQueue=localQueueHost.PortalLocalReadQueue||(localQueueHost.PortalLocalReadQueue=createLocalReadQueue());
 const original=g.fetch;
 g.fetch=function(input,options={}){
  const url=new URL(typeof input==='string'||input instanceof URL?input:input.url,location.href);
  if(/\/(?:api|dashboard|upload)\//.test(url.pathname)&&(/\.php$/.test(url.pathname)||url.searchParams.has('endpoint')||/_api$/.test(url.pathname)||url.pathname.endsWith('/upload'))){
   const headers=new Headers(options.headers||input?.headers||{}),token=session()?.uploadToken;if(token&&!headers.has('Authorization'))headers.set('Authorization','Bearer '+token);
   options={...options,headers};
  }
  const requestToken=session()?.uploadToken;
  const read=()=>{if(options.signal?.aborted)throw new DOMException('Aborted','AbortError');return original.call(this,input,options);};
  const local=location.protocol==='file:'&&['127.0.0.1','localhost'].includes(url.hostname)&&String(options.method||input?.method||'GET').toUpperCase()==='GET'&&/\/(?:api|dashboard)\//.test(url.pathname);
  return (local?localReadQueue(read):Promise.resolve(read())).then(response=>{if(response?.status===401&&requestToken&&session()?.uploadToken===requestToken&&/\/(?:api|dashboard|upload)\//.test(url.pathname)){sessionStorage.removeItem('konimex_login_user');location.replace('../login/login.html');}return response;});
 };
 const xhrOpen=XMLHttpRequest.prototype.open,xhrSend=XMLHttpRequest.prototype.send;
 XMLHttpRequest.prototype.open=function(method,url,...args){this.portalReportRequest=/\/(?:api|dashboard|upload)\//.test(new URL(url,location.href).pathname);return xhrOpen.call(this,method,url,...args);};
 XMLHttpRequest.prototype.send=function(body){const token=session()?.uploadToken;if(this.portalReportRequest&&token)this.setRequestHeader('Authorization','Bearer '+token);return xhrSend.call(this,body);};
 document.addEventListener('DOMContentLoaded',()=>{
  document.querySelectorAll('a[href="upload.html"]').forEach(link=>link.href='../upload/page.html');
  document.querySelectorAll('a[href="login.html"]').forEach(link=>{link.href='../login/login.html';link.onclick=async event=>{event.preventDefault();try{await g.fetch(location.protocol==='file:'?'http://127.0.0.1:8000/api/report.php?endpoint=upload_files_api':'../api/report.php?endpoint=upload_files_api',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'logout'})});}finally{sessionStorage.removeItem('konimex_login_user');location.href='../login/login.html';}};});
  document.querySelectorAll('[data-permission]').forEach(el=>el.hidden=!can(el.dataset.permission));
  document.querySelectorAll('.sec[data-sec="TM BOD"]').forEach(el=>el.hidden=!can('dashboard:tm'));
  document.querySelectorAll('a[href*="kelola-file"]').forEach(el=>el.hidden=!can('files:manage'));
  document.querySelectorAll('a[href*="upload/page.html"]').forEach(el=>el.hidden=!can('menu:upload'));
  const png=document.getElementById('downloadChart');if(png&&!can('action:png'))png.hidden=true;
  for(const id of ['download','dl']){const el=document.getElementById(id);if(el&&!can('action:download'))el.hidden=true;}
  if(access()){
   const feature=Object.entries(access().catalog).find(([key,item])=>key.startsWith('dashboard:')&&item.page===page);
   if(feature&&!can(feature[0]))location.replace('../menu/page.html');
   if(location.pathname.includes('/upload/')&&page==='page.html'&&!can('menu:upload'))location.replace('../menu/page.html');
  }
  if(!restricted())return;
  const welcome=document.querySelector('.welcome');if(welcome)welcome.textContent='Selamat datang, '+username().toUpperCase();
  document.querySelectorAll('#daftarBagian option').forEach(option=>{if(!g.PortalAccess.section(option.value))option.remove();});
  document.querySelectorAll('.sec').forEach(el=>{if(el.dataset.sec!=='Dashboard')el.hidden=true;});
  document.querySelectorAll('a[href*="kelola-file"]').forEach(el=>el.hidden=!can('files:manage'));
  const userLabel=document.getElementById('userName');if(userLabel)userLabel.textContent='Welcome, '+username().toUpperCase();
  for(const id of ['download','dl']){const download=document.getElementById(id);if(download)download.hidden=!can('action:download');}
 });
 let checking=false;
 async function refreshAccess(event){
  if(checking)return;
  if(!session()?.uploadToken){if(g.PortalSession)g.PortalSession.redirect();else location.replace('../login/login.html');return;}checking=true;
  try{
   let result;
   if(g.PortalSession){result=await(event?.type==='DOMContentLoaded'?g.PortalSession.ready:g.PortalSession.validate());if(!result)return;}
   else{const endpoint=location.protocol==='file:'?'http://127.0.0.1:8000/api/report.php?endpoint=user_access_api':'../api/report.php?endpoint=user_access_api';const response=await g.fetch(endpoint,{cache:'no-store'});if(response.status===401){sessionStorage.removeItem('konimex_login_user');location.replace('../login/login.html');return;}if(!response.ok)return;result=await response.json();}
   if(!result.success)return;const current=session(),next=result.access;
   if(current&&(!current.access||current.access.revision!==next.revision)){for(let i=sessionStorage.length-1;i>=0;i--){const key=sessionStorage.key(i);if(key?.startsWith('corporate_api_cache_')||key?.startsWith('konimex_api_cache'))sessionStorage.removeItem(key);}sessionStorage.setItem('konimex_login_user',JSON.stringify({...current,access:next}));location.reload();}
  }catch{}finally{checking=false;}
 }
 document.addEventListener('DOMContentLoaded',refreshAccess);g.addEventListener?.('focus',refreshAccess);
})(window);
