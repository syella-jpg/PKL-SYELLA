(function(global){
 const endpoint=location.protocol==='file:'?'http://127.0.0.1:8000/api/report.php?endpoint=mtm_appendix_api':new URL('../api/report.php?endpoint=mtm_appendix_api',document.currentScript.src).href;
 global.isMtmAppendix=function(book){
  const sheet=book.Sheets[book.SheetNames[0]],utils=global.XLSX.utils;if(!sheet)return false;
  const rows=utils.sheet_to_json(sheet,{header:1,raw:true,defval:'',range:'A1:AD4'}),text=rows.flat().join(' ');
  return /Budget Spending/i.test(text)&&/\bMTM\b/i.test(text)&&/^(?:Y|FY\s*|TAHUN\s*)?20\d{2}$/i.test(String(sheet.A1?.v||'').trim());
 };
 global.uploadMtmAppendix=async(file,period)=>{
  const body=new FormData();body.append('file',file);body.append('period',period);
  const response=await fetch(endpoint,{method:'POST',body}),result=await response.json();if(!response.ok||!result.success)throw new Error(result.message||'Lampiran MTM gagal disimpan.');return result;
 };
 global.appendMtmWorkbook=function(destination,source,year){
  const utils=global.XLSX.utils,clone=value=>JSON.parse(JSON.stringify(value));
  const range=utils.decode_range(destination['!ref']||'A1');
  const headings=Object.entries(destination).filter(([a,v])=>a[0]!=='!'&&/^LAMPIRAN\s*:\s*MTM\s+20\d{2}$/i.test(String(v.v||'')));
  const found=headings.find(([,v])=>String(v.v).trim().endsWith(String(year)));if(!found)return;
  const start=utils.decode_cell(found[0]).r,next=headings.map(([a])=>utils.decode_cell(a).r).filter(r=>r>start).sort((a,b)=>a-b)[0];
  const boundary=next===undefined?range.e.r+1:next;
  const blockCells=Object.entries(destination).filter(([a,c])=>{
   if(a[0]==='!')return false;const at=utils.decode_cell(a);
   return at.r>start&&at.r<boundary&&(c.f||c.v!==undefined&&c.v!==null&&String(c.v).trim()!=='');
  });
  const tableRows=blockCells.filter(([a,c])=>utils.decode_cell(a).c<2&&/^(?:REVENUE|EXISTING|NEW PRODUCT|TARGET|AKTUAL|ACTUAL)(?:\s|$)/i.test(String(c.v||'').trim())).map(([a])=>utils.decode_cell(a).r);
  const last=tableRows.length?Math.max(...tableRows):Math.max(start,...blockCells.map(([a])=>utils.decode_cell(a).r));
  const insert=Math.min(boundary,last+2);
  const blocks=[];let offset=insert+1;
  for(const name of source.SheetNames){
   const sheet=source.Sheets[name];if(!sheet?.['!ref'])continue;
   const bounds=utils.decode_range(sheet['!ref']);blocks.push({name,sheet,bounds,offset});offset+=bounds.e.r+3;
  }
  if(!blocks.length)return;const count=offset-insert;
  const shiftFormula=(formula,delta,threshold=0)=>formula.replace(/((?:'[^']+'|[A-Za-z_][\w .]*)!)?(\$?[A-Z]{1,3}\$?)(\d+)(?![\w(])/g,(match,prefix,col,row)=>{
   if(prefix&&!/^'?MTM'?!$/i.test(prefix))return match;return (prefix||'')+col+(Number(row)>threshold?Number(row)+delta:row);
  });
  const cells=[];for(const[a,cell]of Object.entries(destination)){
   if(a[0]==='!')continue;const at=utils.decode_cell(a);delete destination[a];if(at.r>=insert)at.r+=count;
   if(cell.f){const shifted=shiftFormula(cell.f,count,insert);if(shifted!==cell.f){cell.f=shifted;delete cell.w;}}cells.push([utils.encode_cell(at),cell]);
  }
  for(const[a,cell]of cells)destination[a]=cell;
  if(destination['!merges'])destination['!merges']=destination['!merges'].map(m=>({s:{...m.s,r:m.s.r>=insert?m.s.r+count:m.s.r},e:{...m.e,r:m.e.r>=insert?m.e.r+count:m.e.r}}));
  if(destination['!rows'])destination['!rows'].splice(insert,0,...Array(count).fill(null));
  const byName=new Map(blocks.map(b=>[b.name,b]));
  for(const block of blocks){
   const percentageColumns=new Set(Object.entries(block.sheet).filter(([a,c])=>a[0]!=='!'&&String(c.v??'').trim()==='%').map(([a])=>utils.decode_cell(a).c));
   const integerColumns=new Set(Object.entries(block.sheet).filter(([a,c])=>a[0]!=='!'&&/^(?:IDR\s*\(000\)|QTY)$/i.test(String(c.v??'').trim())).map(([a])=>utils.decode_cell(a).c));
   for(const[a,original]of Object.entries(block.sheet)){
    if(a[0]==='!')continue;const at=utils.decode_cell(a),cell=clone(original);at.r+=block.offset;
    if(cell.f){
     cell.f=cell.f.replace(/((?:'[^']+'|[A-Za-z_][\w .]*)!)?(\$?[A-Z]{1,3}\$?)(\d+)(?![\w(])/g,(match,prefix,col,row)=>{
      const name=prefix?prefix.slice(0,-1).replace(/^'|'$/g,'').replace(/''/g,"'"):block.name;
      const sourceBlock=byName.get(name);return sourceBlock?(prefix?"'MTM'!":'')+col+(Number(row)+sourceBlock.offset):match;
     });delete cell.w;
    }
    if(integerColumns.has(at.c)&&(cell.t==='n'||cell.f)){cell.z='#,##0';cell.mtmAppendixNumber=true;delete cell.w;}
    if(percentageColumns.has(at.c)&&(cell.t==='n'||cell.f)){cell.z='0.0%';delete cell.w;}
    destination[utils.encode_cell(at)]=cell;
   }
   for(const merge of block.sheet['!merges']||[])(destination['!merges']||(destination['!merges']=[])).push({s:{...merge.s,r:merge.s.r+block.offset},e:{...merge.e,r:merge.e.r+block.offset}});
   if(block.sheet['!rows'])block.sheet['!rows'].forEach((height,r)=>{if(height)(destination['!rows']||(destination['!rows']=[]))[r+block.offset]=clone(height);});
   range.e.c=Math.max(range.e.c,block.bounds.e.c);
  }
  range.e.r+=count;destination['!ref']=utils.encode_range(range);
 };
 // Export division reports as values only, without source sheets or cross-scope formulas.
 global.scopeDivisionReport=function(workbook){
  const access=global.PortalAccess;
  if(!['pharma','hce','food'].includes(access?.username?.()))return workbook;
  const X=global.XLSX,source=workbook.Sheets.LAPORAN;
  if(!source)throw new Error('Sheet LAPORAN tidak tersedia untuk unduhan divisi.');
  const allowed=new Set([access.division(),...access.gbs().map(n=>'GB '+n),...(access.username()==='food'?['BISKUIT','CANDY']:[])]);
  const boundaries=new Set(['CORPORATE','KORPORAT (GB, ETHICAL, IB)','TOTAL (DOMESTIK + EXPORT)','PHARMA','FARMASI','HCE','FOOD','BISKUIT','CANDY','ETHICAL','EKSPOR','IB','INTERNATIONAL BUSINESS','MTM','BIAYA CM',...Array.from({length:6},(_,i)=>'GB '+(i+1))]);
  const range=X.utils.decode_range(source['!ref']||'A1'),target={},selected=[];
  let active=false;
  for(let r=range.s.r;r<=range.e.r;r++){
   const label=String(source[X.utils.encode_cell({r,c:1})]?.v||'').trim().toUpperCase();
   let keep=false;
   if(boundaries.has(label)){active=allowed.has(label);keep=active;}
   else if(/^(?:TOTAL )?(?:EXISTING|NEW PRODUCT|NEW|NP)(?:\b| \()/.test(label))keep=active;
   else {
    const cells=[];for(let c=0;c<=range.e.c;c++)cells.push(source[X.utils.encode_cell({r,c})]);
    // Preserve shared titles, period/year headings and table column headings only.
    const text=cells.filter(cell=>cell&&typeof cell.v==='string').map(cell=>cell.v.trim().toUpperCase());
    const heading=text.some(value=>/^(?:BAGIAN|BUSINESS UNIT|KETERANGAN|REVENUE|REALISASI|TARGET|BUDGET|ACTUAL|AKTUAL|TAHUN|PERIODE|S\/D|YTD|FY|JAN|FEB|MAR|APR|MEI|JUN|JUL|AGU|SEP|OCT|OKT|NOV|DEC|DES|MCM|RATIO|RASIO|ACHIEVEMENT|MTM CONTRIBUTION|UNIT SELL|SELL IN|SELL OUT)(?:\b|\s)/.test(value));
    keep=heading&&cells.every(cell=>!cell||!cell.f&&(typeof cell.v!=='number'||Number.isInteger(cell.v)&&cell.v>=2000&&cell.v<=2155));
   }
   if(keep)selected.push(r);
  }
  selected.forEach((r,next)=>{for(let c=0;c<=range.e.c;c++){
   const cell=source[X.utils.encode_cell({r,c})];if(!cell)continue;
   const clean={...cell};delete clean.f;delete clean.F;delete clean.l;delete clean.c;delete clean.w;
   if(clean.v===undefined){clean.t='s';clean.v='';}
   target[X.utils.encode_cell({r:next,c})]=clean;
  }});
  const rowMap=new Map(selected.map((r,next)=>[r,next]));
  target['!merges']=(source['!merges']||[]).flatMap(merge=>{
   const mapped=[];for(let r=merge.s.r;r<=merge.e.r;r++){if(!rowMap.has(r))return [];mapped.push(rowMap.get(r));}
   if(mapped.some((r,i)=>r!==mapped[0]+i))return [];
   return [{s:{...merge.s,r:mapped[0]},e:{...merge.e,r:mapped[mapped.length-1]}}];
  });
  if(source['!rows'])target['!rows']=selected.map(r=>source['!rows'][r]?{...source['!rows'][r]}:undefined);
  const centeredRows=new Set();
  selected.forEach((r,next)=>{
   const values=[];for(let c=0;c<=range.e.c;c++)values.push(String(source[X.utils.encode_cell({r,c})]?.v??'').trim().toUpperCase());
   if(values.some(v=>['PARAMETER','UNIT BISNIS','BAGIAN','BUSINESS UNIT'].includes(v))){centeredRows.add(next);if(next+1<selected.length)centeredRows.add(next+1);}
   // Older source layouts may omit the group merge definitions altogether.
   if(centeredRows.has(next))for(let c=2;c<range.e.c;c++){
    if(!/^(?:TARGET 20\d{2}|ACH LAST YEAR \(20\d{2}\)|CONTRIBUTION)$/.test(values[c]))continue;
    let end=c;while(end+1<=range.e.c&&!values[end+1])end++;
    if(end>c&&!target['!merges'].some(m=>m.s.r<=next&&m.e.r>=next&&m.s.c<=end&&m.e.c>=c))target['!merges'].push({s:{r:next,c},e:{r:next,c:end}});
   }
  });
  for(const [address,cell]of Object.entries(target))if(!address.startsWith('!')&&centeredRows.has(X.utils.decode_cell(address).r)){
   cell.s={...cell.s,alignment:{...cell.s?.alignment,horizontal:'center',vertical:'center'}};
   cell.divisionHeaderCenter=true;
  }
  target['!ref']=X.utils.encode_range({s:{r:0,c:0},e:{r:Math.max(0,selected.length-1),c:range.e.c}});
  if(source['!cols'])target['!cols']=source['!cols'].map(col=>col?{...col}:col);
  const result=X.utils.book_new();X.utils.book_append_sheet(result,target,'LAPORAN '+access.division());
  return result;
 };
 function writeDivisionStyles(buffer,X,workbook){
  const zip=X.CFB.read(new Uint8Array(buffer),{type:'array'}),entry=X.CFB.find(zip,'content.xml');if(!entry)return buffer;
  const sheet=workbook.Sheets[workbook.SheetNames[0]];
  let xml=new TextDecoder().decode(entry.content),definitions='';const styles=new Map();let row=0;
  xml=xml.replace(/<table:table-row\b[^>]*?(?:\/>|>[\s\S]*?<\/table:table-row>)/g,line=>{
   const r=row;row+=Number(line.match(/table:number-rows-repeated="(\d+)"/)?.[1]||1);let column=0;
   return line.replace(/<table:(?:table-cell|covered-table-cell)\b[^>]*>/g,tag=>{
    const c=column;column+=Number(tag.match(/table:number-columns-repeated="(\d+)"/)?.[1]||1);if(tag.startsWith('<table:covered')||!sheet[X.utils.encode_cell({r,c})]?.divisionHeaderCenter)return tag;
    const parent=tag.match(/table:style-name="([^"]*)"/)?.[1]||'',align=sheet[X.utils.encode_cell({r,c})]?.s?.alignment?.horizontal||'left',key=parent+'|'+align;
    if(!styles.has(key)){const name='DivisionAligned'+styles.size;styles.set(key,name);definitions+='<style:style style:name="'+name+'" style:family="table-cell"'+(parent?' style:parent-style-name="'+parent+'"':'')+'><style:table-cell-properties style:vertical-align="middle"/><style:paragraph-properties fo:text-align="'+align+'"/></style:style>';}
    return tag.replace(/\s+table:style-name="[^"]*"/,'').replace(/\/?>$/,end=>' table:style-name="'+styles.get(key)+'"'+end);
   });
  });
  xml=xml.replace('</office:automatic-styles>',definitions+'</office:automatic-styles>');X.CFB.utils.cfb_add(zip,'content.xml',new TextEncoder().encode(xml));
  return Uint8Array.from(X.CFB.write(zip,{type:'array',fileType:'zip',compression:false})).buffer;
 }
 global.writeMtmOds=function(workbook,options={}){
  workbook=global.scopeDivisionReport(workbook);
  workbook=global.prepareEthicalDownloadLayout?.(workbook)||workbook;
  const X=global.XLSX,buffer=X.write(workbook,{type:'array',bookType:'ods',cellStyles:true});
  if(workbook.SheetNames.length===1&&/^LAPORAN (?:PHARMA|HCE|FOOD)$/.test(workbook.SheetNames[0]))return writeDivisionStyles(buffer,X,workbook);
  const sheet=workbook.Sheets.MTM;if(!sheet)return buffer;
  const selected=new Map(Object.entries(sheet).filter(([a,c])=>a[0]!=='!'&&(c.z==='0.0%'||c.mtmAppendixNumber&&c.z==='#,##0')&&(c.t==='n'||c.f)));
  if(!selected.size)return buffer;
  // SheetJS's ODS writer forces percentages to two decimals. Add a dedicated
  // ODF number style only to the MTM cells explicitly formatted as 0.0%.
  // Also update saved display text for appended IDR/QTY cells.
  const zip=X.CFB.read(new Uint8Array(buffer),{type:'array'}),entry=X.CFB.find(zip,'content.xml');
  if(!entry)throw new Error('Format persen MTM gagal dibuat: content.xml tidak ditemukan.');
  let xml=new TextDecoder().decode(entry.content),styles=new Map(),found=false;
  xml=xml.replace(/<table:table\b[^>]*>[\s\S]*?<\/table:table>/g,table=>{
   if(!/\btable:name="MTM"/.test(table.slice(0,table.indexOf('>')+1)))return table;
   let r=0;
   return table.replace(/<table:table-row\b[^>]*?(?:\/>|>[\s\S]*?<\/table:table-row>)/g,row=>{
    const repeated=Number(row.match(/table:number-rows-repeated="(\d+)"/)?.[1]||1);let c=0;
    const result=row.replace(/<table:(table-cell|covered-table-cell)\b[^>]*?(?:\/>|>[\s\S]*?<\/table:\1>)/g,cellXml=>{
     const tag=cellXml.match(/^<[^>]*>/)[0];
     const count=Number(tag.match(/table:number-columns-repeated="(\d+)"/)?.[1]||1);
     let target=null;for(let rr=r;rr<r+repeated;rr++)for(let cc=c;cc<c+count;cc++){const candidate=selected.get(X.utils.encode_cell({r:rr,c:cc}));if(candidate)target=candidate;}
     c+=count;if(!target)return cellXml;
     found=true;let rewritten=cellXml;
     if(target.z==='0.0%'){
      const parent=tag.match(/table:style-name="([^"]+)"/)?.[1]||'Default',name=parent+'_MTMPercent1';styles.set(name,parent);
      const opening=/table:style-name=/.test(tag)?tag.replace(/table:style-name="[^"]*"/,'table:style-name="'+name+'"'):tag.replace(/(\/?>)$/, ' table:style-name="'+name+'"$1');
      rewritten=cellXml.replace(tag,()=>opening);
     }
     if(typeof target.v==='number'&&Number.isFinite(target.v)){
      const display=X.utils.format_cell({t:'n',v:target.v,z:target.z});
      rewritten=rewritten.replace(/<text:p>[\s\S]*?<\/text:p>/,'<text:p>'+display+'</text:p>');
     }
     return rewritten;
    });
    r+=repeated;return result;
   });
  });
  if(!found)throw new Error('Sel persen MTM tidak ditemukan pada hasil ekspor.');
  const numberStyle='<number:percentage-style style:name="NMTMPercent1"><number:number number:decimal-places="1" number:min-decimal-places="1" number:min-integer-digits="1"/><number:text>%</number:text></number:percentage-style>';
  const cellStyles=Array.from(styles,([name,parent])=>'<style:style style:name="'+name+'" style:family="table-cell" style:parent-style-name="'+parent+'" style:data-style-name="NMTMPercent1"/>').join('');
  xml=xml.replace('</office:automatic-styles>',numberStyle+cellStyles+'</office:automatic-styles>');
  X.CFB.utils.cfb_add(zip,'content.xml',new TextEncoder().encode(xml));
  const output=X.CFB.write(zip,{type:'array',fileType:'zip',compression:options.compression!==false});
  return Uint8Array.from(output).buffer;
 };
 global.saveMtmOds=function(workbook,filename){
  const buffer=global.writeMtmOds(workbook),url=URL.createObjectURL(new Blob([buffer],{type:'application/vnd.oasis.opendocument.spreadsheet'}));
  const link=document.createElement('a');link.href=url;link.download=filename;document.body.append(link);link.click();link.remove();
  setTimeout(()=>URL.revokeObjectURL(url),30000);
 };

 global.replaceMtmAppendices=async(workbook,period)=>{
  const response=await fetch(endpoint+'&'+new URLSearchParams({period})),result=await response.json();if(!response.ok||!result.success)throw new Error(result.message||'Lampiran MTM gagal dimuat.');
  for(const item of result.data||[]){const source=global.XLSX.read(item.base64,{type:'base64',cellStyles:true,cellNF:true});global.appendMtmWorkbook(workbook.Sheets.MTM,source,item.year);}
 };
})(window);
