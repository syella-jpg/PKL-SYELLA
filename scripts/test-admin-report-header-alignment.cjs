// Synthetic report only; no network, database or private workbook.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
for(const user of ['admin 1','admin 2']){
 const win={XLSX:X,PortalAccess:{username:()=>user}},context={window:win,location:{protocol:'https:',hostname:'example.test'},document:{currentScript:{src:'https://example.test/dashboard/report-templates.js'}},URL,TextEncoder,TextDecoder,Uint8Array};
 vm.createContext(context);for(const p of ['mtm-appendix.js','report-templates.js'])vm.runInContext(fs.readFileSync('dashboard/'+p,'utf8'),context);
 const sheet=X.utils.aoa_to_sheet([
  ['REVENUE KONIMEX (SELLING OUT) - RP (000)'],
  ['No','Parameter','Target 2025','','Ach Last Year (2025)','','Target 2026',''],
  ['','','Full Year','YTD OKTOBER','Full Year','YTD OKTOBER','Full Year','YTD OKTOBER'],
  ['','CORPORATE',1234567,234567,345678,45678,999999,888888]
 ]);
 for(const [a,cell]of Object.entries(sheet))if(!a.startsWith('!')&&X.utils.decode_cell(a).r>=1)cell.s={border:{top:{style:'thin'},bottom:{style:'thin'},left:{style:'thin'},right:{style:'thin'}}};
 sheet.C4.f='SUM(D4,1000000)';sheet.C4.z='#,##0';sheet['!cols']=[{wch:5},{wch:30},...Array.from({length:6},()=>({wch:14}))];sheet['!rows']=[{hpt:24},{hpt:22},{hpt:18},{hpt:16}];
 sheet['!merges']=[{s:{r:1,c:2},e:{r:1,c:3}},{s:{r:1,c:4},e:{r:1,c:5}},{s:{r:1,c:6},e:{r:1,c:7}}];
 const book={SheetNames:['LAPORAN','OTHER'],Sheets:{LAPORAN:sheet,OTHER:X.utils.aoa_to_sheet([['Parameter',12],['body',42]])}},original=JSON.stringify(book);
 const zip=X.CFB.read(new Uint8Array(X.write(structuredClone(book),{type:'array',bookType:'ods',cellStyles:true})),{type:'array'}),before=new TextDecoder().decode(X.CFB.find(zip,'content.xml').content);
 win.centerReportDownloadHeaders(zip,book);
 const after=new TextDecoder().decode(X.CFB.find(zip,'content.xml').content);
 const tables=xml=>Array.from(xml.matchAll(/<table:table\b[^>]*>[\s\S]*?<\/table:table>/g),m=>m[0]);
 assert.equal(tables(after)[1],tables(before)[1],'Other sheet unchanged');
 const getRows=xml=>Array.from(tables(xml)[0].matchAll(/<table:table-row\b[^>]*>[\s\S]*?<\/table:table-row>/g),m=>m[0]);
 assert.equal(getRows(after)[0],getRows(before)[0],'Title unchanged');assert.equal(getRows(after)[3],getRows(before)[3],'All data values/formulas/formats/alignment unchanged');
 for(const r of [1,2]){
  const row=getRows(after)[r];assert(row.includes('table:style-name="ReportHeaderCentered'));
  const firstTwo=xml=>Array.from(xml.matchAll(/<table:table-cell\b[^>]*?(?:\/>|>[\s\S]*?<\/table:table-cell>)/g),m=>m[0]).slice(0,2);
  assert.deepEqual(firstTwo(row),firstTwo(getRows(before)[r]),'No/Parameter alignment unchanged');
 }
 assert.deepEqual(Array.from(after.matchAll(/<table:table-column\b[^>]*>/g),m=>m[0]),Array.from(before.matchAll(/<table:table-column\b[^>]*>/g),m=>m[0]));
 const exported=win.writeMtmOds(structuredClone(book)),saved=X.read(exported,{type:'array',cellFormula:true});
 assert.deepEqual(saved.Sheets.LAPORAN['!merges'],sheet['!merges']);assert.equal(saved.Sheets.LAPORAN.C4.f,sheet.C4.f);assert.equal(saved.Sheets.LAPORAN.C4.v,sheet.C4.v);assert.equal(JSON.stringify(book),original);
 const xml=new TextDecoder().decode(X.CFB.find(X.CFB.read(new Uint8Array(exported),{type:'array'}),'content.xml').content);assert(xml.includes('fo:text-align="center"'));assert(xml.includes('ReportHeaderCentered'));
 const headerStyles=Array.from(xml.matchAll(/<style:style\b[^>]*style:name="ReportHeaderCentered[^"]*"[^>]*>[\s\S]*?<\/style:style>/g),m=>m[0]);
 assert(headerStyles.length);for(const style of headerStyles){assert(style.includes('fo:border-left="0.6pt solid #36536B"'),'Header keeps left border');assert(style.includes('fo:border-bottom="0.6pt solid #36536B"'),'Header keeps bottom border');assert(style.includes('fo:text-align="center"'),'Header stays centered');}

}
console.log('PASS admin 1/2 final ODS: grouped headers centered; merged spans, data/formulas, dimensions, titles, No/Parameter and other sheets preserved.');
