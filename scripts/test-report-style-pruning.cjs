// Generated ODS only. No network/database/private files.
const fs=require('fs'),vm=require('vm'),assert=require('assert/strict'),X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const window={XLSX:X};vm.runInNewContext(fs.readFileSync('dashboard/report-templates.js','utf8'),{window,location:{protocol:'https:',hostname:'synthetic.test'},document:{currentScript:{src:'https://synthetic.test/dashboard/report-templates.js'}},URL,URLSearchParams,TextEncoder,TextDecoder,Uint8Array});
const book=X.utils.book_new();X.utils.book_append_sheet(book,X.utils.aoa_to_sheet([['Dummy',1234],['Negative',-50],['Zero',0]]),'SYNTHETIC');book.Sheets.SYNTHETIC.B1.z='#,##0';book.Sheets.SYNTHETIC.B2.z='#,##0';book.Sheets.SYNTHETIC.B3.f='SUM(B1:B2)';
const zip=X.CFB.read(new Uint8Array(X.write(book,{type:'array',bookType:'ods'})),{type:'array'});const content=X.CFB.find(zip,'content.xml');let xml=new TextDecoder().decode(content.content);
const unused=Array.from({length:5000},(_,i)=>'<number:number-style style:name="Unused'+i+'"><number:number number:decimal-places="0" number:min-integer-digits="1"/><style:map style:condition="value()&gt;0" style:apply-style-name="UnusedBase"/></number:number-style>').join('');
xml=xml.replace('</office:automatic-styles>',unused+'</office:automatic-styles>');X.CFB.utils.cfb_add(zip,'content.xml',new TextEncoder().encode(xml));const bytes=X.CFB.write(zip,{type:'base64',fileType:'zip',compression:true});
let start=performance.now();const expected=X.read(bytes,{type:'base64',cellFormula:true,cellStyles:true,cellNF:true});const full=performance.now()-start;
let cleaned='';const nativeWrite=X.CFB.write;X.CFB.write=function(cfb,options){const entry=X.CFB.find(cfb,'content.xml');if(entry)cleaned=new TextDecoder().decode(entry.content);return nativeWrite.call(this,cfb,options);};
let actual,pruned;try{start=performance.now();actual=window.readReportSpreadsheet(bytes,{type:'base64',cellFormula:true,cellStyles:true,cellNF:true});pruned=performance.now()-start;}finally{X.CFB.write=nativeWrite;}
assert(!cleaned.includes('style:name="Unused'),'Unused number styles removed only from parsing copy');
assert.deepEqual(actual.Sheets,expected.Sheets,'Parsed values, formulas, styles and formats remain identical');
const original=X.CFB.find(X.CFB.read(bytes,{type:'base64'}),'content.xml');assert(new TextDecoder().decode(original.content).includes('style:name="Unused4999"'),'Native source is preserved for export');
console.log(`PASS 5000 unused ODS styles pruned with exact worksheet parity and native source unchanged. Synthetic parse: normal ${full.toFixed(1)}ms; pruned ${pruned.toFixed(1)}ms.`);
