const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const win={XLSX:X};vm.runInNewContext(fs.readFileSync('dashboard/report-templates.js','utf8'),{window:win,location:{protocol:'https:',hostname:'example.test'},document:{currentScript:{src:'https://example.test/dashboard/report-templates.js'}},URL,TextEncoder,TextDecoder,Uint8Array});
for(const year of [2025,2026,2027]){
 const headings=Array(17).fill('');headings[15]='TOTAL REALISASI';headings[16]='TARGET';
 const s=X.utils.aoa_to_sheet([headings,['','RP.000',year,'Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec',year,year],['','GB 1',year,1000000]]);
 for(const a of ['C2','P2','Q2','C3'])s[a].z='#,##0';
 win.formatBodMnjDownloadNumbers(s);
 for(const a of ['C2','P2','Q2'])assert.equal(X.utils.format_cell(s[a]),String(year));
 assert.equal(X.utils.format_cell(s.C3),year.toLocaleString('en-US'));
 const b={SheetNames:['BOD MNJ'],Sheets:{'BOD MNJ':s}};const out=X.read(X.write(b,{type:'buffer',bookType:'ods',cellStyles:true}),{type:'buffer',cellNF:true});
 for(const a of ['C2','P2','Q2'])assert.equal(X.utils.format_cell(out.Sheets['BOD MNJ'][a]),String(year));
}
console.log('PASS report year headers 2025–2027 without grouping; monetary amounts retain grouping after ODS reopen.');
