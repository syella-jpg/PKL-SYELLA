// Synthetic sheets only. No API, database or uploaded workbook access.
const fs=require('fs'),vm=require('vm'),assert=require('node:assert/strict');
const X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const ctx={window:{XLSX:X},URL,URLSearchParams,TextEncoder,TextDecoder,Uint8Array,location:{protocol:'file:',hostname:''},document:{}};
vm.runInNewContext(fs.readFileSync('dashboard/report-templates.js','utf8'),ctx);
const g=ctx.window,months=['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'];
for(const month of [1,10,12]){
 const period='2026-'+String(month).padStart(2,'0'),rows=[],source=[],locations={};
 for(const year of [2025,2026]){
  source.push(['','BIAYA PROMOSI MNJ TH '+year],['','ETHICAL','',...Array(12).fill(20)]);
  for(const kind of ['REVENUE TAHUN','TARGET BIAYA','BIAYA TAHUN','MCM TAHUN']){
   rows.push([kind+' '+year],['','Parameter','YTD',...months,'TOTAL']);
   locations[kind+' '+year]=rows.length+1;
   rows.push(['','TOTAL ETHICAL',0,...Array(12).fill(kind==='REVENUE TAHUN'?100:0),0],[]);
  }
 }
 const empty=X.utils.aoa_to_sheet([]),staged={SheetNames:['REVENUE EDP MNJ','BOD MNJ'],Sheets:{'REVENUE EDP MNJ':empty,'BOD MNJ':X.utils.aoa_to_sheet(source)}};
 // Existing early calculation cannot find ETHICAL in the staged empty EDP.
 g.refreshEdpEthicalCalculations(staged,period);
 const edp=X.utils.aoa_to_sheet(rows),book={reportPeriod:period,SheetNames:staged.SheetNames,Sheets:{'BOD MNJ':staged.Sheets['BOD MNJ'],'REVENUE EDP MNJ':edp}};
 g.formulaEdpYtdAndTotals(edp,period);
 const originalRevenue=Object.fromEntries(Object.entries(edp).filter(([address])=>[locations['REVENUE TAHUN 2025'],locations['REVENUE TAHUN 2026']].some(row=>new RegExp('^[C-P]'+row+'$').test(address))).map(([address,cell])=>[address,JSON.stringify(cell)]));
 g.refreshEdpEthicalCalculations(book,period);
 for(const year of [2025,2026]){
  for(const kind of ['TARGET BIAYA','BIAYA TAHUN']){
   const r=locations[kind+' '+year];assert.equal(edp['C'+r].v,20*month);assert.equal(edp['P'+r].v,240);assert.equal(edp['C'+r].f,'SUM(D'+r+':'+X.utils.encode_col(month+2)+r+')');
  }
  const r=locations['MCM TAHUN '+year];assert.equal(edp['D'+r].v,80);assert.equal(edp['C'+r].v,80*month);assert.equal(edp['P'+r].v,960);
 }
 for(const [address,value] of Object.entries(originalRevenue))assert.equal(JSON.stringify(edp[address]),value,'Revenue remains unchanged');
 const out=X.read(X.write(book,{type:'array',bookType:'ods'}),{type:'array',cellFormula:true});
 assert.equal(out.Sheets['REVENUE EDP MNJ']['C'+locations['BIAYA TAHUN 2026']].v,20*month);
 assert.equal(out.Sheets['REVENUE EDP MNJ']['P'+locations['MCM TAHUN 2025']].v,960);
}
const page=fs.readFileSync('dashboard/Revenue SO(RP).html','utf8');
assert(page.indexOf('window.refreshEdpEthicalCalculations(workbook, selectedPeriod);')>page.indexOf('await requireLate([0,1]);'));
assert(page.indexOf('window.refreshEdpEthicalCalculations(workbook, selectedPeriod);')<page.indexOf('if (!pharmaOnly) fillMcmEthicalTarget(workbook, selectedPeriod);'));
console.log('PASS staged BOD/EDP: ETHICAL costs and budgets 2025/2026, January/October/December YTD and FY, MCM revenue minus costs, ODS values/formulas and unchanged revenue.');
