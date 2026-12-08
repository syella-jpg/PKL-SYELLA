// All fixtures are synthetic. No production API, database or website access.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js'),w={XLSX:X};
vm.runInNewContext(fs.readFileSync('dashboard/report-templates.js','utf8'),{window:w,document:{},location:{protocol:'file:',hostname:''},URL,URLSearchParams,TextEncoder,TextDecoder,Uint8Array});
const edp=X.utils.aoa_to_sheet([['REVENUE TAHUN 2026'],['','EXIST GB 1',123],['BIAYA TAHUN 2026'],['','EXIST GB 1',23],['MCM TAHUN 2026'],['','EXIST GB 1',100],['REVENUE TAHUN 2027'],['','EXIST GB 1'],['BIAYA TAHUN 2027'],['','EXIST GB 1'],['MCM TAHUN 2027'],['','EXIST GB 1']]);
for(const row of [8,10,12])for(let c=2;c<=15;c++)edp[X.utils.encode_cell({r:row-1,c})]={t:'s',v:'',z:'#,##0'};
const report=X.utils.aoa_to_sheet([['MCM KONIMEX'],['No','Parameter'],[],['','GB 1',100,50,0,0,0,'','','']]);
for(const col of ['H','I','J'])report[col+'4'].z='0.00%';
const book={allowEmptyReport:true,SheetNames:['LAPORAN','REVENUE EDP MNJ'],Sheets:{LAPORAN:report,'REVENUE EDP MNJ':edp}};
w.fillSimulationMcmFormulas(book);assert.equal(edp.C2.v,123);assert.equal(edp.C4.v,23);assert.equal(edp.C12.f,'C8-C10');assert.equal(edp.C12.v,0);
w.fillEmptyReportNumbers(book);w.fillSimulationReportFormulas(book);
assert.equal(report.H4.f,'IFERROR(G4/F4,0)');assert.equal(report.H4.v,0);assert.equal(report.J4.f,'IFERROR(G4/D4-1,0)');
const original=JSON.stringify(book),out=X.read(w.writeMtmOds(book),{type:'array',cellFormula:true});
assert.equal(out.Sheets['REVENUE EDP MNJ'].C12.f,'C8-C10');assert.equal(out.Sheets['REVENUE EDP MNJ'].C2.v,123);assert.equal(out.Sheets.LAPORAN.H4.v,0);assert.equal(JSON.stringify(book),original);
const strict=structuredClone(book);strict.allowEmptyReport=false;strict.Sheets.LAPORAN.H4={t:'s',v:'',z:'0.00%'};w.fillEmptyReportNumbers(strict);w.fillSimulationReportFormulas(strict);assert.equal(strict.Sheets.LAPORAN.H4.v,'');assert.ok(!strict.Sheets.LAPORAN.H4.f);
// Native sheets can repeat rows/cells; zero only the requested blank positions.
const nativeBook={SheetNames:['Dummy'],Sheets:{Dummy:X.utils.aoa_to_sheet([['Synthetic']])}};
const nativeZip=X.CFB.read(new Uint8Array(X.write(nativeBook,{type:'array',bookType:'ods'})),{type:'array'});
const nativeEntry=X.CFB.find(nativeZip,'content.xml');let nativeXml=new TextDecoder().decode(nativeEntry.content);
nativeXml=nativeXml.replace(/<table:table\b[^>]*>[\s\S]*?<\/table:table>/,'<table:table table:name="Dummy"><table:table-row table:number-rows-repeated="10"><table:table-cell table:number-columns-repeated="2"/><table:table-cell office:value-type="float" office:value="123"><text:p>123</text:p></table:table-cell></table:table-row></table:table>');
X.CFB.utils.cfb_add(nativeZip,'content.xml',new TextEncoder().encode(nativeXml));
w.fillSimulationNativeZeros({allowEmptyReport:true,Sheets:{Dummy:{B3:{t:'n',v:0},C3:{t:'n',v:0}}}},nativeZip);
const nativeRead=X.read(X.CFB.write(nativeZip,{type:'array',fileType:'zip'}),{type:'array'}).Sheets.Dummy;
assert.equal(nativeRead.B3.v,0);assert.equal(nativeRead.C3.v,123);assert.equal(nativeRead.C2.v,123);assert.ok(!nativeRead.B2||nativeRead.B2.v==='');
// The 2027 UI exits before loading chart workbooks.
const html=fs.readFileSync('dashboard/Revenue SO(RP).html','utf8'),chart={innerHTML:''};let loads=0;
const fragment=html.slice(html.indexOf('  async function renderChart()'),html.indexOf('  $("downloadChart").onclick'));
const ctx={st:{period:'2027-10',tab:'Corporate'},window:{PortalAccess:{}},$:()=>chart,getChartWorkbook:()=>{loads++;throw Error('Chart must be skipped');}};
vm.createContext(ctx);vm.runInContext('let reportChartToken=0;'+fragment,ctx);
(async()=>{await ctx.renderChart();assert.equal(loads,0);assert.match(chart.innerHTML,/Mode uji unduhan 2027/);console.log('PASS 2027 simulation: missing values zero, 2026 real fixture amounts retained, MCM/ratio formulas survive ODS, source untouched, normal mode untouched, no chart load.');})().catch(e=>{console.error(e);process.exitCode=1;});
