const fs=require('fs'),vm=require('vm'),assert=require('assert/strict'),XLSX=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const window={XLSX},ctx={window,location:{protocol:'file:'},document:{},URL,TextEncoder,TextDecoder,Uint8Array};
vm.runInNewContext(fs.readFileSync('dashboard/report-templates.js','utf8'),ctx);
const rows=[];
for(const year of [2026,2025]){
 rows.push(['LAMPIRAN MTM '+year],[],[year,'PERIODE','OKT','',...'Jan Feb Mar Apr May Jun Jul Aug Sep Oct Nov Dec'.split(' '),...(year===2025?['TOTAL FY']:[])]);
 for(const kind of ['REVENUE','EXISTING','NEW PRODUCT'])for(const [i,label] of ['T. Awal','T. Rolling','Aktual'].entries())rows.push([i===0?kind:'',label,100,'',i===0?1234.56:0]);
 rows.push([]);
}
const book=XLSX.utils.book_new(),s=XLSX.utils.aoa_to_sheet(rows);s.E4.z='#,##0.00';s.E5.f='E4/2';XLSX.utils.book_append_sheet(book,s,'MTM');
const before=JSON.stringify(book),zip=XLSX.CFB.read(new Uint8Array(XLSX.write(book,{type:'array',bookType:'ods'})),{type:'array'});window.addReportTableBorders(zip,book);
const xml=new TextDecoder().decode(XLSX.CFB.find(zip,'content.xml').content),table=xml.match(/<table:table\b[^>]*>[\s\S]*?<\/table:table>/)[0];
const exportedRows=[...table.matchAll(/<table:table-row\b[^>]*?(?:\/>|>[\s\S]*?<\/table:table-row>)/g)];let index=0,checked=0;
for(const [row] of exportedRows){
 const repeat=Number(row.match(/table:number-rows-repeated="(\d+)"/)?.[1]||1);
 if((index>=2&&index<=11)||(index>=15&&index<=24)){
  const expected=index<13?16:17;let count=0;
  for(const [tag] of row.matchAll(/<table:(?:table-cell|covered-table-cell)\b[^>]*>/g))if(/table:style-name="ReportGrid/.test(tag))count+=Number(tag.match(/table:number-columns-repeated="(\d+)"/)?.[1]||1);
  assert.equal(count,expected,'Every month and FY cell framed at row '+(index+1));checked++;
 }
 index+=repeat;
}
assert.equal(checked,20);assert.equal(JSON.stringify(book),before,'Values, formulas and number formats unchanged');
fs.writeFileSync('/tmp/mtm-monthly-borders.xml',xml);
console.log('PASS MTM current/prior year: all monthly and TOTAL FY borders, blank final rows/cells, unchanged values/formulas/number formats.');
