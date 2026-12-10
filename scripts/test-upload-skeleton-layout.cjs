const fs=require('fs'),vm=require('vm'),assert=require('node:assert/strict');
const nodes=[],events={},frames=[];
function el(){return {setAttribute(){},getAttribute:name=>name==='data-loading-layout'?'upload':null,appendChild:n=>nodes.push(n)};}
const document={body:el(),head:el(),readyState:'loading',createElement:el,addEventListener:(name,fn)=>events[name]=fn};
const window={fetch:async()=>({}),addEventListener:(name,fn)=>events[name]=fn,requestAnimationFrame:fn=>frames.push(fn)};
vm.runInNewContext(fs.readFileSync('dashboard/loading-skeleton.js','utf8'),{window,document,location:new URL('https://example.test/upload/page.html'),URL,setTimeout,clearTimeout});
const panel=nodes[1];
assert(panel.className.includes('portal-loading-upload'));
for(const name of ['header','nav','card','title','template','drop','submit'])assert(panel.innerHTML.includes('portal-loading-upload-'+name),name);
assert.equal((panel.innerHTML.match(/portal-loading-upload-select/g)||[]).length,2,'Section and period placeholders');
assert(!panel.innerHTML.includes('portal-loading-side'),'No dashboard sidebar');
assert(!panel.innerHTML.includes('portal-loading-chart'),'No dashboard chart');
assert(panel.innerHTML.includes('aria-hidden="true"'));
events.load();assert(panel.hidden,'Initial shell clears after loading');
const html=fs.readFileSync('upload/page.html','utf8');assert(html.includes('data-loading-layout="upload"'));assert(html.includes('loading-skeleton.js?v=upload-layout-20261210'));
console.log('PASS upload skeleton matches form sections, no sidebar/chart, clears after load, scoped to upload page. Synthetic DOM only.');
