// Synthetic sheets only: no API, database or private workbooks.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const window={XLSX:X},context={window,location:{protocol:'https:',hostname:'example.test'},document:{currentScript:{src:'https://example.test/dashboard/report-templates.js'}},URL,URLSearchParams,TextEncoder,TextDecoder,Uint8Array};
vm.runInNewContext(fs.readFileSync('dashboard/mtm-appendix.js','utf8'),context);
vm.runInNewContext(fs.readFileSync('dashboard/report-templates.js','utf8'),context);
for(const native of [false,true]){
 const book=X.utils.book_new(),s=X.utils.aoa_to_sheet([
  ['BIAYA OPERASIONAL – RP (000)',2026,'',2025],['','RP','KUMULATIF','RP','KUMULATIF'],
  ['JAN',1234567.89,1234567.89,-98765.43,0],['FEB',100.75,1234668.64,200.5,200.5],
  ['TOTAL (FY)',1234668.64],['KUMULATIF S/D FEB (YTD)',1234668.64]
 ]);
 s.B4.f='SUM(B3,100.75)';s.B3.z='0.00';s.B1.z='0';s['!merges']=[{s:{r:0,c:1},e:{r:0,c:2}}];
 X.utils.book_append_sheet(book,s,'BOD BI.Opr');X.utils.book_append_sheet(book,X.utils.aoa_to_sheet([['OTHER',42.25]]),'OTHER');
 if(native){const zip=X.CFB.read(X.write(book,{type:'base64',bookType:'ods',cellStyles:true}),{type:'base64'});X.CFB.utils.cfb_add(zip,'styles.xml',new TextEncoder().encode('<office:document-styles xmlns:office="urn:oasis:names:tc:opendocument:xmlns:office:1.0"><office:styles/></office:document-styles>'));book.bodBiOprNativeOds=X.CFB.write(zip,{type:'base64',fileType:'zip'});}
 const original=JSON.stringify(book.Sheets),out=window.writeMtmOds(book),read=X.read(out,{type:'array',cellNF:true,cellFormula:true});
 const result=read.Sheets['BOD BI.Opr'];
 for(const address of ['B3','C3','D3','E3','B4','C4','D4','E4','B5','B6']){
  assert.equal(result[address].v,s[address].v,'Stored precision unchanged');
  assert.equal(X.utils.format_cell(result[address]),Number(s[address].v).toLocaleString('en-US',{maximumFractionDigits:0}),address+' display');
 }
 assert.equal(result.B4.f,s.B4.f);assert.equal(X.utils.format_cell(result.B1),'2026');
 assert.equal(read.Sheets.OTHER.B1.v,42.25);assert.equal(JSON.stringify(book.Sheets),original);
 const zip=X.CFB.read(new Uint8Array(out),{type:'array'}),xml=new TextDecoder().decode(X.CFB.find(zip,'content.xml').content);
 assert(xml.includes('number:grouping="true"'));assert(xml.includes('number:decimal-places="0"'));
 assert(xml.includes('<text:p>1,234,568</text:p>'));
}
console.log('PASS BOD BI.Opr download: grouped commas, zero decimals, negative/zero values, FY/YTD, native ODS and fallback, formulas/precision/year/other sheets preserved.');
