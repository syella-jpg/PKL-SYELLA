// Synthetic data only: do not load report files, APIs or a database.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const XLSX=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const window={XLSX},context={window,location:{protocol:'https:',hostname:'example.test'},document:{currentScript:{src:'https://example.test/dashboard/report-templates.js'}},URL,URLSearchParams,TextEncoder,TextDecoder,Uint8Array};
vm.runInNewContext(fs.readFileSync('dashboard/report-templates.js','utf8'),context);
vm.runInNewContext(fs.readFileSync('dashboard/mtm-appendix.js','utf8'),context);
(async()=>{
 for(const month of [1,10,12]){
  const prior={year:2025,hnaExisting:Array(12).fill(10),hnaNew:Array(12).fill(2),promotion:Array.from({length:12},(_,m)=>[m+1,5])};
  const current={year:2026,hnaExisting:Array(12).fill(20),hnaNew:Array(12).fill(3),promotion:Array.from({length:12},(_,m)=>[m*100,50])};
  const data={...current,_history:[prior,current]},before=JSON.stringify(data),book=XLSX.utils.book_new();
  await window.replaceEthicalTemplateSheet(book,`2026-${String(month).padStart(2,'0')}`,data);
  XLSX.utils.book_append_sheet(book,{A1:{t:'n',v:1,f:"ETHICAL!J14/1000+'ETHICAL'!$K$18+ETHICAL!C17+SUM(ETHICAL!I5:K5)"},'!ref':'A1'},'LAPORAN');
  const original=JSON.stringify(book.Sheets),out=window.prepareEthicalDownloadLayout(book),s=out.Sheets.ETHICAL;
  assert.equal(s.C3.v,'Target Awal (HNA atau Selling Out) 2025');assert.equal(s.F3.v,'Target Awal (HNA atau Selling Out) 2026');
  assert.equal(s.I3.v,'Bi. Promosi 2025');assert.equal(s.L3.v,'Bi. Promosi 2026');
  assert.equal(s.I5.v,1);assert.equal(s.J5.v,5);assert.equal(s.K5.v,6);
  assert.equal(s.L5.v,0);assert.equal(s.M5.v,50);assert.equal(s.N5.v,50);
  assert.equal(s.C5.v,10);assert.equal(s.F5.v,20);
  assert.equal(s.K17.v,138);assert.equal(s.N17.v,7200);
  assert.equal(s.K18.v,Array.from({length:month},(_,m)=>m+6).reduce((a,b)=>a+b,0));
  assert.equal(s.N18.v,current.promotion.slice(0,month).flat().reduce((a,b)=>a+b,0));
  assert.equal(s.B17.v,'TOTAL');assert.equal(s['!ref'],'A1:N18');assert.equal(s['!merges'].length,4);
  assert.equal(s.N18.s.border.bottom.color.rgb,'365F91');
  assert.equal(out.Sheets.LAPORAN.A1.f,"ETHICAL!M14/1000+'ETHICAL'!$N$18+ETHICAL!C17+SUM(ETHICAL!L5:N5)");
  assert.equal(JSON.stringify(book.Sheets),original);assert.equal(JSON.stringify(data),before);
  const saved=XLSX.read(window.writeMtmOds(book),{type:'array'});
  assert.equal(saved.Sheets.ETHICAL.L3.v,'Bi. Promosi 2026');assert.equal(saved.Sheets.ETHICAL.N18.v,s.N18.v);
 }
 const book=XLSX.utils.book_new();await window.replaceEthicalTemplateSheet(book,'2027-01',{year:2027,hnaExisting:Array(12).fill(1),hnaNew:Array(12).fill(0)});
 const s=window.prepareEthicalDownloadLayout(book).Sheets.ETHICAL;
 assert.equal(s.I3.v,'Bi. Promosi 2026');assert.equal(s.I5.v,'');assert.equal(s.K18.v,'','Missing prior year must stay blank');
 console.log('PASS ETHICAL download layout: both target/promotion years, months, annual/YTD sums, missing history, borders, shifted formula links, unchanged calculation workbook, and ODS round-trip.');
})().catch(e=>{console.error(e);process.exitCode=1;});
