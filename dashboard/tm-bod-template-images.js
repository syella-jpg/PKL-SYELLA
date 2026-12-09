(function(g){
 async function readImage(file){
  if(!file||!['image/png','image/jpeg','image/webp'].includes(file.type)||file.size>5*1024*1024)throw new Error('Pilih PNG, JPG, atau WebP maksimal 5 MB.');
  const data=await new Promise((resolve,reject)=>{const r=new FileReader();r.onload=()=>resolve(r.result);r.onerror=()=>reject(new Error('Gambar gagal dibaca.'));r.readAsDataURL(file);});
  const image=new Image();image.src=data;await image.decode();
  if(!image.naturalWidth||!image.naturalHeight)throw new Error('Ukuran gambar tidak valid.');
  const scale=Math.min(1,960/image.naturalWidth,540/image.naturalHeight),canvas=document.createElement('canvas');canvas.width=Math.max(1,Math.round(image.naturalWidth*scale));canvas.height=Math.max(1,Math.round(image.naturalHeight*scale));canvas.getContext('2d').drawImage(image,0,0,canvas.width,canvas.height);
  const png=canvas.toDataURL('image/png');if(png.length>1400000)throw new Error('Gambar terlalu besar setelah diproses. Gunakan gambar yang lebih kecil.');
  return {data:png,x:80,y:180,width:Math.max(20,Math.round(canvas.width*Math.min(1,300/canvas.width,220/canvas.height))),height:Math.max(20,Math.round(canvas.height*Math.min(1,300/canvas.width,220/canvas.height)))};
 }
 function mount(area,stage,section,design,save,redraw){
  const images=section.images??[{data:'',x:40,y:150,width:180,height:160}];
  const commit=()=>{section.images=images;save();};let selectedIndex=0;
  const toolbar=document.createElement('div'),input=document.createElement('input'),status=document.createElement('p');input.type='file';input.accept='image/png,image/jpeg,image/webp';input.hidden=true;toolbar.append(input,status);area.append(toolbar);
  input.onchange=async()=>{const file=input.files[0],target=images[selectedIndex];if(!file||!target)return;input.disabled=true;g.TmBodTemplateImages.pending++;status.textContent='Memproses gambar…';
   try{const image=await readImage(file);const total=Object.values(design.sections||{}).reduce((n,p)=>n+(p.images||[]).reduce((s,i)=>s+i.data.length,0),0);if(total-target.data.length+image.data.length>4*1024*1024)throw new Error('Total gambar template maksimal 4 MB.');if(!images.includes(target))return;target.data=image.data;commit();redraw();}
   catch(e){status.textContent=e.message;}finally{g.TmBodTemplateImages.pending--;input.disabled=false;input.value='';}
  };
  images.forEach((image,index)=>{
   const box=document.createElement('div');box.className='tm-template-image'+(image.data?'':' tm-template-image-empty');
   if(image.data){const picture=document.createElement('img');picture.src=image.data;picture.alt='Gambar template '+(index+1);picture.draggable=false;box.append(picture);}
   const label=document.createElement('span');label.textContent=image.data?'Gambar '+(index+1):'▧ Gambar';label.className='tm-image-label';box.append(label);
   const fill=document.createElement('button');fill.type='button';fill.className='tm-image-fill';fill.textContent=image.data?'Ganti gambar':'Klik untuk isi gambar';fill.onpointerdown=e=>e.stopPropagation();fill.onclick=()=>{selectedIndex=index;input.click();};box.append(fill);
   const paint=()=>{box.style.cssText=`left:${image.x/9.6}%;top:${image.y/5.4}%;width:${image.width/9.6}%;height:${image.height/5.4}%`;};paint();
   function gesture(node,resize){node.onpointerdown=e=>{if(e.button!==0)return;e.preventDefault();e.stopPropagation();node.setPointerCapture(e.pointerId);const rect=stage.getBoundingClientRect(),sx=e.clientX,sy=e.clientY,start={...image};node.onpointermove=ev=>{const dx=(ev.clientX-sx)*960/rect.width,dy=(ev.clientY-sy)*540/rect.height;if(resize){image.width=Math.round(Math.max(20,Math.min(960-image.x,start.width+dx)));image.height=Math.round(Math.max(20,Math.min(540-image.y,start.height+dy)));}else{image.x=Math.round(Math.max(0,Math.min(960-image.width,start.x+dx)));image.y=Math.round(Math.max(0,Math.min(540-image.height,start.y+dy)));}paint();};const stop=()=>{node.onpointermove=null;node.onpointerup=null;node.onpointercancel=null;commit();};node.onpointerup=stop;node.onpointercancel=stop;};}
   gesture(box,false);box.tabIndex=0;box.setAttribute('aria-label','Geser gambar '+(index+1));box.onkeydown=e=>{const delta={ArrowLeft:[-1,0],ArrowRight:[1,0],ArrowUp:[0,-1],ArrowDown:[0,1]}[e.key];if(!delta)return;e.preventDefault();image.x=Math.max(0,Math.min(960-image.width,image.x+delta[0]*(e.shiftKey?10:1)));image.y=Math.max(0,Math.min(540-image.height,image.y+delta[1]*(e.shiftKey?10:1)));paint();commit();};
   const handle=document.createElement('span');handle.className='tm-layout-resize';handle.setAttribute('aria-label','Ubah ukuran gambar');handle.tabIndex=0;handle.setAttribute('role','button');gesture(handle,true);handle.onkeydown=e=>{const delta={ArrowLeft:[-1,0],ArrowRight:[1,0],ArrowUp:[0,-1],ArrowDown:[0,1]}[e.key];if(!delta)return;e.preventDefault();e.stopPropagation();image.width=Math.max(20,Math.min(960-image.x,image.width+delta[0]*(e.shiftKey?10:1)));image.height=Math.max(20,Math.min(540-image.y,image.height+delta[1]*(e.shiftKey?10:1)));paint();commit();};
   const remove=document.createElement('button');remove.type='button';remove.textContent='×';remove.className='tm-image-delete';remove.setAttribute('aria-label','Hapus gambar '+(index+1));remove.onpointerdown=e=>e.stopPropagation();remove.onclick=()=>{images.splice(index,1);commit();redraw();};box.append(handle,remove);stage.append(box);
  });
 }
 const style=document.createElement('style');style.textContent='.tm-template-image{position:absolute;cursor:move;touch-action:none;outline:1px dashed #6554d9;box-sizing:border-box}.tm-template-image img{width:100%;height:100%;object-fit:fill;pointer-events:none;display:block}.tm-template-image-empty{background:#ffffff70;border:1px dashed #6554d9;display:flex;align-items:center;justify-content:center}.tm-annual-dialog .tm-image-fill{position:absolute;left:4px;bottom:4px;padding:3px 5px;font-size:10px;background:#fff9;border-radius:3px}.tm-image-label{position:absolute;left:0;top:0;font:10px Arial;background:#6554d9;color:white;padding:2px}.tm-annual-dialog .tm-image-delete{position:absolute;right:0;top:0;border-radius:0;background:#fff;padding:0;width:22px;height:22px;line-height:18px;color:#a11;font-size:18px}';document.head.append(style);
 function analysisPlacement(rich,section){
  const slots=(section?.images||[]).filter(image=>!image.data),sources=(Array.isArray(rich?.images)?rich.images:[rich?.image]).filter(src=>typeof src==='string'&&/^data:image\/(png|jpeg);base64,/.test(src));
  if(!slots.length||!sources.length)return {rich,sources:[],images:[]};
  const images=sources.map((data,i)=>{const slot=slots[Math.min(i,slots.length-1)],overflow=i>=slots.length-1,count=overflow?sources.length-slots.length+1:1,position=overflow?i-slots.length+1:0;return {data,x:slot.x,y:slot.y+slot.height*position/count,width:slot.width,height:slot.height/count};});
  return {rich:{...rich,images:[],image:''},sources,images};
 }
 g.TmBodTemplateImages={mount,readImage,analysisPlacement,pending:0};
})(window);
