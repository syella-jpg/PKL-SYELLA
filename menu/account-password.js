(() => {
 const trigger=document.getElementById('accountPasswordSettings');if(!trigger)return;
 const dialog=document.createElement('dialog');dialog.className='password-panel';dialog.setAttribute('aria-labelledby','accountPasswordTitle');
 dialog.innerHTML='<div class="password-heading"><h2 id="accountPasswordTitle">Ubah Password</h2><button type="button" data-close aria-label="Tutup">✕</button></div><form><label>Password lama<input name="current" type="password" autocomplete="current-password" required maxlength="128"></label><label>Password baru<input name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="128"></label><label>Konfirmasi password baru<input name="confirmation" type="password" autocomplete="new-password" required minlength="8" maxlength="128"></label><p>Minimal 8 karakter. Setelah disimpan, silakan login kembali.</p><button class="primary" type="submit">Simpan</button><p role="status" aria-live="polite"></p></form><a href="../login/login.html" hidden data-login>Login kembali</a>';
 document.body.append(dialog);const form=dialog.querySelector('form'),status=dialog.querySelector('[role=status]'),save=form.querySelector('[type=submit]');let busy=false;
 trigger.onclick=()=>{form.reset();status.textContent='';dialog.showModal();};dialog.querySelector('[data-close]').onclick=()=>{if(!busy)dialog.close();};dialog.addEventListener('cancel',e=>{if(busy)e.preventDefault();});dialog.addEventListener('close',()=>form.reset());
 form.onsubmit=async e=>{
  e.preventDefault();if(busy)return;
  const current=form.elements.current.value,password=form.elements.password.value,confirmation=form.elements.confirmation.value;
  if(password!==confirmation){status.textContent='Konfirmasi password baru tidak sama.';return;}
  busy=true;save.disabled=true;status.textContent='Menyimpan…';
  try{
   const base=location.protocol==='file:'?'http://127.0.0.1:8000/api/report.php':'../api/report.php';
   const response=await fetch(base+'?endpoint=user_access_api',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'change_password',current,password,confirmation})});const result=await response.json();
   if(!response.ok||!result.success)throw new Error(result.message||'Password gagal diubah.');
   form.reset();status.textContent=result.message;sessionStorage.removeItem('konimex_login_user');form.querySelectorAll('input,button').forEach(el=>el.disabled=true);dialog.querySelector('[data-login]').hidden=false;
  }catch(error){status.textContent=error.message;save.disabled=false;}finally{busy=false;}
 };
})();
