(function(g){
 'use strict';const $=id=>document.getElementById(id),P=g.PortalAccess;if(!P.managesUsers()){location.replace('page.html');return;}
 let users=[],catalog={},selected=null,dirty=false,busy=false,creating=false;const endpoint=location.protocol==='file:'?'http://127.0.0.1:8000/api/report.php?endpoint=users_api':'../api/report.php?endpoint=users_api';
 function status(message,error=false){$('status').textContent=message;$('status').dataset.error=String(error);}
 function controls(){for(const id of ['save','remove','reload','addUser'])$(id).disabled=busy||(id==='save'&&!selected)||(id==='remove'&&(!selected||selected.protected||creating));$('features').querySelectorAll('input').forEach(el=>el.disabled=busy||el.dataset.locked==='true');$('users').querySelectorAll('button').forEach(el=>el.disabled=busy);}
 function drawList(){const box=$('users');box.replaceChildren();for(const user of users){const b=document.createElement('button');b.type='button';b.textContent=user.username;b.setAttribute('aria-current',String(user.username===selected?.username));b.onclick=()=>{if(dirty&&!g.confirm('Perubahan belum disimpan. Pindah user?'))return;select(user);};box.append(b);}if(!users.length)box.textContent='Belum ada user.';}
 function select(user,isNew=false){creating=isNew;$('newUserFields').hidden=!isNew;for(const id of ['newName','newUsername','newPassword','newConfirmation']){$(id).required=isNew;$(id).value='';}selected=user;dirty=false;drawList();$('empty').hidden=!!user;$('editor').hidden=!user;if(!user){controls();return;}$('username').textContent=user.username;$('role').textContent=user.role;
 $('save').textContent=isNew?'Buat User':'Simpan';$('features').replaceChildren();const groups=new Map();
 for(const [key,feature]of Object.entries(catalog)){if(!groups.has(feature.group)){const fieldset=document.createElement('fieldset'),legend=document.createElement('legend');legend.textContent=feature.group;fieldset.append(legend);$('features').append(fieldset);groups.set(feature.group,fieldset);}const available=true,protectedGrant=user.protected&&['account:login','settings:users'].includes(key),label=document.createElement('label'),input=document.createElement('input'),text=document.createElement('span');input.type='checkbox';input.value=key;input.checked=user.permissions.includes(key);input.dataset.locked=String(!available||protectedGrant);input.disabled=!available||protectedGrant;label.className='permission'+(!available?' unavailable':'');text.textContent=feature.label;if(!available||protectedGrant){const note=document.createElement('small');note.textContent=protectedGrant?'Akses pengelola utama':'Tidak tersedia untuk lingkup akun ini';text.append(note);}input.onchange=()=>{dirty=true;count();};label.append(input,text);groups.get(feature.group).append(label);}
 count();controls();}
 function chosen(){return Array.from($('features').querySelectorAll('input:checked'),el=>el.value);}
 function count(){$('count').textContent=chosen().length+' fitur aktif';}
 async function request(payload){const response=await g.fetch(endpoint,payload?{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)}:{cache:'no-store'}),data=await response.json();if(!response.ok||!data.success)throw Error(data.message||'Kelola User gagal dimuat.');return data;}
 async function load(){if(busy)return;if(dirty&&!g.confirm('Perubahan belum disimpan. Muat ulang?'))return;busy=true;controls();status('Memuat daftar user…');try{const data=await request();users=data.users;catalog=data.catalog;select(users.find(u=>u.username===selected?.username)||users[0]||null);status('Pilih user, atur akses, lalu klik Simpan.');}catch(e){status(e.message,true);}finally{busy=false;controls();}}
 $('addUser').onclick=()=>{if(busy)return;if(dirty&&!g.confirm('Perubahan belum disimpan. Buka form user baru?'))return;select({username:'User Baru',role:'Pengguna',permissions:['account:login'],protected:false},true);dirty=true;$('newName').focus();};
 $('newUserFields').addEventListener('input',()=>{dirty=true;});
 $('editor').onsubmit=async event=>{
  event.preventDefault();if(busy||!selected)return;
  const isNew=creating,username=isNew?$('newUsername').value.trim().toLowerCase():selected.username;
  const payload=isNew?{action:'create',username,name:$('newName').value,password:$('newPassword').value,confirmation:$('newConfirmation').value,permissions:chosen()}:{action:'save',username,revision:selected.revision,permissions:chosen()};
  busy=true;controls();status(isNew?'Membuat user…':'Menyimpan akses…');
  try{const data=await request(payload);users=data.users;catalog=data.catalog;select(users.find(u=>u.username===username)||null);status(isNew?'User '+username+' berhasil dibuat. Akun sudah bisa digunakan untuk login.':'Hak akses '+username.toUpperCase()+' berhasil disimpan.');}
  catch(e){status(e.message,true);}finally{busy=false;controls();}
 };
 function confirmRemoval(user){
  return new Promise(resolve=>{
   const dialog=document.createElement('dialog');dialog.className='delete-user-dialog';dialog.setAttribute('aria-labelledby','deleteUserTitle');
   dialog.innerHTML='<h2 id="deleteUserTitle">Hapus User</h2><p data-message></p><p class="hint">User akan keluar dari sistem. Data laporan tetap tersimpan.</p><form><label for="deleteUserConfirm" data-label></label><input id="deleteUserConfirm" type="text" autocomplete="off" spellcheck="false" required><p class="delete-error" role="status" aria-live="polite"></p><div class="delete-actions"><button type="button" data-cancel>Batal</button><button class="danger" type="submit">Lanjutkan</button></div></form>';
   dialog.querySelector('[data-message]').textContent='Anda akan menghapus user '+user.username.toUpperCase()+'.';
   const form=dialog.querySelector('form'),input=dialog.querySelector('input'),label=dialog.querySelector('[data-label]'),error=dialog.querySelector('[role="status"]'),submit=form.querySelector('[type="submit"]');let step=1,approved=false;
   label.textContent='Konfirmasi 1 dari 2: ketik confirm';
   dialog.querySelector('[data-cancel]').onclick=()=>dialog.close();
   dialog.addEventListener('close',()=>{dialog.remove();resolve(approved);},{once:true});
   form.onsubmit=event=>{event.preventDefault();if(input.value!=='confirm'){error.textContent='Ketik confirm dengan tepat untuk melanjutkan.';input.focus();return;}if(step===1){step=2;label.textContent='Konfirmasi 2 dari 2: ketik confirm sekali lagi';submit.textContent='Hapus User';input.value='';error.textContent='';input.focus();return;}approved=true;dialog.close();};
   document.body.append(dialog);dialog.showModal();input.focus();
  });
 }
 $('remove').onclick=async()=>{if(busy||!selected||selected.protected)return;const user=selected;busy=true;controls();try{if(!await confirmRemoval(user))return;status('Menghapus user…');const data=await request({action:'delete',username:user.username,revision:user.revision});users=data.users;catalog=data.catalog;select(users[0]||null);status('User '+user.username.toUpperCase()+' berhasil dihapus.');}catch(e){status(e.message,true);}finally{busy=false;controls();}};
 $('reload').onclick=load;g.addEventListener('beforeunload',event=>{if(dirty){event.preventDefault();event.returnValue='';}});load();
})(window);
