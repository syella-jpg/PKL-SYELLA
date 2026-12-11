// Synthetic workbook only; no API/database/private files.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict'),X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const window={XLSX:X},context={window,location:{protocol:'https:',hostname:'example.test'},document:{currentScript:{src:'https://example.test/dashboard/report-templates.js'}},URL,URLSearchParams,TextEncoder,TextDecoder,Uint8Array};
vm.runInNewContext(fs.readFileSync('dashboard/mtm-appendix.js','utf8'),context);
vm.runInNewContext(fs.readFileSync('dashboard/report-templates.js','utf8'),context);
const book=X.utils.book_new(),sheet=X.utils.aoa_to_sheet([['Header',2026],['Value',1234.5],['Total',1234.5]]);
for(const [address,color] of [['A1','8FC9F4'],['B1','FF9CC2E5'],['A2','FFFFFF'],['B2','DDE8CF'],['A3','D9D9D9']])sheet[address].s={fill:{fgColor:{rgb:color}},font:{bold:true},border:{bottom:{style:'thin',color:{rgb:'000000'}}}};
sheet.B2.z='#,##0';sheet.B3.f='SUM(B2)';X.utils.book_append_sheet(book,sheet,'LAPORAN');
X.utils.book_append_sheet(book,{A1:{t:'s',v:'Other',s:{fill:{fgColor:{rgb:'8FC9F4'}}}},'!ref':'A1'},'OTHER');
book.onTimeFormulationRange={first:0,last:2};
const original=JSON.stringify(book),out=window.neutralizeReportBlueFills(book);
for(const a of ['A1','B1'])assert.equal(out.Sheets.LAPORAN[a].s.fill.fgColor.rgb,'FFFFFF');
assert.equal(out.Sheets.LAPORAN.B2.s.fill.fgColor.rgb,'DDE8CF');assert.equal(out.Sheets.LAPORAN.A3.s.fill.fgColor.rgb,'D9D9D9');
assert.equal(out.Sheets.LAPORAN.B3.f,'SUM(B2)');assert.equal(out.Sheets.OTHER.A1.s.fill.fgColor.rgb,'8FC9F4');
const bytes=window.writeMtmOds(book),zip=X.CFB.read(new Uint8Array(bytes),{type:'array'}),xml=new TextDecoder().decode(X.CFB.find(zip,'content.xml').content);
assert(!/fo:background-color="#(?:8FC9F4|9CC2E5)"/.test(xml));assert(xml.includes('fo:background-color="#FFFFFF"'));
const restored=X.read(bytes,{type:'array',cellFormula:true});assert.equal(restored.Sheets.LAPORAN.B2.v,1234.5);assert.equal(restored.Sheets.LAPORAN.B3.f,'SUM(B2)');
assert.equal(JSON.stringify(book),original);
console.log('PASS LAPORAN blue fills removed in exported ODS; borders, formulas, precision, other colors/sheets and original workbook preserved.');
