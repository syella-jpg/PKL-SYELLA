const fs=require('fs'),vm=require('vm'),assert=require('assert/strict'),XLSX=require('/tmp/target-sheetjs.js');
const previous=[{metric_code:'GBFY_1',value_type:'IDR',amount:100},{metric_code:'GBFY_1',value_type:'QTY',amount:10},{metric_code:'GBFY_1',value_type:'BUDGET',amount:20}];
const current=[{metric_code:'GBYTD_1',value_type:'EXCL',amount:200},{metric_code:'GBYTD_1',value_type:'QTY',amount:30},{metric_code:'GBYTD_1',value_type:'INCL',amount:220},{metric_code:'GBYTD_1',value_type:'BUDGET',amount:40}];
const ctx={window:{XLSX},location:{protocol:'file:',hostname:''},document:{},URL,URLSearchParams,atob,console,Uint8Array,fetch:async url=>({ok:true,headers:{get:()=> 'application/json'},json:async()=>({success:true,data:null,gb:new URL(url).searchParams.get('year')==='2025'?previous:current})})};
vm.createContext(ctx);vm.runInContext(fs.readFileSync('dashboard/report-templates.js','utf8'),ctx);
ctx.window.replaceMtmAppendices=async()=>{};
(async()=>{
 const book={SheetNames:['MTM'],Sheets:{MTM:{A1:{t:'s',v:'stale'},'!ref':'A1'}}};
 await ctx.window.replaceMtmTemplateSheet(book,'2026-06');const s=book.Sheets.MTM;
 assert.equal(s.A28.v,'Y2025');assert.equal(s.G28.v,'Y2026');assert.equal(s.A30.v,'GB 1');assert.equal(s.A35.v,'GB 6');assert.equal(s.A36.v,'Grand Total');
 assert.equal(s.B30.v,100);assert.equal(s.D30.v,20);assert.equal(s.H30.v,200);assert.equal(s.J30.v,220);assert.equal(s.K30.v,40);assert.equal(s.E30.f,'D30/B30');assert.equal(s.L30.f,'K30/H30');assert.equal(s.B36.f,'SUM(B30:B35)');assert.equal(s.K36.f,'SUM(K30:K35)');assert.equal(s.L36.f,'K36/H36');
 const bytes=XLSX.write(book,{bookType:'ods',type:'buffer'}),loaded=XLSX.read(bytes,{type:'buffer'});assert.equal(loaded.Sheets.MTM.A28.v,'Y2025');assert.equal(loaded.Sheets.MTM.B30.v,100);assert.equal(loaded.Sheets.MTM.L30.f,'K30/H30');
 const empty={};ctx.window.fillMtmReportGbTables(empty,'2027-02',[],[]);assert.equal(empty.A28.v,'Y2026');assert.equal(empty.G28.v,'Y2027');assert.equal(empty.B30.v,'');assert.equal(empty.A36.v,'Grand Total');
 console.log('PASS actual browser MTM replacement includes previous/current GB tables, values, formulas, blank-data skeleton, year progression and ODS roundtrip. Mock API only.');
})().catch(e=>{console.error(e);process.exitCode=1;});
