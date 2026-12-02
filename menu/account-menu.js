(() => {
  const host=document.getElementById('accountMenu');if(!host)return;
  let user={};try{user=JSON.parse(sessionStorage.getItem('konimex_login_user')||'{}')||{};}catch{}
  const trigger=host.querySelector('button'),menu=host.querySelector('[role="menu"]');
  host.querySelector('.account-name').textContent=(user.username||'Pengguna').toUpperCase();
  const close=()=>{menu.hidden=true;trigger.setAttribute('aria-expanded','false');};
  trigger.addEventListener('click',()=>{menu.hidden=!menu.hidden;trigger.setAttribute('aria-expanded',String(!menu.hidden));});
  document.addEventListener('click',e=>{if(!host.contains(e.target))close();});
  document.addEventListener('keydown',e=>{if(e.key==='Escape'){close();trigger.focus();}});
  const dialog=document.createElement('dialog');dialog.className='account-dialog';
  dialog.innerHTML='<h2>Profil Saya</h2><dl><dt>Username</dt><dd></dd><dt>Role</dt><dd></dd></dl><form method="dialog"><button>Tutup</button></form>';
  const fields=dialog.querySelectorAll('dd');fields[0].textContent=user.username||'Belum login';fields[1].textContent=user.role||'—';document.body.append(dialog);
  host.querySelector('[data-profile]').onclick=()=>{close();dialog.showModal();};
  host.querySelector('[data-logout]').onclick=async()=>{
    close();try{const base=location.protocol==='file:'?'http://127.0.0.1:8000/api/report.php':'../api/report.php';await fetch(base+'?endpoint=upload_files_api',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({action:'logout'})});}catch{}finally{sessionStorage.removeItem('konimex_login_user');location.href='../login/login.html';}
  };
})();
