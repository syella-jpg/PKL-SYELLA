// Generated spreadsheet only; no API/database/private files.
const assert=require('assert/strict'),X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const book=X.utils.book_new();X.utils.book_append_sheet(book,X.utils.aoa_to_sheet([['Dummy',1234],['Negative',-12],['Zero',0]]),'SYNTHETIC');
book.Sheets.SYNTHETIC.B1.z='#,##0';book.Sheets.SYNTHETIC.B2.z='#,##0';
const base=X.write(book,{type:'array',bookType:'ods'}),zip=X.CFB.read(new Uint8Array(base),{type:'array'}),entry=X.CFB.find(zip,'content.xml');let xml=new TextDecoder().decode(entry.content);
const styles=Array.from({length:3000},(_,i)=>'<number:number-style style:name="Heavy'+i+'"><number:number number:decimal-places="0" number:min-integer-digits="1"/><style:map style:condition="value()'+['&gt;0','&lt;0','=0'][i%3]+'" style:apply-style-name="N0"/></number:number-style>').join('');
xml=xml.replace('</office:automatic-styles>',styles+'</office:automatic-styles>');X.CFB.utils.cfb_add(zip,'content.xml',new TextEncoder().encode(xml));const bytes=X.CFB.write(zip,{type:'array',fileType:'zip',compression:true});
const warnings=[],original=console.error;let loaded;
try{console.error=(...args)=>warnings.push(args.join(' '));loaded=X.read(bytes,{type:'array',cellNF:true,cellFormula:true});}finally{console.error=original;}
assert.equal(warnings.length,3,'3000 duplicated unsupported style warnings collapse to one per distinct condition');
assert.equal(loaded.Sheets.SYNTHETIC.B1.v,1234);assert.equal(loaded.Sheets.SYNTHETIC.B2.v,-12);assert.equal(loaded.Sheets.SYNTHETIC.B3.v,0);assert.equal(loaded.Sheets.SYNTHETIC.B1.z,'#,##0');
console.log('PASS 3000 duplicate ODS style diagnostics reduced to 3; values/signs/zero and number format unchanged. Synthetic only.');
