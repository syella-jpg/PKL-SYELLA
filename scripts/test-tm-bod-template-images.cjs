const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
class Node{constructor(tag){this.tag=tag;this.children=[];this.style={};}append(...n){this.children.push(...n);}setAttribute(k,v){this[k]=v;}setPointerCapture(){}getBoundingClientRect(){return {width:960,height:540};}}
const png='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aX1sAAAAASUVORK5CYII=';
class Reader{readAsDataURL(){this.result=png;this.onload();}}
class Picture{constructor(){this.naturalWidth=800;this.naturalHeight=400;}decode(){return Promise.resolve();}}
const c={window:{},FileReader:Reader,Image:Picture,document:{head:new Node('head'),createElement(tag){const n=new Node(tag);if(tag==='canvas'){n.getContext=()=>({drawImage(){}});n.toDataURL=()=>png;}return n;}}};vm.createContext(c);vm.runInContext(fs.readFileSync('dashboard/tm-bod-template-images.js','utf8'),c);
(async()=>{
 const api=c.window.TmBodTemplateImages;await assert.rejects(()=>api.readImage({type:'image/svg+xml',size:4}));await assert.rejects(()=>api.readImage({type:'image/png',size:6000000}));
 const image=await api.readImage({type:'image/jpeg',size:100});assert.equal(image.width,300);assert.equal(image.height,150);
 const area=new Node('div'),stage=new Node('div'),section={images:[image]},design={sections:{analysis:section}};let changes=0,redraw=0;api.mount(area,stage,section,design,()=>changes++,()=>redraw++);
 let box=stage.children[0];box.onpointerdown({button:0,preventDefault(){},stopPropagation(){},clientX:0,clientY:0,pointerId:1});box.onpointermove({clientX:9999,clientY:-9999});box.onpointerup();assert.equal(image.x,660);assert.equal(image.y,0);
 const handle=box.children.find(n=>n.className==='tm-layout-resize');handle.onpointerdown({button:0,preventDefault(){},stopPropagation(){},clientX:0,clientY:0,pointerId:1});handle.onpointermove({clientX:9999,clientY:9999});handle.onpointerup();assert.equal(image.width,300);assert.equal(image.height,540);
 box.children.find(n=>n.className==='tm-image-delete').onclick();assert.equal(section.images.length,0);assert.equal(redraw,1);assert.equal(changes,3);
 assert(!area.children[0].children.some(n=>n.tag==='button'));
 const emptyStage=new Node('div'),emptyArea=new Node('div'),emptySection={};api.mount(emptyArea,emptyStage,emptySection,{sections:{}},()=>{},()=>{});assert.equal(emptyStage.children.length,1);assert(emptyStage.children[0].className.includes('tm-template-image-empty'));assert(emptyStage.children[0].children.some(n=>n.textContent==='Klik untuk isi gambar'));
 const rich={text:'Dummy analysis',html:'<p>Dummy analysis</p>',images:[png,png]},snapshot=JSON.stringify(rich),mapped=api.analysisPlacement(rich,{images:[{data:'',x:40,y:150,width:180,height:160}]});assert.equal(mapped.sources.length,2);assert.equal(mapped.images[0].x,40);assert.equal(mapped.images[0].height,80);assert.equal(mapped.images[1].y,230);assert.equal(mapped.rich.images.length,0);assert.equal(mapped.rich.text,'Dummy analysis');assert.equal(JSON.stringify(rich),snapshot);assert.equal(api.analysisPlacement(rich,{images:[]}).rich,rich);
 console.log('PASS synthetic image upload/conversion, image type/size rejection, drag/resize bounds, delete, pending-upload lifecycle and section persistence. No network.');
})().catch(e=>{console.error(e);process.exitCode=1;});
