const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
class Node{constructor(tag){this.tag=tag;this.children=[];this.style={};this.attrs={};this.classList={add(){},remove(){}};}append(...n){this.children.push(...n);}replaceChildren(){this.children=[];}setAttribute(k,v){this.attrs[k]=v;}getAttribute(k){return this.attrs[k];}querySelector(selector){return this.children.find(n=>'.'+n.className===selector)||null;}getBoundingClientRect(){return {width:960,height:540};}setPointerCapture(){}}
const c={window:{},document:{head:new Node('head'),createElement:tag=>new Node(tag)}};vm.createContext(c);vm.runInContext(fs.readFileSync('dashboard/tm-bod-layout-editor.js','utf8'),c);
const editor=c.window.TmBodLayoutEditor,design={cover:0,analysis:1,coverColor:'#ffffff',analysisColor:'#111111'},container=new Node('div');let changes=0;
editor.mount(container,design,['data:image/png;base64,a','data:image/png;base64,b'],()=>changes++);
const [tabs,area]=container.children;assert.equal(tabs.children.length,5);
tabs.children[2].onclick();let page=area.children.find(n=>n.tag==='select');page.value='1';page.onchange();assert.equal(design.sections['manufacturing-support'].page,1);
let stage=area.children.find(n=>n.className==='tm-layout-stage'),box=stage.children[0];box.onpointerdown({button:0,preventDefault(){},clientX:80,clientY:210,pointerId:1});box.onpointermove({clientX:10000,clientY:-100});box.onpointerup();assert.equal(design.sections['manufacturing-support'].boxes[0].x,160);assert.equal(design.sections['manufacturing-support'].boxes[0].y,0);
design.sections['manufacturing-support'].boxes[0].text='Produksi {tahun}';
const slide={type:'manufacturing-support',fields:['old','',''],layout:[]};const fit=(v,size)=>({lines:[v],size,overflow:false});editor.applySlide(slide,design,fit,{tahun:'2027'});assert.equal(slide.fields[0],'Produksi 2027');assert.equal(slide.layout[0].x,160);
const untouched={type:'cover',fields:['original'],layout:[]},before=JSON.stringify(untouched);editor.applySlide(untouched,design,fit);assert.equal(JSON.stringify(untouched),before);assert(changes>=2);
console.log('PASS five layout parts, page selection, pointer drag bounded to slide, text editing, dynamic year tokens, geometry projection, legacy slide preserved. Synthetic DOM only.');
stage=area.children.find(n=>n.className==='tm-layout-stage');box=stage.children[0];let handle=box.children.find(n=>n.className==='tm-layout-resize');
const event={button:0,preventDefault(){},stopPropagation(){},clientX:960,clientY:80,pointerId:2};handle.onpointerdown(event);handle.onpointermove({clientX:660,clientY:140});handle.onpointerup();
let saved=design.sections['manufacturing-support'].boxes[0];assert.equal(saved.width,500);assert.equal(saved.height,140);assert.equal(saved.x,160);assert.equal(saved.y,0);
stage=area.children.find(n=>n.className==='tm-layout-stage');handle=stage.children[0].children.find(n=>n.className==='tm-layout-resize');handle.onpointerdown(event);handle.onpointermove({clientX:9999,clientY:9999});handle.onpointerup();saved=design.sections['manufacturing-support'].boxes[0];assert.equal(saved.width,800);assert.equal(saved.height,540);
stage=area.children.find(n=>n.className==='tm-layout-stage');handle=stage.children[0].children.find(n=>n.className==='tm-layout-resize');handle.onpointerdown(event);handle.onpointermove({clientX:-9999,clientY:-9999});handle.onpointerup();saved=design.sections['manufacturing-support'].boxes[0];assert.equal(saved.width,20);assert.equal(saved.height,20);
stage=area.children.find(n=>n.className==='tm-layout-stage');handle=stage.children[0].children.find(n=>n.className==='tm-layout-resize');handle.onkeydown({key:'ArrowRight',shiftKey:true,preventDefault(){},stopPropagation(){}});assert.equal(saved.width,30);
assert(!area.children.some(n=>['textarea','input'].includes(n.tag)));
assert(!area.children.some(n=>/Hapus kotak|Reset tata|Ukuran huruf/.test(n.textContent||'')));
console.log('PASS on-slide drag/resize retained; controls below preview removed.');
// Font controls affect only the selected text box and preserve its geometry.
stage=area.children.find(n=>n.className==='tm-layout-stage');stage.children[1].onclick();
const target=design.sections['manufacturing-support'].boxes[1],originalSize=target.size,originalGeometry=JSON.stringify([target.x,target.y,target.width,target.height]),otherSize=design.sections['manufacturing-support'].boxes[0].size;
function fontButton(label){return area.children.find(n=>n.className==='tm-layout-toolbar').children.find(n=>n.className==='tm-font-tools').children.find(n=>n.textContent===label);}
fontButton('A+').onclick();assert.equal(target.size,originalSize+1);assert.equal(design.sections['manufacturing-support'].boxes[0].size,otherSize);assert.equal(JSON.stringify([target.x,target.y,target.width,target.height]),originalGeometry);
fontButton('A−').onclick();assert.equal(target.size,originalSize);
for(let i=0;i<50;i++)fontButton('A+').onclick();assert.equal(target.size,42);assert.equal(fontButton('A+').disabled,true);
for(let i=0;i<50;i++)fontButton('A−').onclick();assert.equal(target.size,10);assert.equal(fontButton('A−').disabled,true);
const fontSlide={type:'manufacturing-support',fields:['Title','Subtitle','Body'],layout:[]};editor.applySlide(fontSlide,design,fit);assert.equal(fontSlide.fontSizes[1],10);
console.log('PASS A−/A+ selected-box font change, 10–42 bounds, disabled limits, preserved geometry/other text boxes and slide projection.');
