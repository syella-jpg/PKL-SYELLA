const assert=require('assert'),fs=require('fs'),X=require(process.argv[2]||'../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js'),{toOpenFormula,fixReportFormulaReferences}=require('../dashboard/ods-formula-references.js');
assert.equal(toOpenFormula("'ETHICAL'!C17/1000"),"of:=[$'ETHICAL'.C17]/1000");
assert.equal(toOpenFormula("SUM('REVENUE EDP MNJ'!$A$1:$A$2)"),"of:=SUM([$'REVENUE EDP MNJ'.$A$1:.$A$2])");
assert.equal(toOpenFormula('IF(A1="A1,B2",LOG10(B2),SUM(C1:C3))'),'of:=IF([.A1]="A1,B2";LOG10([.B2]);SUM([.C1:.C3]))');
assert.equal(toOpenFormula("'O''Brien'!A1+2"),"of:=[$'O''Brien'.A1]+2");
const b=X.utils.book_new(),main=X.utils.aoa_to_sheet([['dummy report']]);main.C17={t:'n',v:7};
main.C43={t:'n',v:0,f:"'ETHICAL'!C17/1000",z:'#,##0'};main.D43={t:'n',v:0,f:"SUM('REVENUE EDP MNJ'!$A$1:$A$2)"};main.E43={t:'s',v:'69 – 75',f:'DOI!C25'};main.F43={t:'n',v:0,f:'C17+2'};main['!ref']='A1:F43';
const ethical={C17:{t:'n',v:100000},'!ref':'A1:C17'},edp=X.utils.aoa_to_sheet([[10],[20]]),doi={C25:{t:'s',v:'69 – 75'},'!ref':'A1:C25'};
for(const [name,sheet] of [['LAPORAN',main],['ETHICAL',ethical],['REVENUE EDP MNJ',edp],['DOI',doi]])X.utils.book_append_sheet(b,sheet,name);
const snapshot=JSON.stringify(b),raw=X.write(b,{type:'array',bookType:'ods'}),zip=X.CFB.read(new Uint8Array(raw),{type:'array'});
const before=new TextDecoder().decode(X.CFB.find(zip,'content.xml').content);fixReportFormulaReferences(b,zip,X);const after=new TextDecoder().decode(X.CFB.find(zip,'content.xml').content);
assert(!/table:formula="[^"]*</.test(after),'Formula attributes contain no raw XML markup');
assert.equal(JSON.stringify(b),snapshot,'Workbook values/formulas/styles unchanged');
const removeFormula=s=>s.replace(/ table:formula="[^"]*"/g,'');assert.equal(removeFormula(after),removeFormula(before),'Only formula attributes changed in export');
for(const name of ['ETHICAL','REVENUE EDP MNJ','DOI']){const table=s=>(s.match(/<table:table\b[^>]*>[\s\S]*?<\/table:table>/g)||[]).find(t=>t.startsWith('<table:table table:name="'+name+'"'));assert.equal(table(after),table(before),'Source sheet unchanged');}
fs.writeFileSync('/tmp/dummy-ods-formula-references.ods',Buffer.from(X.CFB.write(zip,{type:'array',fileType:'zip',compression:true})));
console.log('PASS OpenFormula sheet/cell/range references, absolute addresses, quoted names, strings, functions; only exported formula attributes changed. Dummy ODS ready for Calc.');

// Native ODS compresses equal blank cells/rows. Apply each formula to its own position.
const compressed=X.CFB.utils.cfb_new();
X.CFB.utils.cfb_add(compressed,'content.xml',new TextEncoder().encode('<office:document-content><table:table table:name="RAW"><table:table-row table:number-rows-repeated="4"><table:table-cell table:number-columns-repeated="5" table:style-name="kept" office:value-type="float" office:value="0"/></table:table-row></table:table></office:document-content>'));
fixReportFormulaReferences({Sheets:{RAW:{B2:{f:'A2+1'},D2:{f:'C2+2'},C4:{f:'B4+3'}}}},compressed,X);
const expanded=new TextDecoder().decode(X.CFB.find(compressed,'content.xml').content);
let rr=0,seen={};
for(const row of expanded.match(/<table:table-row\b[^>]*>[\s\S]*?<\/table:table-row>/g)){
 let cc=0;const nr=Number(row.match(/number-rows-repeated="(\d+)"/)?.[1]||1);
 for(const cell of row.match(/<table:table-cell\b[^>]*\/>/g)){
  const nc=Number(cell.match(/number-columns-repeated="(\d+)"/)?.[1]||1),f=cell.match(/table:formula="([^"]*)"/)?.[1];
  assert(cell.includes('table:style-name="kept"'));assert(cell.includes('office:value="0"'));
  for(let r=rr;r<rr+nr;r++)for(let c=cc;c<cc+nc;c++)if(f)seen[X.utils.encode_cell({r,c})]=f;
  cc+=nc;
 }assert.equal(cc,5);rr+=nr;
}
assert.equal(rr,4);assert.deepEqual(seen,{B2:'of:=[.A2]+1',D2:'of:=[.C2]+2',C4:'of:=[.B4]+3'});
console.log('PASS sparse repeated native ODS cells/rows: exact formula positions, neighbors, cached values and styles preserved.');
