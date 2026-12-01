(function(g){
 'use strict';
 const divisions=['PURCHASING','FINANCE','HRO','OPERATION','QUALITY','R & D','CSPBD'],tabs=['TOTAL'];
 const esc=v=>String(v).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])),num=v=>typeof v==='number'&&Number.isFinite(v)?v:null;
 const amount=v=>num(v)===null?'—':v.toLocaleString('en-US',{maximumFractionDigits:0}),percent=v=>num(v)===null?'—':(v*100).toLocaleString('id-ID',{maximumFractionDigits:2})+'%';
 function data(book,tab,period,source){
  const sheet=book.Sheets['COST SAVING'];if(!sheet)throw new Error('Sheet COST SAVING belum tersedia.');if(!tabs.includes(tab))throw new Error('Divisi Cost Saving tidak dikenal.');
  const rows=divisions.map((label,i)=>({label,target:num(sheet['B'+(i+3)]?.v),real:num(sheet['C'+(i+3)]?.v)}));
  const sum=key=>{const values=rows.map(r=>r[key]).filter(v=>v!==null);return values.length?values.reduce((a,b)=>a+b,0):null;},total={label:'TOTAL',target:sum('target'),real:sum('real')};
  for(const r of [...rows,total]){r.achievement=r.real!==null&&r.target!==null&&r.target!==0?r.real/r.target:null;r.contribution=r.real!==null&&total.real!==null&&total.real!==0?r.real/total.real:null;}
  const selected=tab==='TOTAL'?total:rows.find(r=>r.label===tab),items=tab==='TOTAL'?rows:[selected],actual=source?.period||period;
  return {period,actual,tab,source,title:String(sheet.A1?.v||'COST SAVING'),items,total,selected,cards:[amount(selected.target),amount(selected.real),percent(selected.achievement),percent(selected.contribution)],hasData:items.some(r=>r.target!==null||r.real!==null)};
 }
 function svg(chart){
  if(!chart?.hasData)return '<div class="empty">Data Cost Saving belum tersedia untuk divisi dan periode ini.</div>';
  const W=1100,H=460,L=110,R=25,T=85,B=100,pw=W-L-R,ph=H-T-B,all=chart.items.flatMap(r=>[r.target,r.real]).filter(v=>v!==null),min=Math.min(0,...all),max=Math.max(0,...all),raw=(max-min||1)/4,mag=10**Math.floor(Math.log10(raw)),step=[1,2,2.5,5,10].map(n=>n*mag).find(n=>n>=raw),lo=Math.floor(min/step)*step,hi=Math.max(lo+step,Math.ceil(max/step)*step),y=v=>T+ph*(hi-v)/(hi-lo);
  let out='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '+W+' '+H+'" role="img" font-family="Arial, Helvetica, sans-serif" aria-label="'+esc(chart.title+' · '+chart.tab)+'"><title>'+esc(chart.title+' · '+chart.tab)+'</title><text x="'+L+'" y="29" font-size="19" font-weight="bold" fill="#C00000">'+esc(chart.title)+'</text><text x="'+L+'" y="53" font-size="13" fill="#666">'+esc(chart.tab==='TOTAL'?'Perbandingan per divisi':chart.tab)+'</text>';
  for(let i=0;i<=4;i++){const value=lo+(hi-lo)*i/4,yy=y(value);out+='<line x1="'+L+'" x2="'+(W-R)+'" y1="'+yy+'" y2="'+yy+'" stroke="#e2e2e8"/><text x="'+(L-10)+'" y="'+(yy+4)+'" font-size="11" text-anchor="end" fill="#666">'+amount(value)+'</text>';}
  chart.items.forEach((r,i)=>{const group=pw/chart.items.length,center=L+group*(i+.5),bw=Math.min(55,group*.3);out+='<text x="'+center+'" y="'+(H-B+25)+'" text-anchor="middle" font-size="12">'+esc(r.label)+'</text>';for(const [j,key]of ['target','real'].entries()){const v=r[key];if(v===null)continue;out+='<rect x="'+(center+(j?3:-bw-3))+'" y="'+Math.min(y(v),y(0))+'" width="'+bw+'" height="'+Math.max(1,Math.abs(y(v)-y(0)))+'" fill="'+(j?'#579d1c':'#ffd320')+'"><title>'+esc(r.label+' — '+(j?'REAL':'TARGET'))+': '+amount(v)+(j?' · ACH '+percent(r.achievement)+' · Contribution '+percent(r.contribution):'')+'</title></rect>';}});
  ['TARGET','REAL'].forEach((name,i)=>{const xx=L+i*180;out+='<rect x="'+xx+'" y="'+(H-30)+'" width="14" height="14" rx="2" fill="'+(i?'#579d1c':'#ffd320')+'"/><text x="'+(xx+23)+'" y="'+(H-18)+'" font-size="13">'+name+'</text>';});return out+'</svg>';
 }
 g.CostSavingChart={tabs,data,svg,amount,percent};
})(window);
