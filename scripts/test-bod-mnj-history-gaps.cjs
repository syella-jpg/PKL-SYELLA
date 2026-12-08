const fs=require('fs'),vm=require('vm'),assert=require('assert/strict'),XLSX=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const c={window:{XLSX},URL,location:{protocol:'file:'},document:{}};vm.createContext(c);vm.runInContext(fs.readFileSync('dashboard/report-templates.js','utf8'),c);
function make(offset=0){const rows=Array.from({length:offset},()=>[]);rows.push(['','SALES MNJ TH 2025'],['','','S/D OKTOBER',...['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'],'TOTAL REALISASI'],['','GB 1']);return XLSX.utils.aoa_to_sheet(rows);}
const selected=make(),annual=make(3),r=3,ar=6;
for(let i=0;i<12;i++)annual[XLSX.utils.encode_cell({r:ar-1,c:i+3})]={t:'n',v:i+1};
annual['P'+ar]={t:'n',v:78};selected['D'+r]={t:'n',v:99};selected['E'+r]={t:'n',v:0};selected['N'+r]={t:'n',v:900};selected['P'+r]={t:'n',v:10};
const sourceBefore=JSON.stringify(annual);
c.window.mergeBodMnjAnnualTotals(selected,annual,10);
assert.equal(selected.D3.v,99);assert.equal(selected.E3.v,0);assert.equal(selected.F3.v,3);assert.equal(selected.M3.v,10);assert.equal(selected.N3.v,11);assert.equal(selected.O3.v,12);assert.equal(selected.P3.v,78);
c.window.populateBodMnjYtd(selected,'2025-10');assert.equal(selected.C3.v,151);assert.match(selected.C3.f,/D3:M3/);
assert.equal(JSON.stringify(annual),sourceBefore);
const emptyAnnual=make();emptyAnnual.P3={t:'s',v:''};c.window.mergeBodMnjAnnualTotals(selected,emptyAnnual,10);assert.equal(selected.P3.v,78);assert.equal(selected.N3.v,11);
console.log('PASS synthetic 2025 BOD history: missing Jan–Oct restored, populated values and zero preserved, Nov–Dec/FY restored, YTD refreshed, empty archive cannot erase data, moved rows and source preserved.');
