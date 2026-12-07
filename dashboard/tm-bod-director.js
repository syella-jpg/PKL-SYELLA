(function(global){
  let user=null;try{user=JSON.parse(sessionStorage.getItem('konimex_login_user')||'null');}catch(_){}
  const director=user?.username==='direksi';global.TmBodDirector=director;
  if(!director&&!['admin 1','admin 2','test 1'].includes(user?.username))return;
  const $=id=>document.getElementById(id);
  if(director){
    document.body.classList.add('director-view');
    document.title='Tinjauan Manajemen BOD';
    document.querySelector('.head h1').textContent='Tinjauan Manajemen BOD';
    const style=document.createElement('style');
    style.textContent='body.director-view{grid-template-columns:1fr}.director-view>aside,.director-view .dots,.director-view #burger,.director-view .ppt-preview-toggle-row,.director-view .report-workspace>.body{display:none!important}.director-view .report-workspace,.director-view .report-workspace.with-preview{display:block;max-width:1100px;margin:auto}.director-view #ppt-preview{position:static;margin:24px;padding:20px}.director-view .head{align-items:center}.director-view main>.director-notes{max-width:1052px;margin:0 auto 32px}.director-logout{padding:8px 14px;background:#fff;border:1px solid #ddd;border-radius:8px}@media(max-width:640px){.director-view #ppt-preview{margin:12px}.director-view main>.director-notes{margin:12px}}';

    style.textContent += '.director-view .head{padding:18px 28px}.director-view .head h1{font-size:20px;margin:0}.director-view .report-workspace,.director-view .report-workspace.with-preview{max-width:920px;width:100%;margin:32px auto 20px}.director-view #ppt-preview{margin:0 24px;padding:16px;border:1px solid #dbe3ed;border-radius:12px;background:#fff}.director-view .preview-slide{width:100%;height:auto;aspect-ratio:16/9}.director-view main>.director-notes{max-width:1040px;margin:24px auto 32px;padding:20px;background:#f7f5ff;border:0;border-radius:18px}.director-view .director-notes h2{font-size:15px}.director-view .director-analysis-editor .rich-editor{min-height:150px;background:#fff}.director-view .director-analysis-editor .editor-toolbar button{margin:0;padding:4px 8px;background:transparent;color:#334155}.director-view .director-notes textarea{min-height:150px;background:#fff;border:1px solid #d6d1e5}.director-note-actions{display:flex;justify-content:flex-end;gap:10px}.director-view .director-note-actions button{padding:8px 20px;background:#10b981;color:#fff}.director-view .director-note-actions .director-cancel{background:#fff;color:#334155;border:1px solid #cbd5e1}@media(max-width:640px){.director-view .report-workspace{margin-top:20px}.director-view #ppt-preview{margin:0 12px;padding:10px}.director-view main>.director-notes{margin:16px 12px}}';
    document.head.append(style);
    const logout=document.createElement('button');logout.className='director-logout';logout.type='button';logout.textContent='Keluar';
    logout.onclick=()=>{sessionStorage.removeItem('konimex_login_user');location.href='../login/login.html';};document.querySelector('.ctrl').append(logout);
    $('preview-title').textContent='Presentasi Tinjauan Manajemen BOD';
    $('preview-help').textContent='Pilih kuartal untuk melihat presentasi yang sudah disiapkan. Catatan dapat ditulis di bawah presentasi.';
    $('download').textContent='Unduh';
    $('download').disabled=true;
    $('download').onclick=()=>{if(!$('preview-download').disabled)$('preview-download').click();};
  }
  if(director){
    const navigation=document.createElement('nav');navigation.className='director-categories';navigation.setAttribute('aria-label','Bagian presentasi');
    for(const [category,label] of [['financial','Revenue & MCM/DCM'],['doi','DOI'],['recall','Recall'],['service','Service Level'],['other','DLL']]){
      const choice=document.createElement('button');choice.type='button';choice.textContent=label;choice.dataset.category=category;
      choice.setAttribute('aria-pressed',String(category==='financial'));
      choice.onclick=()=>global.TmBodDirectorPresentation?.select(category);
      navigation.append(choice);
    }
    $('report-workspace').after(navigation);
    global.addEventListener('tm-bod-category',event=>{for(const choice of navigation.querySelectorAll('button'))choice.setAttribute('aria-pressed',String(choice.dataset.category===event.detail));});
    const categoryStyle=document.createElement('style');categoryStyle.textContent='.director-categories{display:flex;justify-content:center;gap:20px;flex-wrap:wrap;max-width:1040px;margin:24px auto;padding:0 24px}.director-categories button{flex:1 1 140px;max-width:210px;min-height:76px;padding:14px;background:#fff;color:#1f2937;text-align:center;border:1px solid #a3a3a3;border-radius:14px;box-shadow:0 3px 3px #0002;font:inherit;font-size:18px;cursor:pointer}.director-categories button[aria-pressed=true]{border-color:#2563eb;background:#eff6ff;color:#1d4ed8;box-shadow:0 0 0 1px #2563eb}.director-categories button:focus-visible{outline:3px solid #93c5fd;outline-offset:3px}@media(max-width:640px){.director-categories{gap:12px;margin:16px 0;padding:0 12px}.director-categories button{min-height:62px;font-size:16px}}';document.head.append(categoryStyle);
  }
  const style=document.createElement('style');style.textContent='.director-notes{padding:24px;border:1px solid #e5e3f7;border-radius:16px;margin:24px;background:#fff}.director-notes h2{font-size:20px;margin-bottom:12px}.director-notes textarea{display:block;width:100%;min-height:110px;padding:12px;border:1px solid #d6d1e5;border-radius:8px;font:inherit;resize:vertical}.director-notes button{margin-top:10px;padding:10px 16px;border:0;border-radius:8px;background:#6246b8;color:#fff}.director-notes [role=status]{margin:12px 0;font-size:13px}.director-note{padding:14px 0;border-top:1px solid #eee}.director-note small{color:#6b7280}.director-note p{white-space:pre-wrap;overflow-wrap:anywhere;margin-top:8px;line-height:1.6}';document.head.append(style);
  const panel=document.createElement('section');panel.className='director-notes';
  panel.innerHTML='<h2>Analisis</h2><p data-period></p><form><textarea aria-label="Catatan" id="director-note-text" maxlength="10000" placeholder="Tulis catatan untuk kuartal ini…" required></textarea><div class="director-note-actions"><button class="director-cancel" type="button">Batal</button><button type="submit">Simpan</button></div></form><p role="status" aria-live="polite"></p><div data-notes></div>';
  (document.querySelector('.director-categories')||$('report-workspace')).after(panel);
  const form=panel.querySelector('form'),field=panel.querySelector('textarea'),button=panel.querySelector('button[type=submit]'),status=panel.querySelector('[role=status]'),list=panel.querySelector('[data-notes]');
  const writeNote=value=>{
    field.value=value;
    if(field.richEditor)field.richEditor.set(value);
  };
  if(director&&global.TmBodEditor?.initEditor){
    panel.classList.add('director-analysis-editor');
    global.TmBodEditor.initEditor(panel,0);
    // Existing TEXT storage also accepts compact formatted notes without a schema change.
    const toolbar=panel.querySelector('.editor-toolbar');
    toolbar?.querySelectorAll('input[type=file]').forEach(input=>input.remove());
    toolbar?.querySelectorAll('button').forEach(control=>{if(/gambar/i.test(control.textContent+' '+control.title))control.remove();});
    field.required=false;
  }
  form.hidden=!director;
  const drafts=new Map();let currentKey='',generation=0,saving=false;
  panel.querySelector('.director-cancel').onclick=()=>{if(saving)return;writeNote('');drafts.delete(currentKey);status.textContent='';};
  const period=()=>({year:Number($('cover-year').value),quarter:$('quarter').value});
  const key=p=>p.year+'-'+p.quarter;
  const endpoint=location.protocol==='file:'?'http://127.0.0.1:8000/api/report.php?endpoint=tm_bod_director_notes_api':new URL('../api/report.php?endpoint=tm_bod_director_notes_api',document.currentScript.src).href;
  async function request(p,text){
    const options={cache:'no-store',headers:{Authorization:'Bearer '+(user.transferToken||user.uploadToken||'')}};
    let url=endpoint;
    if(text!==undefined){options.method='POST';options.headers['Content-Type']='application/json';options.body=JSON.stringify({...p,text});}else url+='&'+new URLSearchParams(p);
    const response=await fetch(url,options),result=await response.json();
    if(!response.ok||!result.success)throw new Error(result.message||'Catatan gagal dimuat.');return result;
  }
  async function load(){
    const id=++generation,p=period();if(currentKey)drafts.set(currentKey,field.richEditor?field.richEditor.get():field.value);
    currentKey=key(p);writeNote(drafts.get(currentKey)||'');
    panel.querySelector('[data-period]').textContent=p.quarter+' - '+p.year;
    status.textContent='Memuat catatan…';list.replaceChildren();
    try{
      const result=await request(p);if(id!==generation)return;
      status.textContent=result.data.length?'':'Belum ada catatan untuk kuartal ini.';
      for(const note of result.data){
        const item=document.createElement('article');item.className='director-note';const meta=document.createElement('small'),text=document.createElement('p');
        meta.textContent=note.created_by+' · '+note.created_at;
        let stored=null;try{stored=JSON.parse(note.note_text);}catch(_){}
        if(stored?.format==='director-rich-v1'&&global.TmBodEditor){const clean=global.TmBodEditor.read(stored.value);if(clean.html)text.innerHTML=clean.html;else text.textContent=clean.text;}else text.textContent=note.note_text;item.append(meta,text);list.append(item);
      }
    }catch(e){if(id===generation)status.textContent=e.message||'Server catatan tidak dapat dihubungi.';}
  }
  form.onsubmit=async event=>{
    event.preventDefault();if(saving||!field.value.trim())return;
    const p=period(),rich=field.richEditor?.get(),text=rich?JSON.stringify({format:'director-rich-v1',value:{text:rich.text,html:rich.html}}):field.value.trim();saving=true;button.disabled=true;field.disabled=true;field.richEditor?.setLocked(true);$('quarter').disabled=true;status.textContent='Menyimpan catatan…';
    try{await request(p,text);drafts.delete(key(p));writeNote('');await load();status.textContent='Catatan tersimpan di database.';}
    catch(e){status.textContent=e.message||'Catatan belum tersimpan. Coba lagi.';}
    finally{saving=false;button.disabled=false;field.disabled=false;field.richEditor?.setLocked(false);$('quarter').disabled=false;}
  };
  $('quarter').addEventListener('change',load);
  global.TmBodDirectorNotesReady=(async()=>{await global.TmBodAnnualReady;await load();})();
})(window);
