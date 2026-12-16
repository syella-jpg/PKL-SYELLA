// Synthetic stale FY total reproduces the final export calculation order.
const fs=require('fs'),vm=require('vm'),assert=require('node:assert/strict'),X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const win={XLSX:X};vm.runInNewContext(fs.readFileSync('dashboard/report-templates.js','utf8'),{window:win,location:{protocol:'file:',hostname:''},document:{},URL,TextEncoder,TextDecoder,Uint8Array});
const report=X.utils.aoa_to_sheet([['MCM KONIMEX (SELLING OUT) – RP. (000)'],['','KORPORAT LOKAL (incl. Bi. Non Produk)',0,0],['','KORPORAT LOKAL (Excl. Bi. Non Produk)',20000000,15000000]]);
const bod=X.utils.aoa_to_sheet([['','BIAYA NON PRODUCT (000.000)'],['',2025,'S/D OKTOBER','Jan',...Array(10).fill(''),'Dec','TOTAL'],['','Target',9000000,...Array(12).fill(1000000),123],['','Aktual',5000000,...Array(12).fill(500000),123],['','%',.5]]);
const book={reportPeriod:'2026-10',SheetNames:['LAPORAN','BOD MNJ'],Sheets:{LAPORAN:report,'BOD MNJ':bod}};
win.fillMcmCorporateIncludingPrior(book,2025);assert.equal(report.C2.v,19999877,'Old cached total produces stale MCM');
win.formulaBodNonProductTotals(bod);win.fillMcmCorporateIncludingPrior(book,2025);
assert.equal(bod.P4.v,6000000);assert.equal(report.C2.v,14000000);assert.equal(report.C2.f,"C3-'BOD MNJ'!P4");assert.equal(report.D2.v,10000000,'YTD unchanged');
const before=JSON.stringify(book),zip=X.CFB.read(new Uint8Array(X.write(book,{type:'array',bookType:'ods'})),{type:'array'});win.formatBodNonProductThousands(zip,book);
const out=X.read(X.CFB.write(zip,{type:'array',fileType:'zip'}),{type:'array',cellFormula:true});
assert.equal(out.Sheets.LAPORAN.C2.v,out.Sheets.LAPORAN.C3.v-out.Sheets['BOD MNJ'].P4.v,'Exported MCM cache equals final formula operands');assert.equal(out.Sheets['BOD MNJ'].D4.v,500);assert.equal(JSON.stringify(book),before);
const page=fs.readFileSync('dashboard/Revenue SO(RP).html','utf8');assert(page.indexOf('window.formulaBodNonProductTotals(workbook.Sheets["BOD MNJ"])')<page.indexOf('if (!pharmaOnly) fillMcmEthicalTarget(workbook, selectedPeriod);'));
console.log('PASS prior Full Year MCM uses final BOD non-product TOTAL; formula/cache agree after ODS scaling, YTD unchanged, source immutable.');
