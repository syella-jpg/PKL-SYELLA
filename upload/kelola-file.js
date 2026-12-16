(() => {
 const $=id=>document.getElementById(id);let user;try{user=JSON.parse(sessionStorage.getItem('konimex_login_user')||'null');}catch{}
 if(!user?.uploadToken||(user.access?!user.access.permissions.includes('files:manage'):user.username!=='admin 2')){$('status').textContent='Akses Kelola File belum diberikan untuk akun ini.';$('period').disabled=true;return;}
 const endpoint=location.protocol==='file:'?'http://127.0.0.1:8000/api/report.php?endpoint=upload_files_api':'../api/report.php?endpoint=upload_files_api';
 const now=new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Jakarta',year:'numeric',month:'2-digit'}).formatToParts(new Date());
 $('period').value=now.find(p=>p.type==='year').value+'-'+now.find(p=>p.type==='month').value;
 $('role').textContent='';let sequence=0,busy=false;
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const icon=locked=>`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="${locked?'M8 10V6a4 4 0 0 1 8 0v4':'M8 10V6a4 4 0 0 1 8 0'}"/></svg>`;
 async function request(options){const response=await fetch(endpoint+(options?'':'&'+new URLSearchParams({period:$('period').value})),{cache:'no-store',headers:{Authorization:'Bearer '+user.uploadToken,...(options?{'Content-Type':'application/json'}:{})},...(options?{method:'POST',body:JSON.stringify(options)}:{})});const result=await response.json();if(!response.ok||!result.success)throw new Error(result.message||'Kelola File gagal dimuat.');return result;}
 let current=null,activeGroup='',activeFilter='all';
 const periodLabel=p=>new Intl.DateTimeFormat('id-ID',{month:'long',year:'numeric'}).format(new Date(Number(p.slice(0,4)),Number(p.slice(5))-1,1));
 function draw(result){
  current=result;const matched=FileManagerGroups.groups(result.data,$('search').value);
  const filters=[['all','Semua',matched.length],['complete','Lengkap',matched.filter(g=>g.state==='complete').length],['incomplete','Belum lengkap',matched.filter(g=>g.state!=='complete').length]];
  $('summary').innerHTML=filters.map(([key,label,count])=>`<button type="button" data-filter="${key}" aria-pressed="${activeFilter===key}">${label} <b>${count}</b></button>`).join('');
  $('summary').querySelectorAll('[data-filter]').forEach(button=>button.onclick=()=>{activeFilter=button.dataset.filter;draw(current);});
  const groups=matched.filter(g=>activeFilter==='all'||(activeFilter==='complete'?g.state==='complete':g.state!=='complete'));
  $('rows').innerHTML=groups.map((group,i)=>{
   const scoped=group.items.some(row=>row.detail!=='Umum'),missing=group.items.filter(row=>!row.uploaded).map(row=>row.detail);
   const description=scoped?`${group.uploaded} dari ${group.items.length} GB sudah upload`:group.uploaded?'File sudah diunggah':'Belum ada file yang diunggah';
   const annual=group.items.some(row=>row.annual)?`<div class="filename">Berlaku Januari–Desember ${esc(result.period.slice(0,4))}</div>`:'';
   return `<tr><td><b>${esc(group.name)}</b><div class="filename">${description}</div>${annual}${scoped&&missing.length&&group.uploaded?'<div class="missing filename">Belum: '+esc(missing.join(', '))+'</div>':''}</td><td><span class="badge ${group.state}">${group.state==='complete'?'✓ Lengkap':group.state==='partial'?'◐ Belum lengkap':'○ Belum upload'}</span></td><td><div class="row-actions">${group.uploaded?`<button class="raw-download" type="button" data-download="${i}">Download raw data</button>`:`<a class="upload-link" href="page.html?${esc(new URLSearchParams({section:group.base,period:result.period}).toString())}">Upload file</a>`}<button class="detail-button" data-group="${i}" type="button">Lihat detail</button></div></td></tr>`;
  }).join('')||'<tr><td colspan="3" class="empty-result">Tidak ada file yang sesuai pencarian atau filter.</td></tr>';
  $('rows').querySelectorAll('[data-group]').forEach(button=>button.onclick=()=>{activeGroup=groups[Number(button.dataset.group)].name;showDetails();$('details').showModal();});
  $('rows').querySelectorAll('[data-download]').forEach(button=>button.onclick=()=>{const group=groups[Number(button.dataset.download)];downloadRaw(group.base,group.name,result.period,button);});
  if($('details').open)showDetails();
 }
 function showDetails(){
  const group=FileManagerGroups.groups(current.data).find(g=>g.name===activeGroup);if(!group)return;
  $('detailTitle').textContent=group.name;
  const base=group.items[0].section.replace(/\s*·\s*GB\s*[1-6]\s*$/i,'');
  $('downloadRaw').hidden=false;
  $('downloadRaw').disabled=group.uploaded===0;
  $('downloadRaw').onclick=()=>downloadRaw(base,group.name,current.period);
  $('detailSummary').textContent=periodLabel(current.period)+' · '+group.uploaded+' dari '+group.items.length+' '+(group.items.some(row=>row.detail!=='Umum')?'GB':'file')+' sudah upload';
  const detailItems=[...group.items,...(group.common?.uploaded?[{...group.common,detail:'Upload gabungan admin'}]:[])];
  $('detailRows').innerHTML=detailItems.map(row=>`<tr><td class="detail-status ${row.uploaded?'uploaded':'missing'}">${row.uploaded?'✓ Sudah diunggah':'Belum diunggah'}</td><td><b>${esc(row.detail)}</b>${row.annual?'<div class="filename">Berlaku sepanjang tahun '+esc(current.period.slice(0,4))+'</div>':''}<div class="filename">${esc(row.filename||'')}</div>${row.source_period&&row.source_period!==current.period?'<div class="filename">Sumber laporan: periode '+esc(row.source_period)+'</div>':''}</td><td>${esc(row.uploaded_at||'—')}</td><td>${esc(row.uploaded_by||(row.uploaded?'Tidak tercatat (upload lama)':'—'))}</td><td><button class="lock" data-index="${row.index}" ${!current.canUnlock||!row.uploaded?'disabled':''} aria-label="${row.locked?'Buka kunci':'Kunci kembali'} ${esc(group.name+' '+row.detail)}">${icon(row.locked)} ${row.locked?'Buka kunci':'Kunci kembali'}</button>${!row.locked&&row.unlocked_by?'<div class="filename">Dibuka '+esc(row.unlocked_by)+' · '+esc(row.unlocked_at)+' WIB</div>':''}</td></tr>`).join('');
  $('detailRows').querySelectorAll('[data-index]').forEach(button=>button.onclick=async()=>{
   if(busy)return;const row=current.data[Number(button.dataset.index)],period=current.period;busy=true;button.disabled=true;$('period').disabled=true;
   try{const updated=await request({action:row.locked?'unlock':'lock',section:row.section,period});draw(updated);$('detailStatus').textContent=FileManagerGroups.label(row.section.replace(/\s*·\s*GB\s*[1-6]\s*$/i,''))+' '+(row.section.match(/GB\s*[1-6]$/i)?.[0]||'Umum')+' periode '+period+(row.locked?' dibuka. Upload pengganti dapat dilakukan.':' dikunci kembali.');}
   catch(error){$('detailStatus').textContent=error.message;button.disabled=false;}
   finally{busy=false;$('period').disabled=false;}
  });
 }
 async function downloadRaw(section,label,period,button=$('downloadRaw')){
  if(button.disabled)return;const message=$('details').open?$('detailStatus'):$('status');button.disabled=true;const original=button.textContent;button.textContent='Menyiapkan…';message.textContent='Menyiapkan raw data '+label+'…';
  const finishDownload=window.DownloadProgress?.start(button)||(()=>{});
  try{
   const base=location.protocol==='file:'?'http://127.0.0.1:8000/api/report.php':'../api/report.php';
   const response=await fetch(base+'?'+new URLSearchParams({endpoint:'report_input_template',section,period,mode:'raw_data'}),{cache:'no-store',headers:{Authorization:'Bearer '+user.uploadToken}});
   if(!response.ok||response.headers.get('Content-Type')?.includes('application/json')){const error=await response.json();throw new Error(error.message||'Raw data gagal diunduh.');}
   const blob=window.DownloadProgress?await window.DownloadProgress.blob(response,finishDownload):await response.blob(),url=URL.createObjectURL(blob),link=document.createElement('a');link.href=url;link.download='Raw_Data_'+label.replace(/[^a-z0-9 -]/gi,'_')+'_'+period+(response.headers.get('Content-Type')?.includes('opendocument')?'.ods':'.xlsx');finishDownload.complete?.();document.body.append(link);link.click();link.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);message.textContent='Raw data '+label+' berhasil diunduh.';
  }catch(error){message.textContent=error.message;}finally{button.disabled=false;button.textContent=original;finishDownload();}
 }
 $('search').addEventListener('input',()=>{if(current)draw(current);});
 $('closeDetails').onclick=()=>{if(!busy)$('details').close();};
 $('details').addEventListener('cancel',event=>{if(busy)event.preventDefault();});
 $('details').addEventListener('close',()=>{$('detailStatus').textContent='';});
 function showTableSkeleton(){
  document.body.setAttribute('data-table-loading','');
  $('rows').setAttribute('aria-busy','true');
  $('summary').innerHTML='<div class="file-skeleton-chips" aria-hidden="true">'+('<span class="file-skeleton file-skeleton-chip"></span>').repeat(3)+'</div>';
  $('rows').innerHTML=('<tr class="file-skeleton-row" aria-hidden="true"><td><span class="file-skeleton file-skeleton-name"></span><span class="file-skeleton file-skeleton-sub"></span></td><td><span class="file-skeleton file-skeleton-badge"></span></td><td><span class="file-skeleton file-skeleton-action"></span><span class="file-skeleton file-skeleton-sub" style="width:75px"></span></td></tr>').repeat(8);
 }
 async function load(background=false){
  if(busy)return;
  const id=++sequence;
  if(background&&current){
   const period=$('period').value;
   try{const result=await request();if(id===sequence&&!busy&&period===$('period').value)draw(result);}
   catch(error){if(id===sequence)$('status').textContent=error.message;}
   return;
  }
  current=null;$('details').close();showTableSkeleton();
  $('status').textContent='Memuat status file…';
  try{
   const result=await request();if(id!==sequence)return;
   draw(result);$('status').textContent='Menampilkan file untuk '+periodLabel(result.period);
  }catch(error){
   if(id===sequence){$('rows').replaceChildren();$('summary').replaceChildren();$('status').textContent=error.message;}
  }finally{
   if(id===sequence){$('rows').removeAttribute('aria-busy');document.body.removeAttribute('data-table-loading');}
  }
 }
 $('period').onchange=()=>load();
 // Revalidate persisted pages and tabs after a replacement upload elsewhere.
 if(typeof window!=='undefined'){
  window.addEventListener('pageshow',event=>{if(event.persisted)load(true);});
  window.addEventListener('focus',()=>load(true));
  window.addEventListener('storage',event=>{if(event.key==='konimex_report_revision')load(true);});
  document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='visible')load(true);});
 }
 load();
})();
