const fs=require('fs'),vm=require('vm'),assert=require('node:assert/strict'),X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const win={XLSX:X};vm.runInNewContext(fs.readFileSync('dashboard/report-templates.js','utf8'),{window:win,location:{protocol:'file:',hostname:''},document:{},URL,TextEncoder,TextDecoder,Uint8Array});
const rows=[];for(const year of [2025,2026])rows.push(['','BIAYA NON PRODUCT (000.000)'],['',year,'S/D OKTOBER','Jan',...Array(10).fill(''),'Dec','TOTAL'],['','Target',999,...Array(12).fill(1000000),123],['','Aktual',999,...Array(12).fill(500000),123],['','%',.5,...Array(12).fill(.5),123],[]);
const sheet=X.utils.aoa_to_sheet(rows),before=structuredClone(sheet);win.formulaBodNonProductTotals(sheet);
for(const start of [0,6]){assert.equal(sheet['P'+(start+3)].f,'SUM(D'+(start+3)+':O'+(start+3)+')');assert.equal(sheet['P'+(start+3)].v,12000000);assert.equal(sheet['P'+(start+4)].v,6000000);assert.equal(sheet['P'+(start+5)].v,.5);assert.equal(sheet['P'+(start+5)].f,'IFERROR(P'+(start+4)+'/P'+(start+3)+',0)');}
for(const [address,cell]of Object.entries(before))if(!/^P(3|4|5|9|10|11)$/.test(address))assert.deepEqual(sheet[address],cell);
const book={SheetNames:['BOD MNJ'],Sheets:{'BOD MNJ':sheet}},zip=X.CFB.read(new Uint8Array(X.write(book,{type:'array',bookType:'ods'})),{type:'array'});win.formatBodNonProductThousands(zip,book);
const out=X.read(X.CFB.write(zip,{type:'array',fileType:'zip'}),{type:'array',cellFormula:true}).Sheets['BOD MNJ'];
assert.equal(out.P3.f,'(SUM(D3:O3))*1000');assert.equal(out.P3.v,12000000);assert.equal(out.D3.v,1000);assert.equal(out.P5.v,.5);assert.equal(out.P9.f,'(SUM(D9:O9))*1000');
console.log('PASS NON PRODUCT TOTAL formulas: 2025/2026 Target, Actual, percentage; ODS formulas and divided amounts, other cells unchanged. Synthetic only.');
