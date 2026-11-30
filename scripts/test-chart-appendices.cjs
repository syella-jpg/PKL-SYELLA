const fs=require('fs'),vm=require('vm'),assert=require('assert');
(async()=>{
const html=fs.readFileSync('dashboard/Revenue SO(RP).html','utf8'),start=html.indexOf('    if (!pharmaOnly) {\n      if (!options.chartOnly)'),end=html.indexOf('    try { await replaceUnitTemplateSheet',start);assert(start>0&&end>start);
const block=html.slice(start,end),calls=[],context={pharmaOnly:false,workbook:{},selectedPeriod:'2026-09',toast:()=>{throw new Error('Background toast');}};
for(const name of ['replaceDaftarTemplateSheet','replaceServiceLevelSheet','replaceLaunchTemplateSheet','replaceBodJmlSdmTemplateSheet','replaceBodBiReportSheets','replaceIBTemplateSheet'])context[name]=async()=>{calls.push(name);if(name==='replaceServiceLevelSheet')calls.push('DOI/BRANCH/NEAR ED');};
vm.createContext(context);vm.runInContext('this.run=async function(options){'+block+'};',context);
await context.run({chartOnly:true});assert.deepEqual(calls,['replaceIBTemplateSheet'],'Charts keep IB but do not fetch optional report-only appendices');calls.length=0;
await context.run({chartOnly:false});assert(calls.includes('DOI/BRANCH/NEAR ED')&&calls.includes('replaceIBTemplateSheet'),'Full export retains appendices');
const source=fs.readFileSync('dashboard/report-templates.js','utf8'),a=source.indexOf('  global.replaceBranchAvailabilitySheet=async function'),b=source.indexOf('  global.replaceDoiReportSheet=',a);
const global={toast:()=>{throw new Error('Stale request must not show toast');},readDoiReportPreview:()=>({Sheets:{'BRANCH AVAILABILITY':{}}})},requests=[];
const c={global,apiBase:'http://dummy.invalid/',URLSearchParams,fetchReportApi:async url=>{requests.push(url);return{ok:true,json:async()=>({success:true,base64:'DUMMY',source:{has_upload:false,period:'2026-09'}})};}};
vm.createContext(c);vm.runInContext(source.slice(a,b),c);const book={Sheets:{},SheetNames:[]};await global.replaceBranchAvailabilitySheet(book,'2026-09');assert(requests[0].includes('period=2026-09'));assert.equal(book.branchAvailabilitySource.has_upload,false);assert(book.Sheets['BRANCH AVAILABILITY']);
console.log('PASS chart skips optional appendix requests, full export retains them; branch request uses supplied period and missing/stale requests do not show background toasts. Dummy only, no network/DB.');
})().catch(e=>{console.error(e);process.exitCode=1;});
