/* RATIO UPB is derived from existing report sheets; it has no upload/database of its own. */
(function(global){
 'use strict';
 const norm=v=>String(v??'').toUpperCase().replace(/[.–—]/g,' ').replace(/\s*\/\s*/g,'/').replace(/\s+/g,' ').trim();
 global.buildRatioUpbSheet=function(book,period){
  if(!/^20\d{2}-(0[1-9]|1[0-2])$/.test(period))throw new Error('Periode RATIO UPB tidak valid.');
  const X=global.XLSX.utils,s={},year=+period.slice(0,4),month=+period.slice(5),months=['JANUARY','FEBRUARY','MARCH','APRIL','MAY','JUNE','JULY','AUGUST','SEPTEMBER','OCTOBER','NOVEMBER','DECEMBER'];
  const put=(a,v,f,z)=>{s[a]={t:typeof v==='number'?'n':'s',v:v??'',...(f?{f}:{}),...(z?{z}:{})};};
  const number=a=>{const cell=s[a.replace(/\$/g,'')];return typeof cell?.v==='number'?cell.v:null;};
  const total=(a,refs,f)=>{const values=refs.map(number);put(a,values.some(v=>v!==null)?values.reduce((sum,v)=>sum+(v??0),0):'',f||refs.join('+'),'#,##0');};
  const named=n=>book.SheetNames.find(name=>norm(name)===norm(n));
  const source=(dest,name,address,scale=1)=>{const sheetName=named(name),cell=sheetName?book.Sheets[sheetName]?.[address]:null;put(dest,typeof cell?.v==='number'?cell.v*scale:'',sheetName?"'"+sheetName.replace(/'/g,"''")+"'!"+address+(scale===1?'':'*'+scale):null,'#,##0');};
  put('G1','RASIO UPB');put('G2','YTD '+months[month-1]+' '+year);
  put('A2','BAGIAN');put('B2','UPB '+s.G2.v+' - RP','CONCATENATE("UPB ",G2," - RP")');
  ['BAHAN BAKU','EMBALLAGE','WIP','BJ'].forEach((v,i)=>put(X.encode_cell({r:2,c:i+1}),v));
  const departments=['Prod. Food 1','Prod. Food 2','Pre Process','Prod. Farmasi 1/ Eff','Prod. Farmasi 1A','Prod. Farmasi 1B','Prod. Farmasi 2','Prod. Natpro','Prod. Ekstraksi','Logistik','Supply Planning Food','Supply Planning Fm'];
  departments.forEach((v,i)=>put('A'+(i+4),v));
  const aliases=departments.map(v=>[norm(v)]);aliases[2]=['PRE PROSES FOOD 1','PRE PROSES FOOD 2','PRE PROCESS FOOD 1','PRE PROCESS FOOD 2','PRE PROCESS'];
  const nonName=named('UPB non BJ'),non=nonName?book.Sheets[nonName]:null;
  const grid=sheet=>sheet?.['!ref']?X.sheet_to_json(sheet,{header:1,defval:'',raw:true,range:{s:{r:0,c:0},e:X.decode_range(sheet['!ref']).e}}):[];
  const rows=grid(non);
  for(const [kind,col]of [['BAHAN BAKU','B'],['BAHAN KEMAS','C'],['WIP','D']]){
   const title=new RegExp('^(?:UPB '+kind+'|RUSAK PRODUKSI '+(kind==='BAHAN KEMAS'?'EMBALLAGE':kind)+') (?:TAHUN )?'+year+'(?: |$)');
   const top=rows.findIndex(row=>row.some(v=>title.test(norm(v))));if(top<0)continue;
   let end=rows.length,header=-1,labelCol=-1,valueCol=-1;
   for(let r=top+1;r<rows.length;r++){
    if(rows[r].some(v=>/^(?:UPB (?:BAHAN BAKU|BAHAN KEMAS|WIP)|RUSAK PRODUKSI (?:BAHAN BAKU|EMBALLAGE|WIP)) (?:TAHUN )?20\d{2}(?: |$)/.test(norm(v)))){end=r;break;}
    const lc=rows[r].findIndex(v=>norm(v)==='BAGIAN');if(lc>=0){header=r;labelCol=lc;valueCol=rows[r].findIndex(v=>/^YTD(?: |$)/.test(norm(v)));}
   }
   if(header<0||valueCol<0)continue;
   aliases.forEach((labels,i)=>{
    const refs=[];let value=0,hasValue=false;
    for(let r=header+1;r<end;r++)if(labels.includes(norm(rows[r][labelCol]))){const a=X.encode_cell({r,c:valueCol});refs.push("'"+nonName.replace(/'/g,"''")+"'!"+a);if(typeof non[a]?.v==='number'){value+=non[a].v;hasValue=true;}}
    if(refs.length)put(col+(i+4),hasValue?value:'',refs.join('+'),'#,##0');
   });
  }
  for(const col of ['B','C','D']){
   total(col+'16',Array.from({length:12},(_,i)=>col+(i+4)),'SUM('+col+'4:'+col+'15)');
   total(col+'17',Array.from({length:6},(_,i)=>col+(i+7)),'SUM('+col+'7:'+col+'12)');
   total(col+'18',[col+'4',col+'5']);total(col+'19',[col+'13'],col+'13');total(col+'20',[col+'15',col+'14']);
  }
  ['TOTAL','TOTAL FARMA','TOTAL FOOD','Logistik','TOTAL SP'].forEach((v,i)=>put('A'+(16+i),v));
  const bjName=named('UPB BJ kx'),bj=bjName?book.Sheets[bjName]:null,bjRows=grid(bj);
  let top=bjRows.findIndex(row=>row.some(v=>new RegExp('^UPB BJ KONIMEX TH '+year+'(?: |$)').test(norm(v)))),end=bjRows.length,firstMonth=-1;
  if(top>=0){for(let r=top+1;r<bjRows.length;r++)if(bjRows[r].some(v=>/^UPB BJ KONIMEX TH 20\d{2}(?: |$)/.test(norm(v)))){end=r;break;}
   for(let r=top;r<Math.min(top+4,end);r++){const c=bjRows[r].findIndex(v=>['JAN','JANUARI'].includes(norm(v)));if(c>=0)firstMonth=c;}
  }
  const bjRef=label=>{for(let r=top+1;top>=0&&r<end;r++){const c=bjRows[r].findIndex(v=>norm(v).replace(/\s/g,'')==='TOTAL'+label);if(c<0)continue;for(let k=c+1;k<(firstMonth>=0?firstMonth:c+3);k++){const a=X.encode_cell({r,c:k});if(typeof bj[a]?.v==='number'||bj[a]?.f)return a;}}return null;};
  const fm=bjRef('FARMASI');if(fm)source('E17',bjName,fm,1000);
  const foods=['SOBISCO','CANDY'].map(bjRef).filter(Boolean);if(foods.length){let value=0,valid=false;const refs=foods.map(a=>{if(typeof bj[a]?.v==='number'){value+=bj[a].v*1000;valid=true;}return "'"+bjName.replace(/'/g,"''")+"'!"+a+'*1000';});put('E18',valid?value:'',refs.join('+'),'#,##0');}
  total('E16',['E17','E18']);
  put('A22','SELL IN '+s.G2.v+' (RP)','CONCATENATE("SELL IN ",G2," (RP)")');
  put('A23','FM (GB 1 s/d GB 4 + ETH + EKSTRAKSI SOLONAT + IB FM)');put('A24','FD (GB 5 + GB 6 + IB FD)');put('A25','TOTAL SELL IN');
  source('B23','BOD KX SELL IN','C22');source('B24','BOD KX SELL IN','C23');total('B25',['B24','B23']);
  ['BB BK','WIP','BJ'].forEach((v,i)=>put(X.encode_cell({r:2,c:7+i}),v));
  const right=['Prod. Food 1','Prod. Food 2','Pre Process Food 1','Pre Process Food 2','Pre Process Food','PLANT FOOD','Prod. Farmasi 1/ Eff','Prod. Farmasi 1A','Prod. Farmasi 1B','Prod. Farmasi 2','Prod. Natpro','Prod. Ekstraksi','PLANT FARMA','Supply Planning Food','Supply Planning Fm','SUPPLY PLANNING MGR, HMC','Logistics Mgr / Officer','SCM Manager','DP','GM QPR','TARGET'];
  right.forEach((v,i)=>put('G'+(i+4),v));
  const divide=(dest,numerator,denominator)=>{const n=number(numerator),d=number(denominator);put(dest,n!==null&&d!==null&&d!==0?n/d:'','IFERROR('+numerator+'/'+denominator+',"")','0.00%');};
  [[4,4,24],[5,5,24],[6,6,24],[7,6,24],[8,6,24],[9,18,24],[10,7,23],[11,8,23],[12,9,23],[13,10,23],[14,11,23],[15,12,23],[16,17,23],[17,18,24],[18,17,23],[23,16,25]].forEach(([r,n,d])=>divide('I'+r,'D'+n,'$B$'+d));
  [[9,18,24],[16,17,23],[17,18,24],[18,17,23],[19,16,25],[20,16,25],[21,16,25],[22,16,25],[23,16,25]].forEach(([r,n,d])=>divide('J'+r,'E'+n,'B'+d));
  for(const [row,totalRow,denomRow]of [[9,18,24],[16,17,23],[17,14,24],[18,15,23],[19,20,25],[20,13,25],[21,16,25],[23,16,25]]){
   const b=number('B'+totalRow),c=number('C'+totalRow),den=number('B'+denomRow);
   put('H'+row,(b!==null||c!==null)&&den!==null&&den!==0?((b??0)+(c??0))/den:'','IFERROR(SUM(B'+totalRow+':C'+totalRow+')/B'+denomRow+',"")','0.00%');
  }
  put('H24',.008,null,'0.00%');put('I24',.0005,null,'0.00%');put('J24',.0015,null,'0.00%');total('H25',['H24','I24','J24'],'SUM(H24:J24)');s.H25.z='0.00%';
  s['!merges']=['A2:A3','B2:E2','A22:B22','H25:J25'].map(X.decode_range);s['!ref']='A1:J25';
  s['!cols']=[{wch:28},{wch:17},{wch:17},{wch:17},{wch:18},{wch:3},{wch:28},{wch:15},{wch:12},{wch:12}];s['!rows']=Array.from({length:25},()=>({hpt:23}));s['!rows'][22]={hpt:38};s['!rows'][23]={hpt:32};
  const cellStyle=(fill='FFFFFF',bold=false)=>({font:{name:'Arial',sz:10,bold},fill:{fgColor:{rgb:fill},patternType:'solid'},border:Object.fromEntries(['top','bottom','left','right'].map(side=>[side,{style:'thin',color:{rgb:'000000'}}])),alignment:{vertical:'center',wrapText:true}});
  for(const range of ['A2:E20','A22:B25','G3:J24']){
   const box=X.decode_range(range);for(let r=box.s.r;r<=box.e.r;r++)for(let c=box.s.c;c<=box.e.c;c++){
    const a=X.encode_cell({r,c});if(!s[a])put(a,'');let grey=(c===4&&r>=3&&r<=14)||(c===4&&r>=18&&r<=19)||(c>=7&&r>=3&&r<=22&&!s[a].f);
    s[a].s=cellStyle(grey?'E2E2E2':c<2&&r>=21?'FCE4C4':'FFFFFF',r===2||r===23||c===0&&r>=15||c===6&&[8,15].includes(r));
   }
  }
  s.G1.s={font:{name:'Arial',sz:10,bold:true,color:{rgb:'C00000'}}};s.G2.s={font:{name:'Arial',sz:10,bold:true,color:{rgb:'008040'}}};
  for(const a of ['A2','B2','B3','C3','D3','E3','H3','I3','J3']){s[a].s.font.bold=true;s[a].s.alignment.horizontal='center';}
  book.Sheets['RATIO UPB']=s;if(!book.SheetNames.includes('RATIO UPB'))book.SheetNames.push('RATIO UPB');book.ratioUpbPeriod=period;
 };
})(typeof window==='undefined'?globalThis:window);
/* Preserve this sheet's table layout and OpenFormula references in ODS output. */
(function(global){
 'use strict';
 const xml=value=>String(value).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
 global.preserveRatioUpbOds=function(book,zip){
  const sheet=book.Sheets['RATIO UPB'],X=global.XLSX;if(!sheet||!book.ratioUpbPeriod)return;
  const entry=X.CFB.find(zip,'content.xml');if(!entry)return;
  let content=new TextDecoder().decode(entry.content);
  const styles=new Map();
  const styleFor=cell=>{
   const fill=cell?.s?.fill?.fgColor?.rgb||'FFFFFF',bold=!!cell?.s?.font?.bold,border=!!cell?.s?.border,color=cell?.s?.font?.color?.rgb||'000000',center=cell?.s?.alignment?.horizontal==='center',percent=cell?.z==='0.00%',integer=cell?.z==='#,##0';
   const key=JSON.stringify([fill,bold,border,color,center,percent,integer]);if(!styles.has(key))styles.set(key,{id:'RUPBCell'+styles.size,fill,bold,border,color,center,percent,integer});return styles.get(key).id;
  };
  let table='<table:table table:name="RATIO UPB">';
  for(let col=0;col<10;col++)table+='<table:table-column table:style-name="RUPBCol'+col+'"/>';
  for(let row=0;row<25;row++){
   table+='<table:table-row table:style-name="RUPBRow'+(sheet['!rows']?.[row]?.hpt||23)+'">';
   for(let col=0;col<10;col++){
    const cell=sheet[X.utils.encode_cell({r:row,c:col})]||{v:''},merge=(sheet['!merges']||[]).find(m=>row>=m.s.r&&row<=m.e.r&&col>=m.s.c&&col<=m.e.c);
    if(merge&&(row!==merge.s.r||col!==merge.s.c)){table+='<table:covered-table-cell/>';continue;}
    const numeric=typeof cell.v==='number',formula=cell.f&&global.toReportOpenFormula?global.toReportOpenFormula(cell.f):null;
    table+='<table:table-cell table:style-name="'+styleFor(cell)+'"'+(merge?' table:number-columns-spanned="'+(merge.e.c-merge.s.c+1)+'" table:number-rows-spanned="'+(merge.e.r-merge.s.r+1)+'"':'')+(formula?' table:formula="'+xml(formula)+'"':'')+(numeric?' office:value-type="'+(cell.z==='0.00%'?'percentage':'float')+'" office:value="'+cell.v+'"':' office:value-type="string"')+'><text:p>'+xml(numeric&&cell.z==='0.00%'?(cell.v*100).toFixed(2)+'%':cell.v??'')+'</text:p></table:table-cell>';
   }
   table+='</table:table-row>';
  }
  table+='</table:table>';
  const definitions='<number:number-style style:name="RUPBInteger"><number:number number:decimal-places="0" number:min-integer-digits="1" number:grouping="true"/></number:number-style><number:percentage-style style:name="RUPBPercent"><number:number number:decimal-places="2" number:min-decimal-places="2" number:min-integer-digits="1"/><number:text>%</number:text></number:percentage-style>'+
   Array.from(styles.values(),s=>'<style:style style:name="'+s.id+'" style:family="table-cell"'+(s.percent?' style:data-style-name="RUPBPercent"':s.integer?' style:data-style-name="RUPBInteger"':'')+'><style:table-cell-properties fo:background-color="#'+s.fill+'" fo:wrap-option="wrap" style:vertical-align="middle"'+(s.border?' fo:border="0.5pt solid #000000"':'')+'/><style:paragraph-properties fo:text-align="'+(s.center?'center':'start')+'"/><style:text-properties fo:color="#'+s.color+'" fo:font-family="Arial" fo:font-size="10pt" fo:font-weight="'+(s.bold?'bold':'normal')+'"/></style:style>').join('')+
   sheet['!cols'].map((col,i)=>'<style:style style:name="RUPBCol'+i+'" style:family="table-column"><style:table-column-properties style:column-width="'+(col.wch*.19).toFixed(2)+'cm"/></style:style>').join('')+
   [...new Set(sheet['!rows'].map(row=>row.hpt))].map(height=>'<style:style style:name="RUPBRow'+height+'" style:family="table-row"><style:table-row-properties style:row-height="'+height+'pt" style:use-optimal-row-height="true"/></style:style>').join('');
  content=content.replace('</office:automatic-styles>',definitions+'</office:automatic-styles>');
  content=content.replace(/<table:table\b[^>]*>[\s\S]*?<\/table:table>/g,current=>/\btable:name="RATIO UPB"/.test(current.slice(0,current.indexOf('>')+1))?table:current);
  X.CFB.utils.cfb_add(zip,'content.xml',new TextEncoder().encode(content));
 };
})(typeof window==='undefined'?globalThis:window);
