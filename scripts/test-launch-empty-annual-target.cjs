// Synthetic sheets only. Never accesses database, website or uploaded workbooks.
const fs=require('fs'),vm=require('vm'),assert=require('node:assert/strict');
const X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const w={XLSX:X};let requested;
vm.runInNewContext(fs.readFileSync('dashboard/report-templates.js','utf8'),{window:w,document:{},location:{protocol:'file:',hostname:''},URL,URLSearchParams,TextEncoder,TextDecoder,Uint8Array,fetch:async url=>{requested=String(url);return {ok:true,headers:{get:()=> 'application/json'},json:async()=>({success:true,base64:null})};}});
w.appendComplianceLevelReportTable=()=>{};
function fixture(allow){
 const source=X.utils.aoa_to_sheet([['TARGET TOTAL TAHUN 2026','FM','CDY','SBC'],['',100,200,300],['YTD JAN 2027','FM','CDY','SBC'],['TARGET',0,0,0],['JML PRODUK DI-LAUNCH',0,0,0],['KETEPATAN LAUNCH',0,0,0]]);
 const book={allowEmptyReport:allow,SheetNames:['LAPORAN','LAUNCH'],Sheets:{LAPORAN:X.utils.aoa_to_sheet([['Dummy']]),LAUNCH:source}};
 w.appendOnTimeFormulationReportTable(book,'2027-01');return book;
}
(async()=>{
 const book=fixture(true),before=JSON.stringify(book.Sheets.LAUNCH);
 await w.fillProductLaunchActuals(book,'2027-01');
 const report=book.Sheets.LAPORAN,rows=X.utils.sheet_to_json(report,{header:1});
 for(const label of ['jumlah produk dilaunch','ketepatan waktu launch']){
  const r=rows.findIndex(row=>row[1]===label);
  assert.ok(r>=0);
  for(let offset=0;offset<4;offset++){
   const cell=report[X.utils.encode_cell({r:r+offset,c:5})];assert.equal(cell.v,0);assert.ok(!cell.f);
  }
 }
 assert.equal(JSON.stringify(book.Sheets.LAUNCH),before);
 assert.ok(requested.includes('period=2026-12'));
 await assert.rejects(()=>w.fillProductLaunchActuals(fixture(false),'2027-01'),/TARGET TOTAL TAHUN 2027/);
 console.log('PASS missing LAUNCH annual target exports zeros, preserves layout/source and prior-year lookup; strict mode still rejects.');
})().catch(e=>{console.error(e);process.exitCode=1;});
