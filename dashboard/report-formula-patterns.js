/* Complete annual report formula patterns independently of cached API values. */
(function(root){
 const norm=v=>String(v??'').trim().toUpperCase().replace(/[\u2010-\u2015]/g,'-').replace(/\s+/g,' ');
 const months=[['JAN','JANUARI'],['FEB','FEBRUARI'],['MAR','MARET'],['APR','APRIL'],['MEI','MAY'],['JUN','JUNI'],['JUL','JULI'],['AGS','AGU','AUG','AGUSTUS'],['SEP','SEPTEMBER'],['OKT','OCT','OKTOBER'],['NOV','NOP','NOVEMBER'],['DES','DEC','DESEMBER']];
 root.completeReportFormulaPatterns=function(book,period=book.reportPeriod){
  if(!/^20\d{2}-(0[1-9]|1[0-2])$/.test(String(period)))return;
  const X=root.XLSX.utils,month=Number(period.slice(5)),address=(r,c)=>X.encode_cell({r,c});
  const grid=s=>s?.['!ref']?X.sheet_to_json(s,{header:1,defval:'',raw:true}):[];
  const put=(sheet,at,formula,force=false)=>{
   if(!sheet||!formula||/#REF!/.test(formula))return;
   const old=sheet[at];if(old?.f&&!force)return;
   const cell={...(old||{}),f:formula};delete cell.F;delete cell.w;
   if(cell.v===undefined||cell.v===null){cell.t=book.allowEmptyReport?'n':'s';cell.v=book.allowEmptyReport?0:'';}
   sheet[at]=cell;
   const pos=X.decode_cell(at),range=X.decode_range(sheet['!ref']||at);
   if(!sheet['!ref']||pos.r>range.e.r||pos.c>range.e.c){range.e.r=Math.max(range.e.r,pos.r);range.e.c=Math.max(range.e.c,pos.c);sheet['!ref']=X.encode_range(range);}
  };
  const monthly=(name)=>{
   const sheet=book.Sheets[name],rows=grid(sheet),headers=[];
   rows.forEach((row,r)=>{
    const values=row.map(norm),columns=months.map(aliases=>values.findIndex(v=>aliases.includes(v)));
    if(columns.some(c=>c<0))return;
    const ytd=values.findIndex(v=>/^YTD(?: |$)/.test(v));
    const total=values.findIndex(v=>/^(TOTAL|TOTAL FY|FULL YEAR)$/.test(v));
    headers.push({r,columns,ytd:ytd>=0?ytd:name==='IB'?columns[0]-2:columns[0]-1,total});
   });
   headers.forEach((h,i)=>{
    const end=headers[i+1]?.r??rows.length;
    for(let r=h.r+1;r<end;r++){
     const label=norm(rows[r]?.[name==='IB'?2:1]);
     if(!label||/^(NO|PRODUK|PARAMETER|BULAN)$/.test(label))continue;
     if(name==='REVENUE EDP MNJ'&&!/^(EXIST|NP|TOTAL) (?:GB [1-6]|ETH)/.test(label))continue;
     if(name==='UNIT'&&!/^(EXIST|NP|TOTAL|IB)(?: |$)/.test(label))continue;
     if(name==='IB'&&!/^(TARGET|AKTUAL|ACTUAL)(?: |$)/.test(label))continue;
     for(const [col,cols] of [[h.ytd,h.columns.slice(0,month)],[h.total,h.columns]]){
      if(col<0)continue;const refs=cols.map(c=>address(r,c));
      put(sheet,address(r,col),'SUM('+refs[0]+':'+refs[refs.length-1]+')');
     }
     if(name==='IB'&&/^(TARGET|AKTUAL|ACTUAL) TOTAL$/.test(label)&&/IB FM$/.test(norm(rows[r+1]?.[2]))&&/IB FD$/.test(norm(rows[r+2]?.[2])))
      for(const c of h.columns)put(sheet,address(r,c),address(r+1,c)+'+'+address(r+2,c));
     if(name==='UNIT'&&/^TOTAL GB [1-6]$/.test(label)&&/^(EXIST|NP) GB/.test(norm(rows[r-1]?.[1]))&&/^(EXIST|NP) GB/.test(norm(rows[r-2]?.[1])))
      for(const c of h.columns)put(sheet,address(r,c),'SUM('+address(r-2,c)+','+address(r-1,c)+')');
    }
   });
  };
  for(const name of ['UNIT','IB','REVENUE EDP MNJ'])monthly(name);
  const unit=book.Sheets.UNIT,unitRows=grid(unit),unitBlocks=[];
  unitRows.forEach((row,r)=>{
   const match=/^(REVENUE TAHUN|TARGET SELL OUT TAHUN|TARGET SELL IN TAHUN) (20\d{2})(?: \(SELL (OUT|IN)\))?$/.exec(norm(row[0]));
   if(match)unitBlocks.push({r,year:match[2],kind:match[1]==='REVENUE TAHUN'?'actual'+match[3]:'target'+(match[1].includes('SELL IN')?'IN':'OUT')});
  });
  unitBlocks.forEach((block,i)=>{
   const end=unitBlocks[i+1]?.r??unitRows.length;block.ib=unitRows.findIndex((row,r)=>r>block.r&&r<end&&norm(row[1])==='IB');
  });
  for(const block of unitBlocks){
   const sourceKind=block.kind==='actualOUT'?'actualIN':block.kind==='targetIN'?'targetOUT':null;
   const source=unitBlocks.find(candidate=>candidate.year===block.year&&candidate.kind===sourceKind);
   if(!source||block.ib<0||source.ib<0)continue;
   for(let c=2;c<=15;c++){
    if(block.kind==='actualOUT'&&block.year==='2025'&&c===3)continue;
    put(unit,address(block.ib,c),address(source.ib,c));
   }
  }
  const ethical=book.Sheets.ETHICAL;
  if(ethical){
   for(let r=5;r<=16;r++)for(const [to,a,b] of [['E','C','D'],['H','F','G'],['K','I','J']])put(ethical,to+r,'SUM('+a+r+':'+b+r+')');
   for(const [r,last]of [[17,16],[18,month+4]])for(let c=2;c<=10;c++){
    const col=X.encode_col(c);put(ethical,col+r,'SUM('+col+'5:'+col+last+')');
   }
  }
  const mnj=book.Sheets.MNJ,mnjRows=grid(mnj);
  mnjRows.forEach((row,r)=>{
   if(!row.some(v=>/^DISTRIBUTOR CONTRIBUTION MARGIN 20\d{2}$/.test(norm(v))))return;
   for(const offset of [4,5,6,8,9,10,12,13,14]){
    const at=r+offset+1;
    put(mnj,'C'+at,'SUM(E'+at+':'+X.encode_col(month+3)+at+')');put(mnj,'Q'+at,'SUM(E'+at+':P'+at+')');
   }
   for(const base of [9,13])put(mnj,'B'+(r+base+1),'Q'+(r+base));
  });
  const mtm=book.Sheets.MTM,mtmRows=grid(mtm);
  mtmRows.forEach((row,r)=>{
   const label=norm(row[1]),kind=norm(row[3]);
   if(!/^(T\. ?AWAL|T\. ?ROLLING|AKTUAL)$/.test(kind)&&!/^(TARGET|AKTUAL) (TOTAL|KUM)/.test(label))return;
   put(mtm,'C'+(r+1),'SUM(E'+(r+1)+':'+X.encode_col(month+3)+(r+1)+')');
  });
  // Keep MCM tied to Revenue minus actual Cost in the matching annual section.
  const edp=book.Sheets['REVENUE EDP MNJ'],edpRows=grid(edp),sections=new Map();let section='';
  edpRows.forEach((row,r)=>{
   if(/^(?:(?:REVENUE|BIAYA|MCM) TAHUN|TARGET BIAYA|TARGET SELL OUT) 20\d{2}$/.test(norm(row[0])))section=norm(row[0]);
   const label=norm(row[1]).replace(/ ETH$/,' ETHICAL');
   if(/^(EXIST|NP|TOTAL) (GB [1-6]|ETHICAL)$/.test(label))sections.set(section+'|'+label,r);
  });
  for(const [key,r]of sections){
   const m=/^MCM TAHUN (20\d{2})\|(.*)$/.exec(key);if(!m)continue;
   const rev=sections.get('REVENUE TAHUN '+m[1]+'|'+m[2]),cost=sections.get('BIAYA TAHUN '+m[1]+'|'+m[2]);
   if(rev===undefined||cost===undefined)continue;
   for(let c=3;c<15;c++)put(edp,address(r,c),address(rev,c)+'-'+address(cost,c));
  }
  const ib=book.Sheets.IB,ibRows=grid(ib);
  // Convert every RP (000) formula, including periods that have no cached USD value yet.
  const usdHeaders=[],rpHeaders=[];
  ibRows.forEach((row,r)=>{
   if(norm(row[1])==='USD')usdHeaders.push(r);
   if(/^RP ?\(000\)$/.test(norm(row[1])))rpHeaders.push(r);
  });
  for(const rp of rpHeaders){
   const usd=usdHeaders.filter(r=>r<rp).pop();if(usd===undefined)continue;
   const rateRow=rp-1,rate='$C$'+(rateRow+1),end=rpHeaders.find(r=>r>rp)??ibRows.length;
   for(let r=rp+1;r<Math.min(rp+16,end);r++){
    const type=norm(ibRows[r]?.[2]);if(!/^(TARGET|AKTUAL|ACTUAL)(?: |$)/.test(type))continue;
    const from=usd+r-rp;
    for(const c of [3,...Array.from({length:12},(_,i)=>i+5),17]){
     const ref=address(from,c);put(ib,address(r,c),'IF('+rate+'="","",'+ref+'*'+rate+'/1000)');
    }
   }
  }
  // The BOD detail tables have stable semantic labels, even with a finance summary above them.
  const bod=book.Sheets['BOD MNJ'],bodRows=grid(bod);let start=-1;
  const finish=end=>{
   if(start<0)return;const members=new Map();let totalCol=-1;
   for(let r=start+1;r<end;r++){
    const label=norm(bodRows[r]?.[1]);if(label)members.set(label,r);
    const c=bodRows[r].findIndex(v=>/^(TOTAL|TOTAL REALISASI)$/.test(norm(v)));if(c>=15)totalCol=c;
   }
   if(totalCol<0)return;
   for(const [label,r]of members){
    if(/^(GB [1-6](?: |$)|ETHICAL$|EXPORT)/.test(label))put(bod,address(r,totalCol),'SUM(D'+(r+1)+':O'+(r+1)+')');
   }
   const farm=[...members].filter(([label])=>/^GB [1-4](?: |$)/.test(label)).map(([,r])=>r);
   const foodEth=[...members].filter(([label])=>/^GB [56](?: |$)|^ETHICAL$/.test(label)).map(([,r])=>r);
   const farms=members.get('TOT FARMASI')??members.get('TOTAL FARMASI'),local=members.get('TOTAL SALES LOKAL')??members.get('TOTAL SALES'),exportRow=[...members].find(([label])=>/^EXPORT/.test(label))?.[1],grand=members.get('GRAND TOTAL');
   const sum=(r,refs,c)=>{if(r===undefined||!refs.length||refs.some(r=>r===undefined))return;put(bod,address(r,c),refs.map(r=>address(r,c)).join('+'));};
   for(let c=3;c<=Math.max(totalCol,16);c++){
    sum(farms,farm,c);sum(local,[farms,...foodEth],c);sum(grand,[local,exportRow],c);
   }
  };
  bodRows.forEach((row,r)=>{if(row.some(v=>/^(SALES MNJ TH|BIAYA PROMOSI MNJ TH|BIAYA NON PRODUCT)/.test(norm(v)))){finish(r);start=r;}});finish(bodRows.length);
  const promotionRows=new Map();let promotionYear=null;
  bodRows.forEach((row,r)=>{
   const heading=row.map(norm).find(v=>/^BIAYA PROMOSI MNJ TH 20\d{2}$/.test(v));
   if(heading)promotionYear=heading.slice(-4);
   else if(row.some(v=>/^(SALES MNJ TH|BIAYA NON PRODUCT)/.test(norm(v))))promotionYear=null;
   if(promotionYear&&norm(row[1])==='ETHICAL')promotionRows.set(promotionYear,r);
  });
  for(const [key,r]of sections){
   const match=/^(?:BIAYA TAHUN|TARGET BIAYA) (20\d{2})\|TOTAL ETHICAL$/.exec(key);if(!match)continue;
   const from=promotionRows.get(match[1]);if(from===undefined)continue;
   for(let c=3;c<=14;c++)put(edp,address(r,c),"'BOD MNJ'!"+address(from,c));
  }
  const upb=book.Sheets['UPB BJ kx'],upbRows=grid(upb);
  for(let r=0;r<Math.min(upbRows.length,24);r++)if(norm(upbRows[r]?.[8])==='TOTAL')
   for(let c=11;c<=22;c++)put(upb,address(r,c),'SUM('+address(r-3,c)+':'+address(r-1,c)+')');
 };
 if(typeof module==='object'&&module.exports)module.exports={completeReportFormulaPatterns:root.completeReportFormulaPatterns};
})(typeof window!=='undefined'?window:globalThis);
