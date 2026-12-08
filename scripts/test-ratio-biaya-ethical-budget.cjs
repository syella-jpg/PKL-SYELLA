// Synthetic shifted layouts verify header lookup, including explicit zero targets.
const fs=require('fs'),vm=require('vm'),assert=require('node:assert/strict');
const X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const window={XLSX:X};vm.runInNewContext(fs.readFileSync('dashboard/ratio-biaya-report.js','utf8'),{window});
for(const [year,offset,amount] of [[2026,24,125],[2027,3,300],[2027,8,0]]){
 const labels=['Total (Domestik + Export)','FARMASI','GB 1','GB 4','HCE','GB 2','GB 3','BISKUIT','CANDY','BIAYA CM','ETHICAL','IB'];
 const sheet=X.utils.aoa_to_sheet([['RATIO BIAYA (Biaya vs Selling in)'],[],[],...labels.map(v=>['',v])]);
 const source=X.utils.aoa_to_sheet([]);
 X.utils.sheet_add_aoa(source,[['BIAYA PROMOSI MNJ TH '+year],['','','TARGET'],['','ETHICAL',amount]],{origin:{r:offset,c:0}});
 source.Q27={t:'n',v:999999};source['!ref']='A1:Q40';
 const book={Sheets:{LAPORAN:sheet,'BOD MNJ':source,ETHICAL:{J14:{t:'n',v:1500000}}}};
 window.fillRatioBiayaBudget(book,year+'-10');
 assert.equal(sheet.F14.f,"'BOD MNJ'!C"+(offset+3)+"+ETHICAL!J14/1000");
 assert.equal(sheet.F14.v,amount+1500);assert.equal(sheet.F4.v,amount+1500);
}
console.log('PASS ETHICAL budget follows annual TARGET header and ETHICAL row; shifted 2026/2027 layouts and explicit zero.');
