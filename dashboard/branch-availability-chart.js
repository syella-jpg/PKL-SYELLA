(function(g){
 'use strict';
 const tabs=['NON PARETO','PARETO'],names=['OK','Kritis','Over'],colors=['#579d1c','#ffb020','#e64a4a'];
 const esc=v=>String(v).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])),num=v=>typeof v==='number'&&Number.isFinite(v)?v:null;
 const percent=v=>num(v)===null?'—':(v*100).toLocaleString('id-ID',{maximumFractionDigits:2})+'%',number=v=>num(v)===null?'—':v.toLocaleString('id-ID',{maximumFractionDigits:2});
 function data(book,tab,period,source){
  const sheet=book.Sheets['BRANCH AVAILABILITY'];if(!sheet)throw new Error('Sheet BRANCH AVAILABILITY belum tersedia.');const pareto=tab==='PARETO';if(!tabs.includes(tab))throw new Error('Tab tidak dikenali.');
  const start=pareto?13:4,read=(r,i)=>{const c=3+i*4,X=g.XLSX.utils,old=num(sheet[X.encode_cell({r:r-1,c:c-1})]?.v),current=num(sheet[X.encode_cell({r:r-1,c})]?.v),index=num(sheet[X.encode_cell({r:r-1,c:c+1})]?.v);return {name:names[i],previous:old,current,index,growth:old!==null&&old!==0&&current!==null?current/old-1:null};};
  const rows=Array.from({length:8},(_,i)=>({label:String(sheet['B'+(start+i)]?.v|| (i===7?'TOTAL':'GB '+(i+1))),values:names.map((_,j)=>read(start+i,j))}));
  return {tab,period,source,labels:[String(sheet.C2?.v||''),String(sheet.D2?.v||'')],rows,total:rows[7].values,standards:pareto?[.65,.10,.25]:[.50,.15,.35],hasData:rows.some(r=>r.values.some(v=>v.current!==null||v.previous!==null))};
 }
 function svg(chart){
  if(!chart?.hasData)return '<div class="empty">Data Branch Availability belum tersedia untuk tab dan periode ini.</div>';
  const values=chart.total.flatMap(s=>[s.previous,s.current]).filter(v=>v!==null);
  if(!values.length)return '<div class="empty">Total '+esc(chart.tab)+' belum diisi. Isian per GB tersedia pada rincian di bawah.</div>';
  const W=1000,H=520,L=100,R=40,T=85,B=130,pw=W-L-R,ph=H-T-B,lo=Math.min(0,...values),hi=Math.max(1,...values),y=v=>T+ph*(hi-v)/(hi-lo);
  let out='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '+W+' '+H+'" role="img" font-family="Arial, Helvetica, sans-serif" aria-label="Branch Availability '+esc(chart.tab)+'"><title>Branch Availability · '+esc(chart.tab)+'</title><text x="'+L+'" y="28" font-size="18" font-weight="bold">'+esc(chart.tab)+' · TOTAL</text><text x="'+L+'" y="52" font-size="12" fill="#666">Standar: OK '+percent(chart.standards[0])+' · Kritis '+percent(chart.standards[1])+' · Over '+percent(chart.standards[2])+'</text>';
  for(let i=0;i<=5;i++){const v=lo+(hi-lo)*i/5;out+='<line x1="'+L+'" x2="'+(W-R)+'" y1="'+y(v)+'" y2="'+y(v)+'" stroke="#e1e1e8"/><text x="'+(L-12)+'" y="'+(y(v)+4)+'" text-anchor="end" font-size="12">'+percent(v)+'</text>';}
  chart.labels.forEach((month,index)=>{const center=L+pw*(index?.73:.27);chart.total.forEach((s,i)=>{const v=index?s.current:s.previous;if(v===null)return;const x=center+(i-1)*48-20;out+='<rect x="'+x+'" y="'+Math.min(y(v),y(0))+'" width="40" height="'+Math.max(1,Math.abs(y(v)-y(0)))+'" fill="'+colors[i]+'"><title>'+esc(s.name+' — '+month)+': '+percent(v)+'</title></rect>';});out+='<text x="'+center+'" y="'+(H-B+30)+'" text-anchor="middle" font-size="16">'+esc(month)+'</text>';});
  chart.total.forEach((s,i)=>{const x=L+i*275;out+='<rect x="'+x+'" y="'+(H-73)+'" width="14" height="14" rx="2" fill="'+colors[i]+'"/><text x="'+(x+23)+'" y="'+(H-61)+'" font-size="14">'+s.name+'</text><text x="'+x+'" y="'+(H-33)+'" font-size="12" fill="#666">Index '+number(s.index)+' · Growth '+percent(s.growth)+'</text>';});return out+'</svg>';
 }
 function details(chart){
  if(!chart?.hasData)return '';
  return '<details class="branch-gb-details"><summary>Lihat rincian per GB</summary><div style="overflow-x:auto"><table><thead><tr><th rowspan="2">Bagian</th>'+names.map(n=>'<th colspan="4">'+n+'</th>').join('')+'</tr><tr>'+names.map(()=>'<th>'+esc(chart.labels[0])+'</th><th>'+esc(chart.labels[1])+'</th><th>Index</th><th>Growth MOM</th>').join('')+'</tr></thead><tbody>'+chart.rows.map(r=>'<tr><th>'+esc(r.label)+'</th>'+r.values.map(v=>'<td>'+percent(v.previous)+'</td><td>'+percent(v.current)+'</td><td>'+number(v.index)+'</td><td>'+percent(v.growth)+'</td>').join('')+'</tr>').join('')+'</tbody></table></div></details>';
 }
 g.BranchAvailabilityChart={tabs,data,svg,details,percent,number};
})(window);
