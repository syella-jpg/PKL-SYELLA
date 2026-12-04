const fs=require('fs'),vm=require('vm'),assert=require('assert');
function el(){return {children:[],style:{},attributes:{},classList:{contains(){return false;},add(){}},setAttribute(k,v){this.attributes[k]=v;},append(...nodes){this.children.push(...nodes);for(const n of nodes)n.parentElement=this;},before(node){this.beforeNode=node;},after(node){this.afterNode=node;},remove(){this.removed=true;}};}
const document={head:el(),body:el(),readyState:'complete',createElement:el,getElementById(){return null;}},window={};vm.runInNewContext(fs.readFileSync('dashboard/download-progress.js','utf8'),{window,document,WeakSet,setTimeout,Blob});
(async()=>{
 const anchor=el();anchor.id='templateHelp';const finish=window.DownloadProgress.start(anchor),box=anchor.afterNode;assert(box,'Indicator inserted below template box');
 finish.update(25,100);assert.equal(box.children[0].textContent,'Mengunduh 25%');assert.equal(box.children[1].children[0].style.width,'25%');finish.complete();assert.equal(box.children[0].textContent,'Selesai · 100%');finish();assert(box.removed);
 const updates=[],response=new Response(new ReadableStream({start(c){c.enqueue(new Uint8Array([1,2]));c.enqueue(new Uint8Array([3,4]));c.close();}}),{headers:{'Content-Length':'4','Content-Type':'test/binary'}});
 const result=await window.DownloadProgress.blob(response,{update:(n,total)=>updates.push([n,total])});assert.deepEqual([...new Uint8Array(await result.arrayBuffer())],[1,2,3,4]);assert.deepEqual(updates,[[0,4],[2,4],[4,4]]);
 const unknown=new Response('abc');let measured=false;assert.equal(await(await window.DownloadProgress.blob(unknown,{update:()=>measured=true})).text(),'abc');assert(!measured,'No invented percentage without length');
 const controls=el();controls.classList.contains=name=>name==='ctrl';const download=el();download.id='dl';download.innerHTML='Unduh Data';download.parentElement=controls;const end=window.DownloadProgress.start(download);assert(controls.children.length===1,'Line below full control group');assert.equal(download.textContent,'Menyiapkan…');end();assert.equal(download.innerHTML,'Unduh Data');
 const button=el();const f=window.DownloadProgress.start(button);assert(button.beforeNode,'Wrapper inserted at button position');f();
 await assert.rejects(window.DownloadProgress.run(async()=>{throw Error('failure');}));assert(document.body.children.at(-1).removed,'Error cleans indicator');
 console.log('PASS inline button/template placement, measured byte progress, unchanged file bytes, unknown-size fallback and error cleanup.');
})().catch(e=>{console.error(e);process.exitCode=1});
