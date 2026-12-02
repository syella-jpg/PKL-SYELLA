(() => {
 const p=window.PortalAccess;let user={};try{user=JSON.parse(sessionStorage.getItem('konimex_login_user')||'{}')||{};}catch{}
 const users=p.managesUsers(),templates=p.configured()?p.can('settings:templates'):user.username==='admin 2';
 document.getElementById('usersSettings').hidden=!users;document.getElementById('lockSettings').hidden=!templates;
 if(!users&&!templates)document.getElementById('status').textContent='Akun ini belum memiliki akses pengaturan. Hubungi pengelola hak akses.';
 const form=document.getElementById('passwordForm'),status=document.getElementById('passwordStatus'),save=form.querySelector('button');
 const dialog=document.getElementById('lockDialog');
 document.getElementById('lockSettings').addEventListener('click',()=>{if(!templates)return;form.reset();status.textContent='';dialog.showModal();});
 document.getElementById('closeLock').addEventListener('click',()=>dialog.close());
 dialog.addEventListener('close',()=>form.reset());
 form.addEventListener('submit',async e=>{
  e.preventDefault();if(!templates||save.disabled)return;
  const password=form.elements.password.value,confirmation=form.elements.confirmation.value;
  if(password!==confirmation){status.textContent='Konfirmasi kata sandi tidak sama.';return;}
  save.disabled=true;status.textContent='Menyimpan…';
  try{const base=location.protocol==='file:'?'http://127.0.0.1:8000/api/report.php':'../api/report.php';const response=await fetch(base+'?endpoint=template_settings_api',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({password,confirmation})});const result=await response.json();if(!response.ok||!result.success)throw new Error(result.message||'Pengaturan gagal disimpan.');form.reset();status.textContent=result.message;status.style.color='#047857';}catch(error){status.textContent=error.message||'Pengaturan gagal disimpan.';status.style.color='#b22222';}finally{save.disabled=false;}
 });
})();
