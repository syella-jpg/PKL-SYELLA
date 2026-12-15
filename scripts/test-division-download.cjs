// Synthetic workbooks only; no requests or database connections.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const XLSX=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
for(const [user,gbs] of [['pharma',[1,4]],['food',[5,6]],['hce',[2,3]]]){
 const window={XLSX,PortalAccess:{username:()=>user,division:()=>user.toUpperCase(),gbs:()=>gbs}};
 vm.runInNewContext(fs.readFileSync('dashboard/mtm-appendix.js','utf8'),{window,location:{protocol:'https:'},document:{currentScript:{src:'https://example.test/dashboard/mtm-appendix.js'}},URL,TextEncoder,TextDecoder,Uint8Array});
 const rows=[['','REVENUE SELL OUT'],['','BAGIAN','TARGET','AKTUAL']];
 for(const [division,members] of [['PHARMA',[1,4]],['HCE',[2,3]],['FOOD',[5,6]]]){
  rows.push(['',division,100,200],['','Total Existing (ABC)',60,120],['','Total New Product (D)',40,80]);
  for(const n of members)rows.push(['','GB '+n,n*100,n*200],['','Total Existing (ABC)',n*60,n*120],['','Total New Product (D)',n*40,n*80]);
 }
 rows.push(['','ETHICAL',888888,999999],['','Total Existing (ABC)',888888,999999]);
 const book=XLSX.utils.book_new();XLSX.utils.book_append_sheet(book,XLSX.utils.aoa_to_sheet(rows),'LAPORAN');
 const foodRow=rows.findIndex(r=>r[1]===user.toUpperCase());
 book.Sheets.LAPORAN[XLSX.utils.encode_cell({r:foodRow,c:2})].f="'PRIVATE SOURCE'!A1";
 XLSX.utils.book_append_sheet(book,XLSX.utils.aoa_to_sheet([['SECRET',888888]]),'PRIVATE SOURCE');
 const scoped=window.scopeDivisionReport(book);
 assert.deepEqual(Array.from(scoped.SheetNames),['LAPORAN '+user.toUpperCase()]);
 const result=XLSX.utils.sheet_to_json(scoped.Sheets[scoped.SheetNames[0]],{header:1});
 for(let n=1;n<=6;n++)assert.equal(result.some(r=>r[1]==='GB '+n),gbs.includes(n));
 assert(!JSON.stringify(result).includes('888888'));
 assert(!Object.values(scoped.Sheets[scoped.SheetNames[0]]).some(c=>c?.f));
 const bytes=window.writeMtmOds(book),saved=XLSX.read(bytes,{type:'array'});
 assert.deepEqual(saved.SheetNames,['LAPORAN '+user.toUpperCase()]);
 assert.equal(book.SheetNames.length,2,'Export must not mutate chart workbook');
 const headerBook={SheetNames:['LAPORAN'],Sheets:{LAPORAN:XLSX.utils.aoa_to_sheet([
  ['REVENUE KONIMEX (SELLING OUT) - RP (000)'],
  ['No','Parameter','Target 2025','','Ach Last Year (2025)',''],
  ['','','Full Year','YTD DES','Full Year','YTD DES'],
  ['',user.toUpperCase(),100,200,300,400]
 ])}};
 headerBook.Sheets.LAPORAN['!cols']=[{wch:5},{wch:30},{wch:12}];headerBook.Sheets.LAPORAN['!rows']=[{hpt:20},{hpt:28},{hpt:18},{hpt:16}];
 headerBook.Sheets.LAPORAN.B4.s={alignment:{horizontal:'left',wrapText:false}};headerBook.Sheets.LAPORAN.C4.s={alignment:{horizontal:'right',wrapText:false}};
 const headerScoped=window.scopeDivisionReport(headerBook),hs=headerScoped.Sheets[headerScoped.SheetNames[0]];
 assert(hs['!merges'].some(m=>m.s.r===1&&m.s.c===2&&m.e.c===3),'Target grouped over FY/YTD');
 assert(hs['!merges'].some(m=>m.s.r===1&&m.s.c===4&&m.e.c===5),'Ach Last Year grouped over FY/YTD');
 assert.equal(JSON.stringify(hs['!cols']),JSON.stringify(headerBook.Sheets.LAPORAN['!cols']));assert.equal(JSON.stringify(hs['!rows']),JSON.stringify(headerBook.Sheets.LAPORAN['!rows']));
 assert.deepEqual(hs.B4.s,headerBook.Sheets.LAPORAN.B4.s);assert.deepEqual(hs.C4.s,headerBook.Sheets.LAPORAN.C4.s);
 assert.equal(hs.C2.s.alignment.horizontal,'center');assert.equal(hs.B4.s.alignment.horizontal,'left');assert.equal(hs.C4.s.alignment.horizontal,'right');
 const headerOut=XLSX.read(window.writeMtmOds(headerBook),{type:'array'}).Sheets[headerScoped.SheetNames[0]];
 assert(headerOut['!merges'].some(m=>m.s.r===1&&m.s.c===2&&m.e.c===3),'Grouped header survives ODS export');

}
console.log('PASS HCE/FOOD ODS export: assigned groups and Existing/NP totals retained, other groups and raw sheets excluded, formulas frozen to values.');
