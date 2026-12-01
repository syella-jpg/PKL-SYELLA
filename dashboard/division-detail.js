/* Read-only GB detail shared by division dashboards. Workbooks are loaded on demand. */
(function(g){
 'use strict';
 const norm=v=>String(v??'').trim().toUpperCase().replace(/\s+/g,' '),esc=v=>String(v).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const groups={PHARMA:['GB 1','GB 4'],FARMASI:['GB 1','GB 4'],HCE:['GB 2','GB 3'],FOOD:['GB 5','GB 6']};
 const configs={
  mcm:{title:'MCM KONIMEX (SELLING OUT)',columns:[3,5,6,7,8,9],labels:['Actual YTD tahun lalu','Target YTD','Achievement YTD','% Achievement YTD','% Achievement FY','Growth YTD'],percent:[3,4,5]},
  sellingIn:{title:'REVENUE KONIMEX (SELLING IN)',columns:[5,7,8,9,10],labels:['Actual YTD tahun lalu','Target YTD','Achievement YTD','% Achievement FY','Growth YTD'],percent:[3,4]},
  unitOut:{title:'REVENUE KONIMEX (UNIT) – SELL OUT',columns:[3,5,6,7,8,9],labels:['Actual YTD tahun lalu','Target YTD','Achievement YTD','% Achievement YTD','% Achievement FY','Growth YTD'],percent:[3,4,5]},
  unitIn:{title:'REVENUE KONIMEX (UNIT) – SELL IN',columns:[3,5,6,7,8,9],labels:['Actual YTD tahun lalu','Target YTD','Achievement YTD','% Achievement YTD','% Achievement FY','Growth YTD'],percent:[3,4,5]},
  biaya:{title:'RATIO BIAYA (BIAYA VS SELLING IN)',columns:[3,5,4,6,7,8,9,10,11],labels:['Actual BI Promosi YTD tahun lalu','Anggaran FY','Actual BI Promosi YTD','Ratio FY tahun lalu','Ratio YTD tahun lalu','Ratio YTD','Target Ratio','% Achievement','Growth YTD'],percent:[3,4,5,6,7,8]},
  rupiahRatio:{title:'RATIO SELL OUT VS SELL IN (RUPIAH)',columns:[2,3,4,5,6,7,8,9,10,11],labels:['Sell Out YTD tahun lalu','Sell Out YTD','Growth Sell Out','Sell In YTD tahun lalu','Sell In YTD','Growth Sell In','Ratio YTD tahun lalu','Ratio YTD','Growth Ratio','Target Ratio'],percent:[2,5,6,7,8,9]},
  unitRatio:{title:'RATIO SELL OUT VS SELL IN (UNIT)',columns:[2,3,4,5,6,7,8,9,10],labels:['Sell Out YTD tahun lalu','Sell Out YTD','Growth Sell Out','Sell In YTD tahun lalu','Sell In YTD','Growth Sell In','Ratio YTD tahun lalu','Ratio YTD','Growth Ratio'],percent:[2,5,6,7,8]},
  mtm:{title:'MTM CONTRIBUTION',columns:[2,3,4,5,6,7],labels:['Revenue FY tahun lalu','Revenue YTD','Growth Revenue','Budget Spending FY tahun lalu','Budget Spending YTD','Growth Budget Spending'],percent:[0,1,2,3,4,5]},
  achievement:{title:'ACHIEVEMENT & GROWTH SELL OUT & SELL IN',columns:[2,3,4,5,6,7,8,9],labels:['% Ach Sell Out RP','Growth Sell Out RP','% Ach Sell Out UNIT','Growth Sell Out UNIT','% Ach Sell In RP','Growth Sell In RP','% Ach Sell In UNIT','Growth Sell In UNIT'],percent:[0,1,2,3,4,5,6,7]}
 };
 function read(sheet,key,label){
  const config=configs[key];if(!config||!sheet)throw new Error('Sumber detail belum tersedia.');
  const X=g.XLSX.utils,rows=X.sheet_to_json(sheet,{header:1,defval:'',raw:true,range:{s:{r:0,c:0},e:X.decode_range(sheet['!ref']||'A1').e}}),start=rows.findIndex(r=>norm(r[0]).startsWith(config.title));
  if(start<0)throw new Error('Tabel detail belum tersedia.');
  let row;for(let i=start+3;i<rows.length;i++){
   if(norm(rows[i][0])&&!/^\d+$/.test(norm(rows[i][0])))break;
   if(norm(rows[i][1])===norm(label)||(label==='GB 5'&&norm(rows[i][1])==='BISKUIT')||(label==='GB 6'&&norm(rows[i][1])==='CANDY')){row=rows[i];break;}
  }
  if(!row)throw new Error('Data '+label+' belum tersedia.');
  return {config,values:config.columns.map(c=>typeof row[c]==='number'&&Number.isFinite(row[c])?row[c]:null)};
 }
 const format=(v,percent)=>v===null?'—':(percent?v*100:v).toLocaleString('id-ID',{maximumFractionDigits:percent?2:0})+(percent?'%':'');
 function plot(sheet,key,label,period){
  const {config,values}=read(sheet,key,label);
  if(values.every(v=>v===null))throw new Error('Data '+label+' belum tersedia untuk periode ini.');
  if(key==='mtm')return g.mtmChartSvg({values},period,label);
  const year=Number(period.slice(0,4)),month=['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'][Number(period.slice(5,7))-1];
  const ratio=key==='unitRatio'||key==='rupiahRatio',contribution=key==='mtm',allPercent=key==='achievement';
  const indexes=allPercent?[0,2,4,6]:ratio?[0,1,3,4]:contribution?[0,1,3,4]:[0,1,2];
  const colors=allPercent?['#004586','#ff420e','#ffd320','#579d1c']:indexes.length===4?['#004586','#ff420e','#ffd320','#579d1c']:['#ff420e','#ffd320','#579d1c'];
  const series=indexes.map((i,n)=>({value:values[i],name:config.labels[i].replace('tahun lalu',String(year-1))+' · YTD '+month,percent:config.percent.includes(i),color:colors[n]}));
  const numbers=series.map(s=>s.value).filter(v=>v!==null),min=Math.min(0,...numbers),max=Math.max(0,...numbers),raw=(max-min||1)/4,magnitude=10**Math.floor(Math.log10(raw)),step=[1,2,2.5,5,10].map(n=>n*magnitude).find(n=>n>=raw),lo=Math.floor(min/step)*step,hi=Math.max(lo+step,Math.ceil(max/step)*step);
  const W=800,H=470,L=90,R=30,T=65,B=125,pw=W-L-R,ph=H-T-B,y=v=>T+ph*(hi-v)/(hi-lo),percent=allPercent;
  const axis=v=>format(v,percent);
  let svg='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '+W+' '+H+'" role="img" font-family="Arial, Helvetica, sans-serif" aria-label="'+esc(label+' · '+period)+'"><title>'+esc(label+' · '+period)+'</title>';
  for(let v=lo;v<=hi+step/100;v+=step)svg+='<line x1="'+L+'" x2="'+(W-R)+'" y1="'+y(v)+'" y2="'+y(v)+'" stroke="#ddd"/><text x="'+(L-10)+'" y="'+(y(v)+4)+'" text-anchor="end" font-size="11">'+esc(axis(v))+'</text>';
  series.forEach((item,n)=>{
   const group=allPercent?n%2:indexes.length===3?(n===0?0:1):n%2;
   const within=allPercent?Math.floor(n/2):indexes.length===3?(n===0?0:n-1):Math.floor(n/2);
   const x=L+pw*(group?.64:.12)+within*36;
   if(item.value!==null)svg+='<rect x="'+x+'" y="'+Math.min(y(item.value),y(0))+'" width="32" height="'+Math.max(1,Math.abs(y(item.value)-y(0)))+'" fill="'+item.color+'"><title>'+esc(item.name)+': '+esc(format(item.value,item.percent))+'</title></rect>';
   const lx=L+(n%2)*340,ly=H-46+Math.floor(n/2)*25;
   svg+='<rect x="'+lx+'" y="'+(ly-10)+'" width="10" height="10" rx="2" fill="'+item.color+'"/><text x="'+(lx+18)+'" y="'+ly+'" font-size="11" fill="#333">'+esc(item.name)+(item.value===null?' — belum tersedia':'')+'</text>';
  });
  const yearLabels=allPercent?[String(year),String(year)]:[String(year-1),String(year)];
  yearLabels.forEach((text,i)=>{svg+='<text x="'+(L+pw*(i?.64:.12)+34)+'" y="'+(H-B+25)+'" text-anchor="middle" font-size="13">'+text+'</text>';});
  if(!ratio&&!contribution&&!allPercent){
   const achievement=values[3],growth=values[values.length-1];
   svg+='<text x="'+(L+pw*.64+52)+'" y="27" text-anchor="middle" font-size="11" font-weight="bold">Ach '+esc(format(achievement,true))+'</text><text x="'+(L+pw*.64+52)+'" y="44" text-anchor="middle" font-size="11" font-weight="bold">Growth '+esc(format(growth,true))+'</text>';
  }
  return svg+'</svg>';
 }
 const primaryBooks=new Map(),primaryTokens=new WeakMap();let primaryRevision='';
 async function renderPrimary({key,period,chart,context}){
  const label=g.PortalAccess?.gbLabel?.();if(!label)return false;
  let revision='';try{revision=localStorage.getItem('konimex_report_revision')||'';}catch{}if(revision!==primaryRevision){primaryBooks.clear();primaryRevision=revision;}
  const request=(primaryTokens.get(chart)||0)+1;primaryTokens.set(chart,request);
  chart.innerHTML='<div class="empty">Memuat grafik '+esc(label)+'…</div>';
  try{
   if(!primaryBooks.has(period)){if(primaryBooks.size>=2)primaryBooks.delete(primaryBooks.keys().next().value);primaryBooks.set(period,g.loadCorporateReportBuffer(period).then(bytes=>g.XLSX.read(bytes,{type:'array'})).catch(error=>{primaryBooks.delete(period);throw error;}));}
   const book=await primaryBooks.get(period);if(primaryTokens.get(chart)!==request||(context&&context().period!==period))return true;
   chart.innerHTML='<h3>'+esc(label)+'</h3>'+plot(book.Sheets.LAPORAN,key,label,period);g.ChartHover?.attach(chart);
  }catch(error){if(primaryTokens.get(chart)===request&&(!context||context().period===period))chart.innerHTML='<div class="empty">'+esc(error.message||'Grafik GB belum tersedia.')+'</div>';}
  return true;
 }
 function setup({key,context,title}){
  if(g.PortalAccess?.gbLabel?.())return {sync(){}};
  const chart=document.getElementById('chart'),actions=document.querySelector('.chart-actions')||document.querySelector('.chart-tools');if(!chart||!actions||!g.RevenueSoDetail)return {sync(){}};
  const button=document.createElement('button');button.type='button';button.className='chart-download';button.hidden=true;button.textContent='Lihat Detail';actions.prepend(button);
  const container=document.createElement('section');container.id='divisionDetail';container.hidden=true;container.setAttribute('aria-label','Detail per GB');chart.after(container);
  const books=new Map();
  return g.RevenueSoDetail.setup({button,container,context,title,groupFor:tab=>groups[norm(tab)],loadWorkbook:period=>{
   if(!books.has(period)){if(books.size>=2)books.delete(books.keys().next().value);books.set(period,g.loadCorporateReportBuffer(period).then(bytes=>g.XLSX.read(bytes,{type:'array'})).catch(e=>{books.delete(period);throw e;}));}return books.get(period);
  },chartSvg:(sheet,label,period)=>plot(sheet,key,label,period)});
 }
 g.DivisionDetail={setup,read,plot,renderPrimary,groupsFor:tab=>[...(groups[norm(tab)]||[])],configs};
})(window);
