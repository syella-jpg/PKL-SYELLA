const fs=require('fs'),vm=require('vm'),assert=require('node:assert/strict');
const source=fs.readFileSync('dashboard/loading-skeleton.js','utf8');
for(const layout of ['menu','tm-bod']){
 const nodes=[],events={};
 const el=()=>({setAttribute(){},getAttribute:name=>name==='data-loading-layout'?layout:null,appendChild:n=>nodes.push(n)});
 const document={body:el(),head:el(),readyState:'loading',createElement:el,addEventListener:(name,fn)=>events[name]=fn};
 const window={fetch:async()=>({}),requestAnimationFrame:fn=>fn(),addEventListener:(name,fn)=>events[name]=fn};
 vm.runInNewContext(source,{window,document,location:new URL('https://example.test/menu/page.html'),URL,setTimeout,clearTimeout});
 const panel=nodes[1];assert(!panel.innerHTML.includes('portal-loading-chart'));
 if(layout==='menu'){
  assert(panel.className.includes('portal-loading-menu'));
  assert(!panel.innerHTML.includes('portal-loading-side'));
  for(const part of ['header','heading','actions','grid','tile'])assert(panel.innerHTML.includes('portal-loading-menu-'+part));
  assert.equal((panel.innerHTML.match(/class="portal-loading-menu-tile"/g)||[]).length,20);
 }else{
  assert(panel.className.includes('portal-loading-tm'));
  for(const part of ['side','head','quarter','year','date','search','editor','toolbar'])assert(panel.innerHTML.includes('portal-loading-tm-'+part));
 }
 events.load();assert(panel.hidden,'Loading clears '+layout);
 const path=layout==='menu'?'menu/page.html':'dashboard/TM BOD.html';const html=fs.readFileSync(path,'utf8');assert(html.includes('data-loading-layout="'+layout+'"'));assert(html.includes('loading-skeleton.js?v=page-layouts-20261210'));
}
console.log('PASS Menu card-grid and TM BOD workspace skeletons, scoped markup, load completion and cache version. Synthetic DOM only.');
