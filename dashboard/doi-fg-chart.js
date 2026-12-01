(function(g){
 'use strict';
 const tabs=['GB 1','GB 2','GB 3','GB 4','ETHICAL','GB 5','GB 6','TOTAL'],months=['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'];
 const esc=v=>String(v).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])),num=v=>typeof v==='number'&&Number.isFinite(v)?v:null;
 const amount=v=>num(v)===null?'—':v.toLocaleString('id-ID',{maximumFractionDigits:2});
 const label=p=>months[Number(p.slice(5))-1]+' '+p.slice(0,4);
 function data(payload,tab,period){
  if(!/^20\d{2}-(0[1-9]|1[0-2])$/.test(period))throw new Error('Periode DOI tidak valid.');
  const index=tabs.indexOf(tab);if(index<0)throw new Error('Bagian DOI tidak dikenal.');
  const y=Number(period.slice(0,4)),m=Number(period.slice(5)),previous=(m===1?y-1:y)+'-'+String(m===1?12:m-1).padStart(2,'0');
  if(payload.period!==period||payload.previous_period!==previous)throw new Error('Periode data DOI tidak sesuai.');
  const row=index+13,current=payload.data?.current?.[row]||[],prior=payload.data?.previous?.[row]||[];
  const series=['DOI MNJ','DOI KX','DOI TOTAL'].map((name,i)=>{const old=num(prior[i]),now=num(current[i]);return {name,color:['#004586','#ffd320','#579d1c'][i],values:[old,now],growth:old!==null&&old!==0&&now!==null?now/old-1:null};});
  return {tab,period,previous,labels:[label(previous),label(period)],series,cards:series.map(s=>amount(s.values[1])),hasData:series.some(s=>s.values.some(v=>v!==null))};
 }
 function svg(chart){
  if(!chart?.hasData)return '<div class="empty">Data DOI Finished Good belum tersedia untuk bagian dan periode ini.</div>';
  const W=1000,H=520,L=110,R=40,T=80,B=135,ph=H-T-B,pw=W-L-R,values=chart.series.flatMap(s=>s.values).filter(v=>v!==null),min=Math.min(0,...values),max=Math.max(0,...values),raw=(max-min||1)/4,mag=10**Math.floor(Math.log10(raw)),step=[1,2,2.5,5,10].map(n=>n*mag).find(n=>n>=raw),lo=Math.floor(min/step)*step,hi=Math.max(lo+step,Math.ceil(max/step)*step);
  const y=v=>T+ph*(hi-v)/(hi-lo);
  let out='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '+W+' '+H+'" role="img" font-family="Arial, Helvetica, sans-serif" aria-label="DOI Finished Good '+esc(chart.tab)+'"><title>DOI Finished Good '+esc(chart.tab)+' · '+esc(chart.labels.join(' dan '))+'</title><text x="'+L+'" y="28" font-size="18" font-weight="bold">DOI Finished Good · '+esc(chart.tab)+'</text><text x="'+L+'" y="52" font-size="12" fill="#666">UNIT</text>';
  for(let n=0;n<=4;n++){const value=lo+(hi-lo)*n/4,yy=y(value);out+='<line x1="'+L+'" x2="'+(W-R)+'" y1="'+yy+'" y2="'+yy+'" stroke="#e1e1e8"/><text x="'+(L-12)+'" y="'+(yy+4)+'" text-anchor="end" font-size="12" fill="#666">'+esc(amount(value))+'</text>';}
  chart.labels.forEach((month,index)=>{const center=L+pw*(index?.73:.27);chart.series.forEach((s,i)=>{const v=s.values[index];if(v===null)return;const x=center+(i-1)*48-20,top=Math.min(y(v),y(0));out+='<rect x="'+x+'" y="'+top+'" width="40" height="'+Math.max(1,Math.abs(y(v)-y(0)))+'" fill="'+s.color+'"><title>'+esc(s.name+' — '+month)+': '+esc(amount(v))+' UNIT</title></rect>';});out+='<text x="'+center+'" y="'+(H-B+30)+'" text-anchor="middle" font-size="16">'+month+'</text>';});
  chart.series.forEach((s,i)=>{const x=L+i*275,growth=s.growth===null?'—':(s.growth*100).toLocaleString('id-ID',{maximumFractionDigits:2})+'%';out+='<rect x="'+x+'" y="'+(H-70)+'" width="14" height="14" rx="2" fill="'+s.color+'"/><text x="'+(x+23)+'" y="'+(H-58)+'" font-size="14">'+s.name+'</text><text x="'+x+'" y="'+(H-28)+'" font-size="12" fill="#666">Growth MOM: '+esc(growth)+'</text>';});
  return out+'</svg>';
 }
 g.DoiFgChart={data,svg,tabs,periodLabel:label};
})(window);
