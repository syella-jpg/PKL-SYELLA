const fs=require('fs'),vm=require('vm'),assert=require('assert'),X=require('/tmp/target-sheetjs.js');
(async()=>{
const code=fs.readFileSync('dashboard/report-templates.js','utf8');
const native=fs.readFileSync('/tmp/dummy-complaint-report.ods').toString('base64');
const global={XLSX:X};
const ctx={global,TextEncoder,TextDecoder,URLSearchParams,loadUpbReportData:async(endpoint,period)=>{assert.equal(endpoint,'complaint_report_api.php');assert.equal(period,'2026-10');return native;}};vm.createContext(ctx);
let start=code.indexOf('  global.readDoiReportPreview='),end=code.indexOf('  global.replaceBranchAvailabilitySheet=',start);vm.runInContext(code.slice(start,end),ctx);
const book=X.utils.book_new();X.utils.book_append_sheet(book,X.utils.aoa_to_sheet([['Untouched report',123]]),'LAPORAN');
await global.replaceComplaintReportSheet(book,'2026-10');assert.equal(book.Sheets['complaint - Accident'].M5.v,2);assert.equal(book.Sheets.LAPORAN.B1.v,123);
start=code.indexOf('  function preserveNativeUpbOds(');end=code.indexOf('  function preserveOnTimeFormulationStyles(',start);
vm.runInContext(code.slice(start,end)+';this.preserve=preserveNativeUpbOds;',ctx);
const zip=X.CFB.read(new Uint8Array(X.write(book,{type:'array',bookType:'ods'})),{type:'array'});ctx.preserve(book,zip,native,'complaint - Accident','COMPLAINT_');
const xml=new TextDecoder().decode(X.CFB.find(zip,'content.xml').content);assert(xml.includes('<office:annotation'));assert(xml.includes('Dummy farmasi'));assert(xml.includes('Dummy food'));assert(xml.includes('Baris kedua &amp; &lt;catatan&gt;'));assert(xml.includes('Untouched report'));
fs.writeFileSync('/tmp/dummy-complaint-combined.ods',Buffer.from(X.CFB.write(zip,{type:'array',fileType:'zip',compression:true})));
const detection=require('../upload/file-detection.js');const detected=detection({SheetNames:['_TEMPLATE'],Sheets:{_TEMPLATE:{A1:{v:'KONIMEX_COMPLAINT_V1'},A2:{v:'2026-10'}}}},'renamed.xlsx');assert.equal(detected.choices[0].section,'complaint - Accident');assert.equal(detected.month,10);assert.equal(detected.year,2026);
console.log('PASS COMPLAINT source loading, values, native comments and escaped multiline text survive combined ODS; unrelated report cells preserved. Dummy only.');
})().catch(e=>{console.error(e);process.exitCode=1;});
