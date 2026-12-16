// Synthetic export only; no API/database/private sources.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const win={XLSX:X},ctx={window:win,location:{protocol:'https:',hostname:'example.test'},document:{currentScript:{src:'https://example.test/dashboard/report-templates.js'}},URL,TextEncoder,TextDecoder,Uint8Array};
vm.createContext(ctx);for(const p of ['mtm-appendix.js','report-templates.js'])vm.runInContext(fs.readFileSync('dashboard/'+p,'utf8'),ctx);
const report=X.utils.aoa_to_sheet([['Report'],['Prior',123],['Current',456],['Kept',579],['Literal','MTM!A1']]);
report.B2.f="'MTM'!A1/1000";report.B3.f='MTM!B1/1000';report.B4.f='SUM(B2:B3)';report.B5.f='"MTM!A1"';report.B2.z='#,##0';
const book={SheetNames:['LAPORAN','MTM','OTHER'],Sheets:{LAPORAN:report,MTM:X.utils.aoa_to_sheet([[123000,456000]]),OTHER:X.utils.aoa_to_sheet([['kept',42]])},Workbook:{Names:[{Name:'OldMtm',Ref:'MTM!A1'},{Name:'Other',Ref:'OTHER!B1',Sheet:2}],Sheets:[{name:'LAPORAN'},{name:'MTM'},{name:'OTHER'}]}};
const original=JSON.stringify(book),trimmed=win.omitMtmDownloadSheet(book);
assert.equal(JSON.stringify(book),original);assert.deepEqual(Array.from(trimmed.SheetNames),['LAPORAN','OTHER']);
assert.equal(trimmed.Sheets.LAPORAN.B2.v,123);assert.equal(trimmed.Sheets.LAPORAN.B3.v,456);assert(!trimmed.Sheets.LAPORAN.B2.f);assert(!trimmed.Sheets.LAPORAN.B3.f);
assert.equal(trimmed.Sheets.LAPORAN.B4.f,'SUM(B2:B3)');assert.equal(trimmed.Sheets.LAPORAN.B5.f,'"MTM!A1"');assert.equal(trimmed.Workbook.Names.length,1);assert.equal(trimmed.Workbook.Names[0].Sheet,1);
const out=X.read(win.writeMtmOds(structuredClone(book)),{type:'array',cellFormula:true});
assert.deepEqual(out.SheetNames,['LAPORAN','OTHER']);assert.equal(out.Sheets.LAPORAN.B2.v,123);assert(!out.Sheets.LAPORAN.B2.f);assert.equal(out.Sheets.LAPORAN.B4.f,'SUM(B2:B3)');assert.equal(out.Sheets.OTHER.B1.v,42);
const html=fs.readFileSync('upload/page.html','utf8');assert(!html.includes('<option value="MTM">'));assert(html.includes('!["MTM", "REVENUE VERSI EDP MNJ"'));
console.log('PASS MTM omitted from final report/menu/detection, source and computed values retained, only direct MTM formulas frozen, unrelated formulas/sheets preserved.');
