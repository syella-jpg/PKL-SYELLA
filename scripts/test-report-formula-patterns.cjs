// Synthetic grids only. No user workbook, database, network, or browser access.
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm');
const X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const w={XLSX:X};const ctx={window:w,document:{},location:{protocol:'file:',hostname:''},URL,URLSearchParams,atob,TextEncoder,TextDecoder,Uint8Array};
vm.createContext(ctx);
for(const file of ['ods-formula-references.js','report-formula-patterns.js','report-templates.js'])vm.runInContext(fs.readFileSync('dashboard/'+file,'utf8'),ctx);
const months=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
const header=(first,total)=>{const a=Array(total+1).fill('');a[1]='PRODUK';a[first-1]='YTD';months.forEach((m,i)=>a[first+i]=m);a[total]='TOTAL';return a;};
for(const year of [2026,2027,2028])for(const month of [1,10,12]){
 const book={reportPeriod:`${year}-${String(month).padStart(2,'0')}`,SheetNames:[],Sheets:{}};
 const add=(name,rows)=>{const sheet=X.utils.aoa_to_sheet(rows);book.SheetNames.push(name);book.Sheets[name]=sheet;return sheet;};
 const unit=add('UNIT',[[`TARGET SELL OUT TAHUN ${year}`],header(3,15),['','EXIST GB 1'],['','NP GB 1'],['','TOTAL GB 1']]);
 const ethical=add('ETHICAL',Array.from({length:18},()=>[]));ethical.C5={t:'n',v:123,z:'#,##0'};
 const mn=add('MNJ',[[null,`DISTRIBUTOR CONTRIBUTION MARGIN ${year}`],...Array.from({length:15},()=>[]),[],[],[null,`DISTRIBUTOR CONTRIBUTION MARGIN ${year-1}`],...Array.from({length:15},()=>[])]);
 const mt=add('MTM',[[],[],[],['','TARGET TOTAL',null,'T. Awal'],['','TARGET KUM',null,'T. Rolling'],['','AKTUAL KUM',null,'Aktual']]);
 const edpRows=[];
 for(const y of [year,year-1])for(const kind of ['REVENUE','BIAYA','MCM'])edpRows.push([`${kind} TAHUN ${y}`],header(3,15),['','EXIST GB 1'],['','NP GB 1'],['','TOTAL GB 1'],['','TOTAL ETHICAL']);
 const edp=add('REVENUE EDP MNJ',edpRows);
 const ibRows=Array.from({length:75},()=>[]);
 for(const top of [2,40]){
  ibRows[top]=header(5,17);ibRows[top][1]='USD';
  for(const [off,label]of [[1,'TARGET TOTAL'],[2,'AKTUAL'],[4,'TARGET TOTAL'],[5,'TARGET IB FM'],[6,'TARGET IB FD'],[7,'AKTUAL TOTAL'],[8,'AKTUAL IB FM'],[9,'AKTUAL IB FD'],[10,'TARGET TOTAL'],[11,'TARGET IB FM'],[12,'TARGET IB FD'],[13,'AKTUAL TOTAL'],[14,'AKTUAL IB FM'],[15,'AKTUAL IB FD']]){
   ibRows[top+off][2]=label;
  }
  ibRows[top+18]=header(5,17);ibRows[top+18][1]='RP (000)';
  for(let off=1;off<=15;off++)ibRows[top+18+off][2]=ibRows[top+off][2];
 }
 const ib=add('IB',ibRows);
 const bodRows=[];
 for(const y of [year,year-1])for(const section of ['SALES MNJ TH','BIAYA PROMOSI MNJ TH']){
  const h=header(3,15);h[16]='TARGET';bodRows.push(['',section+' '+y],h,...['GB 1','GB 2','GB 3','GB 4','TOT FARMASI','GB 5 (SOBISCO)','GB 6 (CANDY)','ETHICAL','TOTAL SALES LOKAL','EXPORT (IDR)','GRAND TOTAL'].map(label=>['',label]));
 }
 const bod=add('BOD MNJ',bodRows),upb=add('UPB BJ kx',[[],[],[],[],[],[],[],[],[],[],['','','','','','','','','TOTAL FARMASI'],['','','','','','','','','TOTAL SOBISCO'],['','','','','','','','','TOTAL CANDY'],['','','','','','','','','TOTAL']]);
 const sentinel={t:'n',v:42,f:'SUM(D3:D3)',z:'#,##0'};unit.C3={...sentinel};
 w.completeReportFormulaPatterns(book);
 assert.deepEqual(unit.C3,sentinel);assert.equal(unit.C4.f,`SUM(D4:${X.utils.encode_col(month+2)}4)`);assert.equal(unit.P4.f,'SUM(D4:O4)');assert.equal(unit.D5.f,'SUM(D3,D4)');
 assert.equal(ethical.K5.f,'SUM(I5:J5)');assert.equal(ethical.C18.f,`SUM(C5:C${month+4})`);assert.equal(ethical.C17.f,'SUM(C5:C16)');assert.equal(ethical.C5.v,123);
 assert.equal(mn.Q23.f,'SUM(E23:P23)');assert.equal(mn.B28.f,'Q27');assert.equal(mt.C4.f,`SUM(E4:${X.utils.encode_col(month+3)}4)`);
 assert.equal(ib.F7.f,'F8+F9');assert.equal(ib.F22.f,'IF($C$20="","",F4*$C$20/1000)');assert.equal(ib.F60.f,'IF($C$58="","",F42*$C$58/1000)');
 assert.equal(edp.D15.f,'D3-D9');assert.equal(bod.P16.f,'SUM(D16:O16)');assert.equal(upb.L14.f,'SUM(L11:L13)');
 const before=JSON.stringify(book);w.completeReportFormulaPatterns(book);assert.equal(JSON.stringify(book),before);
 const bytes=w.writeMtmOds(book);assert.equal(JSON.stringify(book),before);
 const out=X.read(bytes,{type:'array',cellFormula:true});assert.equal(out.Sheets.ETHICAL.K5.f,'SUM(I5:J5)');assert.equal(out.Sheets.UNIT.C4.f,unit.C4.f);assert.equal(out.Sheets.IB.F60.f.replace(/\[\.(\$?[A-Z]+\$?\d+)\]/g,'$1'),ib.F60.f);
}
console.log('PASS formula completion/export: 2026–2028 January/October/December, all nine audited source sheets, future empty inputs, unchanged cached inputs/styles, idempotence, ODS formulas. Synthetic grids only.');
