(function(g){
 g.initIbRateField=function({section,period,selectedSection}){
  const input=document.getElementById('ibRate'),help=document.getElementById('ibRateHelp'),edit=document.createElement('button');edit.type='button';edit.textContent='Edit kurs';edit.hidden=true;edit.style.marginTop='8px';input.after(edit);
  let key='',generation=0,revision=0;input.addEventListener('input',()=>revision++);
  edit.onclick=()=>{input.readOnly=false;input.focus();edit.hidden=true;help.textContent='Perubahan kurs berlaku Januari–Desember pada tahun ini, setelah upload IB berhasil.';};
  async function sync(){
   const year=period.value.slice(0,4),next=selectedSection()==='IB'&&/^20\d{2}$/.test(year)?year:'';
   if(next===key)return;key=next;const request=++generation;edit.hidden=true;input.readOnly=false;
   if(!next)return;
   input.value='';const startingRevision=revision;help.textContent='Memuat kurs IB tahun '+year+'…';
   try{
    const base=location.protocol==='file:'?'http://127.0.0.1:8000/api/report.php':'../api/report.php';const response=await fetch(base+'?'+new URLSearchParams({endpoint:'revenue_ibfm_api',year}),{cache:'no-store'}),result=await response.json();
    if(request!==generation||startingRevision!==revision)return;
    if(!response.ok||!result.success)throw new Error(result.message||'Kurs gagal dimuat.');
    const rate=result.data?.usdRate;
    if(typeof rate==='number'&&rate>0){input.value=rate;input.readOnly=true;edit.hidden=false;help.textContent='Kurs tersimpan ini berlaku Januari–Desember '+year+'. Klik Edit kurs untuk menggantinya.';}
    else help.textContent='Isi kurs tanpa pemisah ribuan. Setelah upload berhasil, kurs berlaku Januari–Desember '+year+'.';
   }catch(error){if(request===generation)help.textContent='Kurs tersimpan belum dapat dimuat. '+error.message;}
  }
  g.syncIbRateField=sync;
  section.addEventListener('change',sync);section.addEventListener('input',sync);period.addEventListener('change',sync);sync();
 };
})(window);
