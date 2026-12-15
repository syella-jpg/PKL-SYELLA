// Synthetic promises only: no API, DB, or real workbook.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const html=fs.readFileSync('dashboard/Revenue SO(RP).html','utf8');
const block=html.slice(html.indexOf('    const workbookSheetNames ='),html.indexOf('    const upbPending ='));
assert(html.indexOf('    const appendixPending =')<html.indexOf('const [targetData, currentTargetData] = await'),'Appendices start before first revenue barrier');
(async()=>{
 for(const [pharmaOnly,chartOnly]of [[false,false],[true,false],[false,true]]){
  const started=[],releases=[],workbook={Sheets:{LAPORAN:{kept:true}},SheetNames:['LAPORAN']};
  const load=name=>async staged=>{started.push(name);await new Promise(resolve=>releases.push(resolve));staged.Sheets[name]={v:42};staged[name+'Metadata']='native';};
  const ctx={pharmaOnly,options:{chartOnly},selectedPeriod:'2026-10',replaceDaftarTemplateSheet:load('DAFTAR'),replaceServiceLevelSheet:load('SERVICE LEVEL'),replaceLaunchTemplateSheet:load('LAUNCH'),replaceBodJmlSdmTemplateSheet:load('BOD JML SDM'),replaceBodBiReportSheets:load('BOD BI.Opr')};
  const result=vm.runInNewContext('(()=>{'+block+'return {stage:appendixWorkbook,pending:appendixPending};})()',ctx);
  assert.equal(started.length,pharmaOnly||chartOnly?0:5);
  assert.equal(JSON.stringify(workbook.Sheets),' {"LAPORAN":{"kept":true}}'.trim());
  releases.forEach(resolve=>resolve());if(result.pending){assert((await result.pending).every(r=>r.status==='fulfilled'));assert.equal(Object.keys(result.stage.Sheets).length,5);assert.equal(result.stage.DAFTARMetadata,'native');}
 }
 console.log('PASS appendix reads start during revenue fetch; separate stage, metadata retained, Pharma/chart-only scope preserved.');
})().catch(error=>{console.error(error);process.exitCode=1});
