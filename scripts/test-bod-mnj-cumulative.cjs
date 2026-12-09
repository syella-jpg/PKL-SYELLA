const fs=require('fs'),vm=require('vm'),assert=require('node:assert/strict');
const source=fs.readFileSync('dashboard/report-templates.js','utf8');
const start=source.indexOf('  global.convertBodMnjCumulativeToMonthly =');const end=source.indexOf('  global.formatBodMnjDownloadNumbers =',start);
const global={XLSX:require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js')};vm.runInNewContext(source.slice(start,end),{global});
const sheet=global.XLSX.utils.aoa_to_sheet([['','PARAMETER','S/D MAR','JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'],['','TARGET',0,100,250,400],['','AKTUAL',0,80,200,320],['','%',0,.8,.8,.8]]);
global.convertBodMnjCumulativeToMonthly(sheet);global.populateBodMnjYtd(sheet,'2026-03');
for(const [a,v]of Object.entries({D2:100,E2:150,F2:150,C2:400,D3:80,E3:120,F3:120,C3:320,C4:.8}))assert.equal(sheet[a].v,v,a);
assert.equal(sheet.G2.v,'','Missing cumulative input stays blank');
console.log('PASS browser report cumulative -> monthly differences and YTD, percent ratios; invented values only.');
for(const month of [10,11]){
 const rows=[['','PARAMETER','S/D BULAN','JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'],['','TARGET',0,...Array.from({length:12},(_,i)=>(i+1)*100)],['','AKTUAL',0,...Array.from({length:12},(_,i)=>(i+1)*80)]];
 const s=global.XLSX.utils.aoa_to_sheet(rows);global.convertBodMnjCumulativeToMonthly(s);global.populateBodMnjYtd(s,`2026-${month}`);
 assert.equal(s.M3.v,80,'October is monthly difference');assert.equal(s.N3.v,80,'November is monthly difference');assert.equal(s.C3.v,month*80,'YTD stays cumulative');
}
console.log('PASS October/November report differences and selected-period YTD.');
