// Synthetic export only; no API or DB.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const win={XLSX:X};vm.runInNewContext(fs.readFileSync('dashboard/report-templates.js','utf8'),{window:win,location:{protocol:'https:',hostname:'example.test'},document:{currentScript:{src:'https://example.test/dashboard/report-templates.js'}},URL,TextEncoder,TextDecoder,Uint8Array});
const sheet=X.utils.aoa_to_sheet([['','BIAYA NON PRODUCT (000.000)'],['',2025,'S/D OCT','Jan'],['','Target',1000000,1000000],['','Aktual',500000,500000],['','%',0.5,0.5]]);
sheet.C3.f='SUM(D3:O3)';sheet.C5.z='0%';const book={SheetNames:['BOD MNJ'],Sheets:{'BOD MNJ':sheet}};
const before=JSON.stringify(book),zip=X.CFB.read(new Uint8Array(X.write(book,{type:'array',bookType:'ods'})),{type:'array'});
win.formatBodNonProductThousands(zip,book);
const xml=new TextDecoder().decode(X.CFB.find(zip,'content.xml').content);
assert(!xml.includes('number:display-factor="0.001"')); 
assert(xml.includes('<text:p>1,000</text:p>'));
assert(xml.includes('office:value="1000"'));
assert(xml.includes('table:formula='));
assert.equal(JSON.stringify(book),before);
const out=X.read(X.CFB.write(zip,{type:'array',fileType:'zip'}),{type:'array',cellFormula:true});
assert.equal(out.Sheets['BOD MNJ'].C3.v,1000000);assert.equal(out.Sheets['BOD MNJ'].C5.v,0.5);assert.equal(out.Sheets['BOD MNJ'].C3.f,'(SUM(D3:O3))*1000');
console.log('PASS export amounts divided by 1000; SUM formula, percentage and original input workbook preserved.');
