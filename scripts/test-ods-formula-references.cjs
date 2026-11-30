const assert=require('assert'),fs=require('fs'),X=require('/tmp/target-sheetjs.js'),{toOpenFormula,fixReportFormulaReferences}=require('../dashboard/ods-formula-references.js');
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
