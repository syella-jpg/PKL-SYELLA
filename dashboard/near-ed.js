(function(g){
 'use strict';
 const groups={'FARMA':['GB 1','GB 4'],'HEC':['GB 2','GB 3'],'GB 5':['GB 5'],'GB 6':['GB 6']};
 const labels=['Stok ≤ 4 bln','Stok 5–6 bln','Stok 7–8 bln','Stok ≥ 9 bln'];
 const esc=value=>String(value).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const number=value=>Number(value).toLocaleString('id-ID',{maximumFractionDigits:0});
 const percent=value=>value===null?'—':Number(value).toLocaleString('id-ID',{style:'percent',minimumFractionDigits:2,maximumFractionDigits:2});
 function rows(data,tab){
  const members=groups[tab];if(!members)throw new Error('Tab NEAR ED tidak valid.');
  const result=[];
  function block(name,buckets){
   const units=buckets.reduce((sum,row)=>sum+row.units,0),rupiah=buckets.reduce((sum,row)=>sum+row.rupiah,0);
   return buckets.map((row,index)=>({group:name,label:labels[index],...row,unitRatio:units?row.units/units:null,rupiahRatio:rupiah?row.rupiah/rupiah:null})).concat({group:name,label:'TOTAL STOK',units,rupiah,unitRatio:units?1:null,rupiahRatio:rupiah?1:null,total:true});
  }
  members.forEach(name=>{
   const buckets=data[name];if(!Array.isArray(buckets)||buckets.length!==4||buckets.some(row=>!Number.isFinite(row.units)||!Number.isFinite(row.rupiah)))throw new Error('Ringkasan NEAR ED tidak lengkap.');
   result.push(...block(name,buckets));
  });
  if(members.length>1)result.push(...block(tab,labels.map((_,index)=>members.reduce((sum,name)=>({units:sum.units+data[name][index].units,rupiah:sum.rupiah+data[name][index].rupiah}),{units:0,rupiah:0}))));
  return result;
 }
 function table(data,tab){
  const body=rows(data,tab).map((row,index)=>'<tr'+(row.total?' class="near-ed-total"':'')+'>'+(index%5===0?'<th scope="rowgroup" rowspan="5">'+esc(row.group)+'</th>':'')+'<th scope="row">'+esc(row.label)+'</th><td>'+number(row.units)+'</td><td>'+percent(row.unitRatio)+'</td><td>'+number(row.rupiah)+'</td><td>'+percent(row.rupiahRatio)+'</td></tr>').join('');
  return '<div class="near-ed-scroll" tabindex="0" role="region" aria-label="Tabel NEAR ED '+esc(tab)+'"><table class="near-ed-table"><caption>Stok Near ED FG Kx &amp; MNJ — '+esc(tab)+'</caption><thead><tr><th scope="col">GB</th><th scope="col">Kategori</th><th scope="col">Unit</th><th scope="col">% Unit</th><th scope="col">Rp</th><th scope="col">% Rupiah</th></tr></thead><tbody>'+body+'</tbody></table></div>';
 }
 g.NearEd={rows,table};
})(window);
