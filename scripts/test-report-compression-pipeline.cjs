// Synthetic workbook only; compare ZIP contents, never private files or APIs.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const Base=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
function setup(mtm,report){
 const writes=[],X={...Base,CFB:{...Base.CFB,write(zip,options){writes.push(!!options.compression);return Base.CFB.write(zip,options);}}};
 const win={XLSX:X},context={window:win,location:{protocol:'https:',hostname:'example.test'},document:{currentScript:{src:'https://example.test/dashboard/report-templates.js'}},URL,TextEncoder,TextDecoder,Uint8Array};
 vm.createContext(context);vm.runInContext(mtm,context);vm.runInContext(report,context);return {win,writes};
}
const mtm=fs.readFileSync('dashboard/mtm-appendix.js','utf8'),report=fs.readFileSync('dashboard/report-templates.js','utf8');
const previous=process.argv[2]&&process.argv[3]?setup(fs.readFileSync(process.argv[2],'utf8'),fs.readFileSync(process.argv[3],'utf8')):null;
const current=setup(mtm,report),rows=[['Synthetic', 'Achievement', 'Total']];
for(let r=1;r<=3500;r++)rows.push(['Product '+r,r/10000,r*1234.5]);
const sheet=Base.utils.aoa_to_sheet(rows);for(let r=2;r<=rows.length;r++){sheet['B'+r].z='0.0%';sheet['C'+r].z='#,##0';}
sheet.C2.f='SUM(C3:C4)';sheet.C2.v=8641.5;
const book={SheetNames:['MTM'],Sheets:{MTM:sheet}},before=JSON.stringify(book);
const start=performance.now(),buffer=current.win.writeMtmOds(book),elapsed=performance.now()-start;
assert.equal(current.writes.filter(Boolean).length,1,'Compress the final ZIP once');
assert.equal(JSON.stringify(book),before,'Input workbook unchanged');
if(previous){
 const t=performance.now(),old=previous.win.writeMtmOds(book),oldElapsed=performance.now()-t;
 const entries=buffer=>{const zip=Base.CFB.read(new Uint8Array(buffer),{type:'array'});return Object.fromEntries(zip.FullPaths.map((p,i)=>[p,Buffer.from(zip.FileIndex[i].content||[])]).filter(([p])=>p.endsWith('.xml')||p.endsWith('/mimetype')));};
 assert.deepEqual(entries(buffer),entries(old),'All uncompressed XML/formulas/styles match before optimization');
 console.log(`PASS identical ODS XML and styles: baseline ${oldElapsed.toFixed(0)}ms, optimized ${elapsed.toFixed(0)}ms; compressed writes ${previous.writes.filter(Boolean).length} -> 1.`);
}else console.log(`PASS one final compression, immutable source, 3500-row synthetic export ${elapsed.toFixed(0)}ms.`);
const out=Base.read(buffer,{type:'array',cellFormula:true});assert.equal(out.Sheets.MTM.C2.f,'SUM(C3:C4)');assert.equal(out.Sheets.MTM.B2.v,sheet.B2.v);
