const fs=require('fs'),vm=require('vm'),assert=require('node:assert/strict');
const source=fs.readFileSync('upload/kelola-file.js','utf8');
function fixture(){
 const elements={};
 function el(){return {value:'',textContent:'',innerHTML:'',attrs:{},setAttribute(k,v){this.attrs[k]=v;},removeAttribute(k){delete this.attrs[k];},replaceChildren(){this.innerHTML='';},querySelectorAll(){return [];},addEventListener(){},close(){},open:false};}
 for(const id of ['period','search','role','rows','summary','status','details','detailRows','detailStatus','closeDetails','downloadRaw'])elements[id]=el();
 const body=el(),requests=[],events={};
 const context={window:{addEventListener:(name,handler)=>{events[name]=handler;}},document:{body,visibilityState:'visible',addEventListener:(name,handler)=>{events[name]=handler;},getElementById:id=>elements[id]},sessionStorage:{getItem:()=>JSON.stringify({username:'admin 2',uploadToken:'synthetic'})},location:{protocol:'file:'},Intl,Date,URLSearchParams,FileManagerGroups:{groups:rows=>rows},fetch:()=>new Promise((resolve,reject)=>requests.push({resolve,reject}))};
 vm.runInNewContext(source,context);return {elements,body,requests,events};
}
const tick=()=>new Promise(r=>setImmediate(r));
const response=()=>({ok:true,json:async()=>({success:true,period:'2026-11',data:[]})});
(async()=>{
 const f=fixture();assert.equal((f.elements.rows.innerHTML.match(/file-skeleton-row/g)||[]).length,8);assert.equal(f.elements.rows.attrs['aria-busy'],'true');
 f.requests[0].resolve(response());await tick();assert(!f.elements.rows.innerHTML.includes('file-skeleton-row'));assert(!('data-table-loading' in f.body.attrs));
 const first=f.elements.period.onchange();const second=f.elements.period.onchange();f.requests[1].resolve(response());await tick();assert('data-table-loading' in f.body.attrs,'Old request cannot dismiss current skeleton');f.requests[2].reject(Error('Synthetic offline'));await Promise.all([first,second]);assert.equal(f.elements.rows.innerHTML,'');assert.equal(f.elements.status.textContent,'Synthetic offline');assert(!('aria-busy' in f.elements.rows.attrs));
 const synced=fixture();synced.requests[0].resolve(response());await tick();
 for(const [name,event] of [['focus',{}],['pageshow',{persisted:true}],['visibilitychange',{}],['storage',{key:'konimex_report_revision'}]]){const before=synced.requests.length;synced.events[name](event);assert.equal(synced.requests.length,before+1,name+' refreshes status');assert(!('data-table-loading' in synced.body.attrs),'Background refresh keeps current table');synced.requests[before].resolve(response());await tick();}
 assert(source.includes('!row.locked&&row.unlocked_by'),'Locked uploads do not display historical open status');
 const html=fs.readFileSync('upload/kelola-file.html','utf8');assert(html.includes('data-loading-layout="table"'));assert(html.includes('prefers-reduced-motion'));
 console.log('PASS inline table skeleton: 8 rows, replacement, period races, failure cleanup. Synthetic requests only.');
})().catch(e=>{console.error(e);process.exitCode=1;});
