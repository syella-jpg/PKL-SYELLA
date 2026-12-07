const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
const XLSX=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const window={XLSX},ctx={window,location:{protocol:'file:'},document:{},URL,TextEncoder,TextDecoder,Uint8Array,atob,console};
vm.runInNewContext(fs.readFileSync('dashboard/ods-formula-references.js','utf8'),ctx);
vm.runInNewContext(fs.readFileSync('dashboard/report-templates.js','utf8'),ctx);
const book=XLSX.utils.book_new();
const sheet=XLSX.utils.aoa_to_sheet([
 ['REVENUE KONIMEX (SELLING OUT) - RP (000)'],['No','Parameter'],['','CORPORATE',123.45],
 ['','MTM'],[31,'Total Existing (ABC)',12],[32,'Total New Product (D)',34],
 ['REVENUE KONIMEX (SELLING IN) - RP (000)'],['','Keep',56],
 ['MTM CONTRIBUTION'],['No','UNIT BISNIS'],['','GB 1',99],
 ['SALES MNJ'],['','Keep formula',123.45]
]);sheet.C13.f='C3';sheet.C13.z='#,##0.00';
XLSX.utils.book_append_sheet(book,sheet,'LAPORAN');
const mtm=XLSX.utils.aoa_to_sheet([['Keep MTM summary',77]]);window.fillMtmReportGbTables(mtm,'2026-10',[],[]);XLSX.utils.book_append_sheet(book,mtm,'MTM');
const before=JSON.stringify(book),prepared=window.prepareReportDownload(book);
assert.equal(JSON.stringify(book),before,'Chart source unchanged');
const result=prepared.workbook.Sheets.LAPORAN;
assert.equal(result.C3.v,123.45);assert.equal(result.A4.v,'REVENUE KONIMEX (SELLING IN) - RP (000)');
assert.equal(result.A6.v,'SALES MNJ');assert.equal(result.C7.f,'C3');assert.equal(result.C7.z,'#,##0.00');
assert.equal(prepared.workbook.Sheets.MTM.A28,undefined);assert.equal(prepared.workbook.Sheets.MTM.B1.v,77);
const bytes=window.writeMtmOds(book),zip=XLSX.CFB.read(new Uint8Array(bytes),{type:'array'}),xml=new TextDecoder().decode(XLSX.CFB.find(zip,'content.xml').content);
assert(!xml.includes('MTM CONTRIBUTION'));assert(!xml.includes('Grand Total'));assert(!xml.includes('table:visibility="collapse"'));assert(xml.includes('Keep formula'));assert.equal(JSON.stringify(book),before);
fs.writeFileSync('/tmp/mtm-export-removal.xml',xml);
console.log('PASS export removes requested MTM blocks; other values, number formats, translated formula references and original chart workbook preserved. Synthetic fixture only.');

// Reproduce a long spacer before the deleted table and references from other sheets.
const spaced=XLSX.utils.book_new(),rows=[['REVENUE KONIMEX (SELLING OUT) - RP (000)'],['','CORPORATE',123],['','MTM'],[1,'Total Existing (ABC)'],[2,'Total New Product (D)']];
rows.push(...Array.from({length:15},()=>[]),['MTM CONTRIBUTION'],['No','UNIT BISNIS'],['','GB 1'],...Array.from({length:12},()=>[]),['REVENUE KONIMEX (UNIT) – SELL OUT'],['','Retained',456]);
const long=XLSX.utils.aoa_to_sheet(rows),last=rows.length;
long['C'+last].f='SUM(C2:C'+last+')';long['!merges']=[{s:{r:last-2,c:0},e:{r:last-2,c:3}}];
XLSX.utils.book_append_sheet(spaced,long,'LAPORAN');
const other=XLSX.utils.aoa_to_sheet([[1]]);other.A1.f="'LAPORAN'!$C$"+last+'+SUM(LAPORAN!C2:C'+last+')+IF(A1="C'+last+'",0,1)';XLSX.utils.book_append_sheet(spaced,other,'Other');
spaced.Workbook={Names:[{Name:'Retained',Ref:'LAPORAN!$C$'+last}]};
const snap=JSON.stringify(spaced),compact=window.prepareReportDownload(spaced).workbook;
const finalRows=XLSX.utils.sheet_to_json(compact.Sheets.LAPORAN,{header:1});
assert(finalRows.length<=5,'Former table and long spacer physically removed');
const newLast=XLSX.utils.decode_range(compact.Sheets.LAPORAN['!ref']).e.r+1;
assert.equal(compact.Sheets.LAPORAN['C'+newLast].f,'SUM(C2:C'+newLast+')');
assert.equal(compact.Sheets.Other.A1.f,"'LAPORAN'!$C$"+newLast+'+SUM(LAPORAN!C2:C'+newLast+')+IF(A1="C'+last+'",0,1)');
assert.equal(compact.Workbook.Names[0].Ref,'LAPORAN!$C$'+newLast);
assert.equal(compact.Sheets.LAPORAN['!merges'][0].s.r,newLast-2);
assert.equal(JSON.stringify(spaced),snap);
const exported=window.writeMtmOds(spaced),roundtrip=XLSX.read(exported,{type:'array'});
assert.equal(roundtrip.Sheets.LAPORAN['C'+newLast].v,456);
// SheetJS retains some quoted cross-sheet references in ODF notation when reading.
const archive=XLSX.CFB.read(new Uint8Array(exported),{type:'array'});
const content=new TextDecoder().decode(XLSX.CFB.find(archive,'content.xml').content);
const expected=window.toReportOpenFormula(compact.Sheets.Other.A1.f).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
assert(content.includes('table:formula="'+expected+'"'),'Cross-sheet formula serialized as valid OpenFormula');
console.log('PASS physical spacer removal, local/cross-sheet/absolute/range references, quoted strings, named ranges, merged cells and ODS roundtrip.');
