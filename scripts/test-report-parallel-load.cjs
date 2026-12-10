const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
const html=fs.readFileSync('dashboard/Revenue SO(RP).html','utf8');
const start=html.indexOf('    const coreSheetJobs = [');
const end=html.indexOf('    if (!pharmaOnly) {\n      if (!options.chartOnly)',start);
assert(start>0&&end>start);
const batch=html.slice(start,end);
async function scenario(pharmaOnly,fail){
 const workbook={Sheets:{}},started=[],release={},messages=[];
 const loader=name=>async()=>{started.push(name);await new Promise((resolve,reject)=>release[name]=()=>fail===name?reject(Error('Synthetic failure')):resolve());workbook.Sheets[name]={value:name};};
 const ctx={workbook,pharmaOnly,options:{chartOnly:true},selectedPeriod:'2026-10',Promise,toast:message=>messages.push(message),replaceUnitTemplateSheet:loader('UNIT'),replaceEdpTemplateSheet:loader('EDP'),replaceIBTemplateSheet:loader('IB'),replaceMtmTemplateSheet:loader('MTM')};
 const run=vm.runInNewContext('(async()=>{'+batch+'return "ready";})()',ctx);
 await Promise.resolve();await Promise.resolve();
 assert.deepEqual(started,pharmaOnly?['UNIT','EDP']:['UNIT','EDP','IB','MTM']);assert.equal(Object.keys(workbook.Sheets).length,0,'All reads start before any is released');
 Object.values(release).forEach(done=>done());const result=await run;
 if(fail){assert.equal(result,undefined);assert.deepEqual(messages,['Synthetic failure']);}else{assert.equal(result,'ready');assert.equal(Object.keys(workbook.Sheets).length,started.length);}
}
(async()=>{await scenario(false);await scenario(true);await scenario(false,'IB');console.log('PASS concurrent independent sheet loads, all-settled barrier, restricted account scope and failure handling. Synthetic promises only.');})().catch(e=>{console.error(e);process.exitCode=1;});
