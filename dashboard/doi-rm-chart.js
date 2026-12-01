(function(g){
 'use strict';
 const tabs=['Bahan Baku Farmasi','Bahan Kemasan Farmasi','Bahan Baku Food','Bahan Kemasan Food'],months=['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'];
 const esc=v=>String(v).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])),num=v=>typeof v==='number'&&Number.isFinite(v)?v:null;
 const amount=v=>num(v)===null?'—':v.toLocaleString('id-ID',{maximumFractionDigits:2});
 const label=p=>months[Number(p.slice(5))-1]+' '+p.slice(0,4);
 function data(payload,tab,period){
  if(!/^20\d{2}-(0[1-9]|1[0-2])$/.test(period))throw new Error('Periode DOI tidak valid.');
  const index=tabs.indexOf(tab);if(index<0)throw new Error('Bagian DOI tidak dikenal.');
  const y=Number(period.slice(0,4)),m=Number(period.slice(5)),previous=(m===1?y-1:y)+'-'+String(m===1?12:m-1).padStart(2,'0');
  if(payload.period!==period||payload.previous_period!==previous)throw new Error('Periode data DOI tidak sesuai.');
  const row=index+4,current=payload.data?.current?.[row]||[],prior=payload.data?.previous?.[row]||[];
  const series=[{name:'UNIT',color:'#004586',values:[num(prior[0]),num(current[0])]},{name:'IDR',color:'#579d1c',values:[num(prior[1]),num(current[1])]}];
  return {tab,period,previous,labels:[label(previous),label(period)],series,cards:[amount(current[0]),amount(current[1])],hasData:series.some(s=>s.values.some(v=>v!==null))};
 }
 function svg(chart){
  if(!chart?.hasData)return '<div class="empty">Data DOI belum tersedia untuk bagian dan periode ini.</div>';
  const W=1000,H=510,L=115,R=135,T=70,B=110,ph=H-T-B,pw=W-L-R;
  const scales=chart.series.map(s=>{const values=s.values.filter(v=>v!==null),lo=Math.min(0,...values),hi=Math.max(0,...values),span=hi-lo||1,raw=span/4,mag=10**Math.floor(Math.log10(raw)),step=[1,2,2.5,5,10].map(n=>n*mag).find(n=>n>=raw);return {lo:Math.floor(lo/step)*step,hi:Math.max(step,Math.ceil(hi/step)*step),step};});
  const y=(v,i)=>T+ph*(scales[i].hi-v)/(scales[i].hi-scales[i].lo);
  let out='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '+W+' '+H+'" role="img" font-family="Arial, Helvetica, sans-serif" aria-label="'+esc(chart.tab)+' UNIT dan IDR"><title>'+esc(chart.tab)+' · '+esc(chart.labels.join(' dan '))+'</title><text x="'+L+'" y="28" font-size="18" font-weight="bold">'+esc(chart.tab)+'</text>';
  out+='<text x="'+L+'" y="52" font-size="12" fill="#004586">UNIT (sumbu kiri)</text><text x="'+(W-R)+'" y="52" text-anchor="end" font-size="12" fill="#579d1c">IDR (sumbu kanan)</text>';
  for(let n=0;n<=4;n++){const yy=T+ph*n/4;out+='<line x1="'+L+'" x2="'+(W-R)+'" y1="'+yy+'" y2="'+yy+'" stroke="#e1e1e8"/>';scales.forEach((scale,i)=>{const value=scale.hi-(scale.hi-scale.lo)*n/4;out+='<text x="'+(i?W-R+12:L-12)+'" y="'+(yy+4)+'" text-anchor="'+(i?'start':'end')+'" font-size="12" fill="'+chart.series[i].color+'">'+esc(amount(value))+'</text>';});}
  chart.labels.forEach((month,index)=>{const center=L+pw*(index?.73:.27);chart.series.forEach((s,i)=>{const v=s.values[index];if(v===null)return;const x=center+(i?6:-48),top=Math.min(y(v,i),y(0,i));out+='<rect x="'+x+'" y="'+top+'" width="42" height="'+Math.max(1,Math.abs(y(v,i)-y(0,i)))+'" fill="'+s.color+'"><title>'+esc(s.name+' — '+month)+': '+esc(amount(v))+'</title></rect>';});out+='<text x="'+center+'" y="'+(H-B+30)+'" text-anchor="middle" font-size="16">'+month+'</text>';});
  chart.series.forEach((s,i)=>{const x=L+i*180;out+='<rect x="'+x+'" y="'+(H-38)+'" width="14" height="14" rx="2" fill="'+s.color+'"/><text x="'+(x+23)+'" y="'+(H-26)+'" font-size="14">'+s.name+'</text>';});
  return out+'</svg>';
 }
 g.DoiRmChart={data,svg,tabs,periodLabel:label};
})(window);
