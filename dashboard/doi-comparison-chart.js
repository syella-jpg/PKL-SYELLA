(function(g){
 'use strict';
 const tabs=['GB 1','GB 2','GB 3','GB 4','ETHICAL','GB 5','GB 6','TOTAL'],months=['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'];
 const esc=v=>String(v).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])),num=v=>typeof v==='number'&&Number.isFinite(v)?v:null;
 const amount=v=>num(v)===null?'—':v.toLocaleString('id-ID',{maximumFractionDigits:2});
 const periodLabel=p=>months[Number(p.slice(5))-1]+' '+p.slice(0,4);
 function standard(value){
  if(num(value)!==null)return [value,value];if(typeof value!=='string')return null;
  const text=value.trim().replace(/,/g,'.'),match=text.match(/^([+-]?\d+(?:\.\d+)?)\s*[-–—]\s*([+-]?\d+(?:\.\d+)?)$/);
  if(match){const a=Number(match[1]),b=Number(match[2]);return Number.isFinite(a)&&Number.isFinite(b)&&a<=b?[a,b]:null;}if(/^[+-]?\d+(?:\.\d+)?$/.test(text))return Number.isFinite(Number(text))?[Number(text),Number(text)]:null;return null;
 }
 function data(payload,tab,period){
  if(!/^20\d{2}-(0[1-9]|1[0-2])$/.test(period)||payload.period!==period)throw new Error('Periode DOI tidak sesuai.');
  const index=tabs.indexOf(tab);if(index<0)throw new Error('Bagian DOI tidak dikenal.');const row=payload.data?.[index+25]||[],year=Number(period.slice(0,4)),month=months[Number(period.slice(5))-1],values=[num(row[1]),num(row[2]),num(row[3])],labels=['FY '+(year-1),month+' '+(year-1),month+' '+year];
  return {tab,period,labels,values,standard:standard(row[0]),standardText:row[0]??'',cards:values.map(amount),hasData:values.some(v=>v!==null)};
 }
 function svg(chart){
  if(!chart?.hasData&&!chart?.standard)return '<div class="empty">Data DOI FG belum tersedia untuk bagian dan periode ini.</div>';
  const W=1000,H=520,L=105,R=45,T=75,B=120,ph=H-T-B,pw=W-L-R,all=[...chart.values,...(chart.standard||[])].filter(v=>v!==null),min=Math.min(0,...all),max=Math.max(0,...all),raw=(max-min||1)/5,mag=10**Math.floor(Math.log10(raw)),step=[1,2,2.5,5,10].map(n=>n*mag).find(n=>n>=raw),lo=Math.floor(min/step)*step,hi=Math.max(lo+step,Math.ceil(max/step)*step),colors=['#004586','#ff420e','#579d1c'];
  const y=v=>T+ph*(hi-v)/(hi-lo),pattern='doi-std-'+chart.tab.replace(/[^a-z0-9]/gi,'');
  let out='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '+W+' '+H+'" role="img" font-family="Arial, Helvetica, sans-serif" aria-label="DOI FG '+esc(chart.tab)+' dan rentang STD"><title>DOI FG · '+esc(chart.tab)+'</title><defs><pattern id="'+pattern+'" patternUnits="userSpaceOnUse" width="8" height="8"><path d="M-2 2 L2 -2 M0 8 L8 0 M6 10 L10 6" stroke="#8576bd" stroke-width="1" opacity="0.28"/></pattern></defs><text x="'+L+'" y="28" font-size="18" font-weight="bold">DOI FG · '+esc(chart.tab)+'</text><text x="'+L+'" y="51" font-size="12" fill="#666">DOI TOTAL (KX+MNJ)</text>';
  for(let n=0;n<=5;n++){const v=lo+(hi-lo)*n/5;out+='<line x1="'+L+'" x2="'+(W-R)+'" y1="'+y(v)+'" y2="'+y(v)+'" stroke="#e1e1e8"/><text x="'+(L-12)+'" y="'+(y(v)+4)+'" text-anchor="end" font-size="12" fill="#666">'+esc(amount(v))+'</text>';}
  if(chart.standard){const [low,high]=chart.standard,top=y(high),height=y(low)-top;
   if(high>low)out+='<rect data-std-band="true" x="'+L+'" y="'+top+'" width="'+pw+'" height="'+height+'" fill="url(#'+pattern+')"><title>STD: '+esc(amount(low)+' – '+amount(high))+'</title></rect>';
   for(const value of [...new Set([low,high])])out+='<line data-std-boundary="true" x1="'+L+'" x2="'+(W-R)+'" y1="'+y(value)+'" y2="'+y(value)+'" stroke="#8576bd" stroke-width="1.5" stroke-dasharray="6 4"/>';
  }
  chart.values.forEach((value,i)=>{const center=L+pw*(i+.5)/3;if(value!==null)out+='<rect x="'+(center-30)+'" y="'+Math.min(y(value),y(0))+'" width="60" height="'+Math.max(1,Math.abs(y(value)-y(0)))+'" fill="'+colors[i]+'"><title>'+esc(chart.labels[i])+': '+esc(amount(value))+'</title></rect>';out+='<text x="'+center+'" y="'+(H-B+30)+'" text-anchor="middle" font-size="15">'+chart.labels[i]+'</text>';});
  const range=chart.standard?(chart.standard[0]===chart.standard[1]?amount(chart.standard[0]):amount(chart.standard[0])+' – '+amount(chart.standard[1])):'belum tersedia';
  out+='<rect x="'+L+'" y="'+(H-48)+'" width="28" height="14" fill="url(#'+pattern+')" stroke="#8576bd"/><text x="'+(L+39)+'" y="'+(H-36)+'" font-size="13">STD '+esc(range)+'</text>';
  return out+'</svg>';
 }
 g.DoiComparisonChart={tabs,data,svg,standard,periodLabel};
})(window);
