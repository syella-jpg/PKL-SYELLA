(function(global){
 const endpoint=location.protocol==='file:'?'http://127.0.0.1:8000/api/report.php?endpoint=tm_bod_templates_api':new URL('../api/report.php?endpoint=tm_bod_templates_api',document.currentScript.src).href;
 const $=id=>document.getElementById(id);
 const user=()=>{try{return JSON.parse(sessionStorage.getItem('konimex_login_user')||'null');}catch(_){return null;}};
 const readOnly=!['admin 1','admin 2','test 1'].includes(user()?.username);
 global.TmBodReadOnly=readOnly;
 const query=new URLSearchParams(location.search);
 const today=new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Jakarta',year:'numeric',month:'2-digit',day:'2-digit'}).format(new Date());
 let priorPeriod='';try{priorPeriod=localStorage.getItem('tm-bod-incoming-period')||'';}catch(_){}
 const year=/^20\d{2}$/.test(query.get('year')||'')?query.get('year'):/^20\d{2}-/.test(priorPeriod)?priorPeriod.slice(0,4):today.slice(0,4);
 $('cover-year').value=year;
 if(/^Q[1-4]$/.test(query.get('quarter')||''))$('quarter').value=query.get('quarter');
 else if(/^20\d{2}-(0[1-9]|1[0-2])$/.test(priorPeriod))$('quarter').value='Q'+Math.ceil(Number(priorPeriod.slice(5,7))/3);
 async function request(action,params={},post=false){
  const options={cache:'no-store',headers:{Authorization:'Bearer '+(user()?.transferToken||user()?.uploadToken||'')}};
  let url=endpoint;
  if(post){options.method='POST';options.headers['Content-Type']='application/json';options.body=JSON.stringify({action,...params});}
  else url+='&'+new URLSearchParams({action,...params});
  const response=await fetch(url,options);const result=await response.json();if(!response.ok||!result.success)throw new Error(result.message||'Template gagal dimuat.');return result;
 }
 const initial=Array.from(document.querySelectorAll('main section.analysis'));
 let baselineIndex=0;
 const original=new Map(initial.map(section=>{if(!section.dataset.templateId)section.dataset.templateId='base-'+baselineIndex++;return [section.dataset.templateId,section];}));
 const baselineIds=initial.map(section=>section.dataset.templateId).filter(id=>/^base-\d+$/.test(id));
 const status=document.createElement('p');status.style.cssText='margin:12px 28px;font-size:12px;color:#6b7280';
 $('report-workspace').before(status);
 function navigateYear(next){const url=new URL(location.href);url.searchParams.set('year',next);url.searchParams.set('quarter',$('quarter').value);location.href=url.href;}
 function apply(config){
  if(!config){initial.forEach(section=>section.remove());status.textContent='Template '+year+' belum aktif. Admin 1 dapat menyiapkan draf dari tahun sebelumnya.';return;}
  const container=document.querySelector('.report-workspace > .body');
  const anchor=document.createElement('div');container.append(anchor);
  initial.forEach(section=>section.remove());
  for(const slide of config.slides){
   if(!slide.enabled)continue;
   let section=original.get(slide.id);
   if(!section){section=document.createElement('section');section.className='analysis';section.dataset.templateId=slide.id;section.innerHTML='<h3></h3><h4></h4><textarea placeholder="Tulis isi di sini..."></textarea><div class="acts"><button class="btn save section-save" type="button">Simpan</button></div><p class="section-save-status" role="status" aria-live="polite"></p>';}
   section.querySelector('h3').textContent=slide.title;
   let subtitle=section.querySelector('h4');if(!subtitle){subtitle=document.createElement('h4');section.querySelector('h3').after(subtitle);}subtitle.textContent=slide.subtitle;subtitle.hidden=!slide.subtitle;
   anchor.before(section);
  }
  anchor.remove();status.textContent='Template aktif '+year+' · '+config.slides.filter(s=>s.enabled).length+' bagian.';
 }
 function editor(){
  const launch=document.createElement('button');launch.type='button';launch.textContent='Ubah Template PPT';launch.id='change-ppt-template';launch.setAttribute('aria-haspopup','dialog');launch.className='btn cancel';launch.style.marginRight='10px';$('toggle-ppt-preview').before(launch);
  launch.onclick=async()=>{
   if(Array.from(document.querySelectorAll('.section-save-status')).some(node=>node.textContent.includes('Ada perubahan'))){status.textContent='Simpan perubahan analisis terlebih dahulu sebelum mengelola template.';return;}
   const dialog=document.createElement('dialog');dialog.className='tm-annual-dialog';
   dialog.setAttribute('aria-label','Ubah Template PPT Tinjauan Manajemen BOD');
   dialog.innerHTML='<header class="tm-annual-head"><div><span class="tm-annual-eyebrow">TM BOD · Template presentasi</span><h2>Ubah Template PPT</h2><p>Atur desain dan tata letak, lalu aktifkan saat sudah siap.</p></div><button type="button" data-close class="tm-annual-close" aria-label="Tutup" title="Tutup">×</button></header><div class="tm-annual-scroll"><details class="tm-annual-settings"><summary>Pengaturan tahun &amp; history template</summary><div class="tm-annual-controls"><label>Tahun tujuan <input data-year type="number" min="2026" max="2100"></label><label>Salin dari tahun <input data-from type="number" min="2026" max="2100"></label><button type="button" data-load>Muat draf / salin</button></div><section class="tm-annual-history"><h3>History template</h3><p>Satu pilihan per file template. Pengaturan terbaru ditampilkan; analisis tersimpan tetap dipertahankan.</p><div class="tm-history-row"><label>Template tersimpan <select data-history aria-label="Versi history template"></select></label><button type="button" data-history-rename class="tm-history-pencil" aria-label="Ubah nama versi terpilih" title="Ubah nama versi terpilih">&#9998;</button><button type="button" data-history-apply>Gunakan versi ini</button></div><div class="tm-history-rename" data-rename-form hidden><label>Nama versi<input data-rename-name type="text" maxlength="100" autocomplete="off" placeholder="Nama template"></label><button type="button" data-rename-save>Simpan nama</button><button type="button" data-rename-cancel>Batal</button></div><p data-history-status role="status"></p></section></details><p data-status role="status" class="tm-annual-status"></p><label class="tm-template-name">Nama template<input data-template-name type="text" maxlength="100" placeholder="Contoh: TM BOD 2026 — Desain Merah" autocomplete="off"><small>Nama ini tampil di history agar versi mudah dikenali.</small></label><div data-editor></div></div><div class="tm-unsaved-notice" data-unsaved hidden role="alert"><span>Ada perubahan yang belum disimpan. Simpan draf sebelum menutup agar pengaturan tidak hilang.</span><div><button type="button" data-keep>Lanjut mengedit</button><button type="button" data-discard>Tutup tanpa menyimpan</button></div></div><footer class="tm-annual-actions"><span data-draft-state aria-live="polite">Memuat template…</span><div><button type="button" data-save>Simpan Draf</button><button type="button" data-activate>Simpan &amp; aktifkan</button><button type="button" data-apply hidden>Muat template aktif</button></div></footer>';
   const get=s=>dialog.querySelector(s),target=get('[data-year]'),from=get('[data-from]'),message=get('[data-status]'),area=get('[data-editor]');target.value=year;from.value=Math.max(2026,Number(year)-1);
   let config=null,version=0,loadedYear=null,dirty=false,busy=false,designPages=[],savedConfig='',historyEntries=[];
   const controls=()=>Array.from(dialog.querySelectorAll('button,input,select,textarea'));
   function lock(value){busy=value;controls().forEach(node=>node.disabled=node.hasAttribute('data-close')?false:value||node.dataset?.boundary==='true');if(!value&&get('[data-history-rename]'))get('[data-history-rename]').disabled=!get('[data-history]').value||Number(get('[data-history]').value)===0;}
   get('[data-template-name]').oninput=()=>{if(!config)return;config.name=get('[data-template-name]').value;changed();};
   function changed(){dirty=JSON.stringify(config)!==savedConfig;syncDraftState();message.textContent=dirty?'Ada perubahan draf yang belum disimpan.':'Draf sudah tersimpan.';}
   function draw(){
    area.replaceChildren();
    const designBox=document.createElement('section');designBox.className='tm-annual-design';
    const designTitle=document.createElement('h3');designTitle.textContent='Desain PowerPoint tahun '+loadedYear;
    const hint=document.createElement('p');hint.textContent='PPT/PPTX · Maks. 30 MB dan 12 slide. Gunakan background tanpa teks isi.';
    const upload=document.createElement('input');upload.type='file';upload.accept='.ppt,.pptx';upload.setAttribute('aria-label','Upload Template PowerPoint');
    async function uploadFile(file){if(!file||busy)return;
     if(!/\.pptx?$/i.test(file.name)||file.size>30*1024*1024){message.textContent='Pilih file PPT/PPTX maksimal 30 MB.';upload.value='';return;}
     if(target.value!==loadedYear){message.textContent='Muat draf tahun tujuan terlebih dahulu.';return;}
     lock(true);message.textContent='Memproses desain PowerPoint. Desain aktif belum berubah…';
     try{
      const payload=new FormData();payload.append('year',loadedYear);payload.append('file',file);
      const response=await fetch(endpoint.replace('tm_bod_templates_api','tm_bod_design_api'),{method:'POST',headers:{Authorization:'Bearer '+(user()?.transferToken||user()?.uploadToken||'')},body:payload});
      const result=await response.json();if(!response.ok||!result.success)throw new Error(result.message||'Upload desain gagal.');
      designPages=result.pages;config.design={uploadId:result.id,sourceYear:Number(loadedYear),cover:0,analysis:Math.min(1,designPages.length-1),coverColor:'#ffffff',analysisColor:'#111111',sections:{}};for(const key of Object.keys(global.TmBodLayoutEditor.parts)){const part=global.TmBodLayoutEditor.defaults(key);part.page=key==='cover'?0:Math.min(1,designPages.length-1);config.design.sections[key]=part;}changed();draw();message.textContent='Desain siap ditinjau. Pilih slide, simpan draf, lalu aktifkan template.';
     }catch(error){message.textContent=error.message;}finally{lock(false);}
    };
    upload.onchange=()=>uploadFile(upload.files[0]);
    designBox.append(designTitle);
    const uploadPanel=document.createElement('details');uploadPanel.className='tm-annual-upload';uploadPanel.open=!config.design;const uploadSummary=document.createElement('summary');uploadSummary.textContent=config.design?'Ganti file PowerPoint':'Unggah file PowerPoint';uploadPanel.append(uploadSummary,hint);designBox.append(uploadPanel);
    const drop=document.createElement('div');drop.className='tm-ppt-drop';drop.textContent='Drag & drop PPT/PPTX di sini, atau pilih file di bawah';
    drop.ondragover=e=>{e.preventDefault();drop.classList.add('dragging');};drop.ondragleave=()=>drop.classList.remove('dragging');drop.ondrop=e=>{e.preventDefault();drop.classList.remove('dragging');if(e.dataTransfer.files.length!==1){message.textContent='Pilih satu file PPT/PPTX.';return;}uploadFile(e.dataTransfer.files[0]);};uploadPanel.append(drop);
    const uploadButton=document.createElement('button');uploadButton.type='button';uploadButton.textContent='Pilih file PPT/PPTX baru';uploadButton.onclick=()=>upload.click();upload.hidden=true;
    uploadPanel.append(uploadButton,upload);
    if(config.design && designPages.length){
     global.TmBodLayoutEditor.mount(designBox,config.design,designPages,changed);

    }
    area.append(designBox);
    const structure=document.createElement('details');structure.className='tm-annual-structure';const heading=document.createElement('summary');heading.textContent='Susunan bagian presentasi';structure.append(heading);area.append(structure);
    config.slides.forEach((slide,index)=>{
     const row=document.createElement('div');row.className='tm-annual-slide';
     const enabled=document.createElement('input');enabled.type='checkbox';enabled.checked=slide.enabled;enabled.setAttribute('aria-label','Aktifkan slide '+(index+1));enabled.onchange=()=>{slide.enabled=enabled.checked;changed();};
     const fields=document.createElement('div');
     for(const [key,label]of [['title','Judul'],['subtitle','Subjudul']]){const input=document.createElement('input');input.value=slide[key];input.placeholder=label;input.maxLength=300;input.setAttribute('aria-label',label+' slide '+(index+1));input.oninput=()=>{slide[key]=input.value;changed();};fields.append(input);}
     const move=(text,offset)=>{const b=document.createElement('button');b.type='button';b.textContent=text;b.setAttribute('aria-label',offset<0?'Pindah ke atas':'Pindah ke bawah');b.disabled=index+offset<0||index+offset>=config.slides.length;b.dataset.boundary=String(b.disabled);b.onclick=()=>{const next=index+offset;if(next<0||next>=config.slides.length)return;[config.slides[index],config.slides[next]]=[config.slides[next],config.slides[index]];changed();draw();};return b;};
     row.append(enabled,fields,move('↑',-1),move('↓',1));structure.append(row);
    });
    const add=document.createElement('button');add.type='button';add.textContent='+ Tambah bagian template';add.onclick=()=>{config.slides.push({id:'section-'+crypto.randomUUID(),title:'Bagian baru',subtitle:'',enabled:true});changed();draw();};structure.append(add);
   }
   async function history(keepSelection=null){
    const select=get('[data-history]'),note=get('[data-history-status]');select.replaceChildren();
    try{
     const result=await request('history',{year:loadedYear});historyEntries=result.data;
     for(const entry of result.data){const option=document.createElement('option');option.value=String(entry.version);option.textContent=Number(entry.version)===0?'Template bawaan 2026':(entry.template_name?.trim()||(entry.design_id?(entry.source_name||'Template tanpa nama'):'Template bawaan '+loadedYear))+(entry.activated_at?' · '+entry.activated_at+' WIB':'');select.append(option);}
     if(keepSelection!==null&&result.data.some(entry=>String(entry.version)===String(keepSelection)))select.value=String(keepSelection);
     syncRenameControl();
     note.textContent=result.data.length?'Aktivasi berulang pada file yang sama digabung menjadi satu pilihan.':'Belum ada versi template yang diaktifkan untuk tahun ini.';
    }catch(error){note.textContent=error.message;}
   }
   function syncRenameControl(){const selected=get('[data-history]').value;get('[data-history-rename]').disabled=busy||!selected||Number(selected)===0;get('[data-rename-form]').hidden=true;}
   get('[data-history]').onchange=syncRenameControl;
   get('[data-history-rename]').onclick=()=>{
    if(busy)return;if(target.value!==loadedYear){message.textContent='Muat draf tahun tujuan terlebih dahulu.';return;}
    const entry=historyEntries.find(item=>String(item.version)===get('[data-history]').value);if(!entry||Number(entry.version)===0)return;
    get('[data-rename-name]').value=entry.template_name||'';get('[data-rename-form]').hidden=false;get('[data-rename-name]').focus();get('[data-rename-name]').select();
   };
   get('[data-rename-cancel]').onclick=()=>{get('[data-rename-form]').hidden=true;get('[data-history-rename]').focus();};
   get('[data-rename-save]').onclick=async()=>{
    if(busy||target.value!==loadedYear)return;
    const entry=historyEntries.find(item=>String(item.version)===get('[data-history]').value),name=get('[data-rename-name]').value.trim();
    if(!entry||Number(entry.version)===0)return;if(!name||Array.from(name).length>100){get('[data-history-status]').textContent='Isi nama template 1–100 karakter.';get('[data-rename-name]').focus();return;}
    const selected=entry.version;lock(true);
    try{const result=await request('rename',{year:loadedYear,version,historyVersion:selected,name,originalName:entry.template_name||''},true);version=result.version;await history(selected);get('[data-history-status]').textContent='Nama versi berhasil diubah. Desain dan isi tetap sama.';}
    catch(error){get('[data-history-status]').textContent=error.message;}finally{lock(false);get('[data-history-rename]').disabled=Number(get('[data-history]').value)===0;}
   };
   get('[data-rename-name]').onkeydown=event=>{if(event.key==='Enter'){event.preventDefault();get('[data-rename-save]').click();}if(event.key==='Escape'){event.preventDefault();event.stopPropagation();get('[data-rename-cancel]').click();}};
   async function load(){
    if(busy)return;if(dirty){message.textContent='Simpan perubahan draf sebelum memuat tahun lain.';return;}lock(true);
    try{const result=await request('draft',{year:target.value,from:from.value});config=result.data;version=result.version;loadedYear=target.value;get('[data-template-name]').value=config.name||'';savedConfig=JSON.stringify(config);dirty=false;designPages=[];
     if(config.design){const response=await fetch(endpoint.replace('tm_bod_templates_api','tm_bod_design_api')+'&'+new URLSearchParams({year:config.design.sourceYear||loadedYear,id:config.design.uploadId}),{headers:{Authorization:'Bearer '+(user()?.transferToken||user()?.uploadToken||'')}});const design=await response.json();if(!response.ok||!design.success)throw new Error(design.message||'Desain draf gagal dimuat.');designPages=design.pages;}
     draw();await history();message.textContent='Draf '+loadedYear+' dimuat. Belum mengubah template aktif.';get('[data-apply]').hidden=true;syncDraftState();}
    catch(error){config=null;area.replaceChildren();message.textContent=error.message;}finally{lock(false);}
   }
   function requestClose(){
    if(busy||global.TmBodTemplateImages?.pending){message.textContent='Tunggu sampai proses selesai sebelum menutup.';return;}
    if(dirty){get('[data-unsaved]').hidden=false;get('[data-keep]').focus();return;}
    dialog.close();
   }
   get('[data-close]').onclick=requestClose;
   get('[data-keep]').onclick=()=>{get('[data-unsaved]').hidden=true;get('[data-save]').focus();};
   get('[data-discard]').onclick=()=>{if(!busy&&!global.TmBodTemplateImages?.pending)dialog.close();};
   dialog.addEventListener('cancel',event=>{event.preventDefault();requestClose();});
   dialog.addEventListener('close',()=>{dialog.remove();launch.focus();},{once:true});
   get('[data-load]').onclick=load;
   function syncDraftState(){const node=get('[data-draft-state]');if(node){node.textContent=dirty?'● Perubahan belum disimpan':'✓ Draf '+loadedYear+' tersimpan';node.dataset.state=dirty?'dirty':'saved';}const notice=get('[data-unsaved]');if(notice&&!dirty)notice.hidden=true;}
   function flushInput(){const field=document.activeElement;if(field&&dialog.contains(field)&&typeof field.blur==='function')field.blur();}
   async function saveDraft(){
    const snapshot=JSON.stringify(config);
    const result=await request('save',{year:loadedYear,version,config:JSON.parse(snapshot)},true);
    version=result.version;savedConfig=snapshot;dirty=JSON.stringify(config)!==savedConfig;syncDraftState();
   }
   get('[data-save]').onclick=async()=>{
    if(!config||busy)return;if(global.TmBodTemplateImages?.pending){message.textContent='Tunggu sampai gambar selesai diproses.';return;}flushInput();
    if(target.value!==loadedYear){message.textContent='Klik Muat draf / salin untuk tahun yang dipilih dahulu.';return;}
    lock(true);message.textContent='Menyimpan draf…';
    try{await saveDraft();message.textContent=dirty?'Ada perubahan baru yang belum tersimpan.':'Draf '+loadedYear+' tersimpan. Klik Aktifkan Template untuk mulai menggunakannya.';}
    catch(error){message.textContent=error.message;}finally{lock(false);}
   };
   get('[data-activate]').onclick=async()=>{
    if(!config||busy)return;if(global.TmBodTemplateImages?.pending){message.textContent='Tunggu sampai gambar selesai diproses.';return;}flushInput();
    if(target.value!==loadedYear){message.textContent='Muat draf untuk tahun tujuan terlebih dahulu.';return;}
    lock(true);message.textContent='Menyimpan dan mengaktifkan template…';
    try{
     if(dirty||!savedConfig||version===0)await saveDraft();
     if(dirty)throw new Error('Ada perubahan baru saat penyimpanan. Klik Aktifkan Template kembali.');
     const result=await request('activate',{year:loadedYear,version},true);version=result.version;
     await history();message.textContent='Template '+loadedYear+' aktif. Klik Muat template aktif untuk melihat hasilnya.';get('[data-apply]').hidden=false;
    }catch(error){message.textContent=error.message;}finally{lock(false);}
   };
   get('[data-history-apply]').onclick=async()=>{
    if(busy)return;if(global.TmBodTemplateImages?.pending){message.textContent='Tunggu sampai gambar selesai diproses.';return;}
    if(!config||target.value!==loadedYear){message.textContent='Muat draf tahun tujuan terlebih dahulu.';return;}
    if(dirty){message.textContent='Simpan perubahan draf terlebih dahulu sebelum Apply history.';return;}
    const selected=get('[data-history]').value;if(selected===''){message.textContent='Pilih versi history terlebih dahulu.';return;}
    lock(true);
    try{await request('apply',{year:loadedYear,version,historyVersion:Number(selected)},true);navigateYear(loadedYear);}
    catch(error){message.textContent=error.message;lock(false);}
   };
   get('[data-apply]').onclick=()=>navigateYear(loadedYear);
   document.body.append(dialog);dialog.showModal();await load();
  };
 }
 const style=document.createElement('link');style.rel='stylesheet';style.href=new URL('tm-bod-template-dialog.css?v=history-pencil-20261209',document.currentScript.src).href;document.head.append(style);
 global.TmBodAnnual={year,baselineIds,navigateYear,backgrounds:null,design:null};
 global.TmBodAnnualReady=(async()=>{
  try{const result=await request('active',{year});global.TmBodReadOnly=result.readOnly??readOnly;global.TmBodAnnual.backgrounds=result.backgrounds||null;global.TmBodAnnual.design=result.data?.design||null;apply(result.data);}catch(error){apply(null);status.textContent=error.message;}
  if(user()?.username==='admin 1'&&!global.TmBodReadOnly)editor();
 })();
})(window);
