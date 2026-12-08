// Offline year-rollover regression. All API responses and amounts are synthetic.
const fs=require('fs'),vm=require('vm'),assert=require('node:assert/strict');
const X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const code=fs.readFileSync('dashboard/report-templates.js','utf8');
const encode=sheet=>X.write({SheetNames:['BOD MNJ'],Sheets:{'BOD MNJ':sheet}},{type:'base64',bookType:'xlsx'});
const book=()=>({SheetNames:['LAPORAN'],Sheets:{LAPORAN:X.utils.aoa_to_sheet([['Synthetic']])}});
function context(handler){
 const w={XLSX:X};
 vm.runInNewContext(code,{window:w,document:{},location:{protocol:'file:',hostname:''},URL,URLSearchParams,atob,structuredClone,Uint8Array,TextEncoder,TextDecoder,fetch:async url=>({ok:true,headers:{get:()=> 'application/json'},json:async()=>handler(new URL(url))})});return w;
}
(async()=>{
 // Missing current-year upload still includes a clean 2027 skeleton and actual 2026 block.
 const prior=X.utils.aoa_to_sheet([['','SALES MNJ TH 2026'],['','RP.000- PPN','S/D OKTOBER','JAN',...Array(10).fill(''),'DES'],['','ETHICAL',123,1,2,3,4,5,6,7,8,9,10,11,12]]);
 prior.P2={t:'s',v:'TOTAL REALISASI'};prior.P3={t:'n',v:78};prior['!ref']='A1:P3';
 X.utils.sheet_add_aoa(prior,[['','BIAYA PROMOSI MNJ TH 2026'],['','RP.000- PPN','S/D OKTOBER','JAN',...Array(10).fill(''),'DES','TOTAL REALISASI','TARGET'],['','ETHICAL',55,1,2,3,4,5,6,7,8,9,10,11,12,78,100]],{origin:'A5'});
 prior.O2.v='DES';prior.O6.v='DES';
 const annual=structuredClone(prior);annual.M3.v=777;annual.P3.v=900;annual.P7.v=900;
 const w=context(()=>({success:true,data:{base64:encode(prior)}}));
 const missing=context(url=>({success:true,data:url.searchParams.get('period').startsWith('2027')?null:{base64:encode(url.searchParams.get('period').endsWith('-12')?annual:prior)}}));
 const b=book();await missing.replaceBodMnjTemplateSheet(b,'2027-10');
 assert.ok(b.Sheets['BOD MNJ']);assert.equal(b.reportPeriod,'2027-10');
 const rows=X.utils.sheet_to_json(b.Sheets['BOD MNJ'],{header:1,defval:''});
 assert.ok(rows.some(r=>r.some(v=>/SALES\s+MNJ\s+TH\s*2027/.test(String(v)))));assert.ok(rows.some(r=>r.some(v=>/SALES\s+MNJ\s+TH\s*2026/.test(String(v)))));
 const priorTop=rows.findIndex(r=>r.includes('SALES MNJ TH 2026'));
 assert.equal(rows[priorTop+2][12],10);assert.equal(rows[priorTop+2][15],900);
 vm.runInNewContext(fs.readFileSync('dashboard/ratio-biaya-report.js','utf8'),{window:missing});
 missing.appendRatioBiayaReportTable(b,'2027-10');missing.fillRatioBiayaPriorActual(b,'2027-10');
 const ratioRows=X.utils.sheet_to_json(b.Sheets.LAPORAN,{header:1,defval:''});
 const ethical=ratioRows.find(r=>r[1]==='ETHICAL');assert.equal(ethical[2],900);assert.equal(ethical[3],55);
 const skeleton=missing.emptyBodMnjYear(2027);
 assert.ok(Object.values(skeleton).filter(c=>typeof c?.v==='number'&&c.v!==2027).every(c=>c.v===0));
 // IB: monthly/YTD comparison comes from the same month; FY uses December independently.
 const fields=['target','actual','targetFd','actualFd','newTarget','newActual','newTargetFd','newActualFd','mcmTarget','mcmActual'];
 const payload=amount=>({usdRate:16700,ytd:Object.fromEntries(fields.map(k=>[k,amount*10])),fullYear:Object.fromEntries(fields.map(k=>[k,amount*12])),...Object.fromEntries(fields.map(k=>[k,Array(12).fill(amount)]))});
 const ib=context(url=>({success:true,data:payload(url.searchParams.get('period')==='2026-12'?7:2)}));
 const current=book(),following=book();await ib.replaceIBTemplateSheet(current,'2026-10');await ib.replaceIBTemplateSheet(following,'2027-10');
 assert.equal(following.Sheets.IB.O49.v,current.Sheets.IB.O11.v);
 assert.equal(following.Sheets.IB.D49.v,current.Sheets.IB.D11.v);
 assert.equal(following.Sheets.IB.O67.v,current.Sheets.IB.O29.v);
 assert.equal(following.Sheets.IB.R49.v,84);
 // MNJ: a later snapshot must not replace the October comparison.
 const mnj=context(url=>{
  const period=url.searchParams.get('period'),source=X.utils.aoa_to_sheet([['Dummy MNJ']]);
  for(const r of [5,6,7,9,10,11,13,14,15])for(let m=0;m<12;m++)source[X.utils.encode_cell({r:r-1,c:m+3})]={t:'n',v:period==='2026-12'?7:2};
  source['!ref']='A1:O15';return {success:true,data:{base64:encode(source)}};
 });
 const mb=book();await mnj.replaceMnjReportSheet(mb,'2027-10');
 assert.equal(mb.Sheets.MNJ.N29.v,2);assert.equal(mb.Sheets.MNJ.C29.v,20);assert.equal(mb.Sheets.MNJ.Q29.v,84);
 // SDM: prior FY and prior YTD are both populated from their own periods.
 w.appendComplianceLevelReportTable=()=>{};
 const hr=book();w.appendOnTimeFormulationReportTable(hr,'2027-10');
 const count=(year,n)=>X.utils.aoa_to_sheet([['KETERANGAN','PLAN '+year,'REAL S/D BULAN INI'],['KX – Excluded Eth & Export',10,n],['KX – Ethical',20,n+1],['KX – Export',30,n+2],['TOTAL',60,n*3+3]]);
 hr.Sheets['BOD JML SDM']=count(2027,5);
 w.replaceBodJmlSdmTemplateSheet=async(b,p)=>{b.Sheets['BOD JML SDM']=count(2026,p.endsWith('-12')?10:7);};
 await w.fillHumanResourcesHeadcountActuals(hr,'2027-10');
 const total=hr.humanResourcesCostRange.first+6;
 assert.equal(hr.Sheets.LAPORAN[X.utils.encode_cell({r:total,c:2})].v,33);
 assert.equal(hr.Sheets.LAPORAN[X.utils.encode_cell({r:total,c:3})].v,24);
 assert.equal(hr.Sheets.LAPORAN[X.utils.encode_cell({r:total,c:4})].v,18);
 // ETHICAL MCM prior source must follow the report year.
 const mc=book();mc.reportPeriod='2027-10';mc.Sheets.LAPORAN=X.utils.aoa_to_sheet([['MCM KONIMEX'],['','ETHICAL',0,0]]);
 mc.Sheets['REVENUE EDP MNJ']=X.utils.aoa_to_sheet([['MCM TAHUN 2025'],['','','TOTAL','YTD OCT'],['','TOTAL ETHICAL',900,800],['MCM TAHUN 2026'],['','','TOTAL','YTD OCT'],['','TOTAL ETHICAL',120,100]]);
 w.fillReportMcmEthicalPrior(mc);assert.equal(mc.Sheets.LAPORAN.C2.v,120);assert.equal(mc.Sheets.LAPORAN.D2.v,100);
 for(const [exportBook,sheet,address,value] of [[b,'LAPORAN',X.utils.encode_cell({r:ratioRows.indexOf(ethical),c:3}),55],[following,'IB','O67',current.Sheets.IB.O29.v],[mb,'MNJ','C29',20]]){
  const bytes=X.write(exportBook,{type:'buffer',bookType:'ods'}),read=X.read(bytes,{type:'buffer',cellFormula:true});
  assert.equal(read.Sheets[sheet][address].v,value);
 }
 console.log('PASS 2027 rollover: BOD MNJ clean current + actual prior; IB/MNJ same-month vs December FY; SDM FY/YTD; ETHICAL MCM prior year. Synthetic APIs only.');
})().catch(e=>{console.error(e);process.exitCode=1;});
