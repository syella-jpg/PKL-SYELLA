/* Template geometry uses the same 960 × 540 canvas as presentation preview. */
(function(g){
 const parts={cover:'Cover',analysis:'Template Analisis','manufacturing-support':'Manufacturing & Support','marketing-sales':'Marketing & Sales',closing:'Closing'};
 function defaults(key){const cover=key==='cover',divider=!['cover','analysis'].includes(key);return {page:0,boxes:(cover?[[40,164,500,60,42],[40,230,500,60,36],[40,324,500,60,24]]:divider?[[80,210,800,80,36],[80,310,800,70,24],[80,400,800,70,20]]:[[190,18,710,70,32],[34,96,820,54,24],[34,158,820,310,24]]).map(([x,y,width,height,size],i)=>({x,y,width,height,size,color:cover?'#ffffff':'#111111',align:'left',text:divider?(i===0?(key==='closing'?'Terima kasih':parts[key]):''):''}))};}
 function mount(container,design,pages,changed){
  design.sections=design.sections||{};let key='cover',selected=0;
  const tabs=document.createElement('div');tabs.className='tm-layout-tabs';const area=document.createElement('div');container.append(tabs,area);
  for(const [id,label]of Object.entries(parts)){const b=document.createElement('button');b.type='button';b.textContent=label;b.onclick=()=>{key=id;selected=0;draw();};tabs.append(b);}
  function draw(){
   area.replaceChildren();const partKey=key,stored=design.sections[partKey];const section=stored||defaults(key);
   if(!stored){section.page=key==='cover'?design.cover:design.analysis;section.boxes.forEach(b=>b.color=key==='cover'?design.coverColor:design.analysisColor);}
   function commit(){design.sections[partKey]=section;changed();}
   [...tabs.children].forEach((b,i)=>b.setAttribute('aria-pressed',Object.keys(parts)[i]===key?'true':'false'));
   const title=document.createElement('h3');title.className='tm-layout-part-title';title.textContent=parts[key];area.append(title);
   const help=document.createElement('p');help.className='tm-layout-help';help.textContent='Klik kotak untuk memilih · Geser untuk memindahkan · Tarik sudut untuk mengubah ukuran';area.append(help);
   const page=document.createElement('select');page.className='tm-layout-background';page.setAttribute('aria-label','Background '+parts[key]);pages.forEach((_,i)=>{const o=document.createElement('option');o.value=i;o.textContent='Slide '+(i+1);o.selected=section.page===i;page.append(o);});page.onchange=()=>{section.page=Number(page.value);commit();draw();};area.append(page);
   if(section.boxes[selected]?.enabled===false)selected=Math.max(0,section.boxes.findIndex(box=>box.enabled!==false));
   const fontTools=document.createElement('div');fontTools.className='tm-font-tools';fontTools.setAttribute('role','group');fontTools.setAttribute('aria-label','Ukuran huruf kotak terpilih');
   const fontLabel=document.createElement('span');fontLabel.setAttribute('aria-live','polite');fontLabel.textContent=['Judul','Subjudul','Isi'][selected]+' · '+section.boxes[selected].size+' px';
   for(const [label,delta,description]of [['A−',-1,'Perkecil huruf'],['A+',1,'Perbesar huruf']]){const button=document.createElement('button');button.type='button';button.textContent=label;button.setAttribute('aria-label',description);button.disabled=section.boxes[selected].enabled===false||(delta<0?section.boxes[selected].size<=10:section.boxes[selected].size>=42);button.onclick=()=>{const box=section.boxes[selected];box.size=Math.max(10,Math.min(42,box.size+delta));commit();draw();};fontTools.append(button);}
   fontTools.append(fontLabel);const tools=document.createElement('div');tools.className='tm-layout-toolbar';tools.append(page,fontTools);area.append(tools);
   const stage=document.createElement('div');stage.className='tm-layout-stage';stage.style.backgroundImage='url("'+pages[section.page]+'")';area.append(stage);
   section.boxes.forEach((box,i)=>{
    if(box.enabled===false)return;
    const node=document.createElement('button');node.type='button';node.className='tm-layout-box';node.style.cssText=`left:${box.x/9.6}%;top:${box.y/5.4}%;width:${box.width/9.6}%;height:${box.height/5.4}%;color:${box.color};text-align:${box.align};font-size:${box.size/9.6}cqw`;const caption=document.createElement('span');caption.className='tm-layout-caption';caption.textContent=box.text||['Judul contoh','Subjudul contoh','Isi analisis contoh'][i];node.append(caption);node.setAttribute('aria-label','Geser '+['judul','subjudul','isi'][i]);node.setAttribute('aria-pressed',selected===i?'true':'false');
    node.onclick=()=>{selected=i;draw();};
    node.onkeydown=e=>{const delta={ArrowLeft:[-1,0],ArrowRight:[1,0],ArrowUp:[0,-1],ArrowDown:[0,1]}[e.key];if(!delta)return;e.preventDefault();const step=e.shiftKey?10:1;box.x=Math.max(0,Math.min(960-box.width,box.x+delta[0]*step));box.y=Math.max(0,Math.min(540-box.height,box.y+delta[1]*step));node.style.left=box.x/9.6+'%';node.style.top=box.y/5.4+'%';selected=i;commit();};
    node.onpointerdown=e=>{if(e.button!==0)return;e.preventDefault();const rect=stage.getBoundingClientRect(),sx=e.clientX,sy=e.clientY,x=box.x,y=box.y;node.setPointerCapture(e.pointerId);
     node.onpointermove=event=>{box.x=Math.round(Math.max(0,Math.min(960-box.width,x+(event.clientX-sx)*960/rect.width)));box.y=Math.round(Math.max(0,Math.min(540-box.height,y+(event.clientY-sy)*540/rect.height)));node.style.left=box.x/9.6+'%';node.style.top=box.y/5.4+'%';};
     const stop=()=>{node.onpointermove=null;node.onpointerup=null;node.onpointercancel=null;selected=i;if(box.x!==x||box.y!==y)commit();draw();};node.onpointerup=stop;node.onpointercancel=stop;
    };
    const handle=document.createElement('span');handle.className='tm-layout-resize';handle.setAttribute('role','button');handle.setAttribute('tabindex','0');handle.setAttribute('aria-label','Ubah ukuran kotak '+['judul','subjudul','isi'][i]+'; gunakan tombol panah');
    handle.onclick=e=>{e.stopPropagation();};
    const resize=(width,height)=>{box.width=Math.round(Math.max(20,Math.min(960-box.x,width)));box.height=Math.round(Math.max(20,Math.min(540-box.y,height)));node.style.width=box.width/9.6+'%';node.style.height=box.height/5.4+'%';};
    handle.onpointerdown=e=>{if(e.button!==0)return;e.preventDefault();e.stopPropagation();const rect=stage.getBoundingClientRect(),sx=e.clientX,sy=e.clientY,width=box.width,height=box.height;handle.setPointerCapture(e.pointerId);
     handle.onpointermove=event=>resize(width+(event.clientX-sx)*960/rect.width,height+(event.clientY-sy)*540/rect.height);
     const stop=()=>{handle.onpointermove=null;handle.onpointerup=null;handle.onpointercancel=null;selected=i;commit();draw();};handle.onpointerup=stop;handle.onpointercancel=stop;
    };
    handle.onkeydown=e=>{const step=e.shiftKey?10:1,deltas={ArrowRight:[step,0],ArrowLeft:[-step,0],ArrowDown:[0,step],ArrowUp:[0,-step]};if(!deltas[e.key])return;e.preventDefault();e.stopPropagation();const [dx,dy]=deltas[e.key];resize(box.width+dx,box.height+dy);commit();};
    node.append(handle);stage.append(node);
   });
   g.TmBodTemplateImages?.mount(area,stage,section,design,commit,draw);

  }draw();
 }
 const style=document.createElement('style');style.textContent='.tm-font-tools{display:flex;align-items:center;gap:8px;margin:12px 0}.tm-font-tools span{font-size:12px;color:#655579}.tm-layout-tabs,.tm-layout-fields{display:flex;flex-wrap:wrap;gap:8px;margin:12px 0}.tm-layout-tabs [aria-pressed="true"]{background:#5940a9;color:white}.tm-layout-stage{position:relative;aspect-ratio:16/9;background-size:100% 100%;container-type:inline-size;margin:12px 0;border:1px solid #ccc;overflow:hidden}.tm-layout-stage .tm-layout-box{position:absolute;background:#ffffff18;border:1px dashed #777;padding:0;white-space:pre-wrap;overflow:hidden;touch-action:none;cursor:move;border-radius:0;line-height:1.2}.tm-layout-stage [aria-pressed="true"]{outline:2px solid #6554d9}.tm-layout-resize{position:absolute;right:0;bottom:0;width:18px;height:18px;background:#6554d9;border:2px solid white;box-sizing:border-box;cursor:nwse-resize;touch-action:none}.tm-layout-resize:focus{outline:2px solid #111;outline-offset:-4px}.tm-layout-fields label{display:grid;gap:4px}.tm-layout-fields input[type=number]{width:80px}.tm-annual-dialog textarea{display:block;width:100%;box-sizing:border-box;min-height:70px;margin:8px 0}.tm-ppt-drop{border:2px dashed #b4a7d5;border-radius:12px;padding:24px;text-align:center;margin:12px 0}.tm-ppt-drop.dragging{background:#e9e3ff}';document.head.append(style);
 function applySlide(slide,design,fit,tokens={}){
  const key=parts[slide.type]?slide.type:'analysis',section=design?.sections?.[key];if(!section)return slide;
  const fields=slide.fields||['','',''];slide.layout=section.boxes.map((box,i)=>{
   if(box.enabled===false)return {...box,lines:[],size:box.size,overflow:false};
   const value=(box.text||fields[i]||'').replace(/\{(kuartal|tahun|tanggal)\}/g,(_,key)=>tokens[key]||'');
   const fitted=fit(value,box.size,box.width,box.height,10);return {...box,...fitted};
  });
  if(section.boxes[2].text||section.boxes[2].enabled===false){slide.bodyImage='';slide.bodyOverflow=false;}
  slide.fields=slide.layout.map(b=>b.lines.join('\n'));slide.fontSizes=slide.layout.map(b=>b.size);return slide;
 }
 g.TmBodLayoutEditor={mount,defaults,parts,applySlide};
})(window);
