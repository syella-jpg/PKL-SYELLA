const fs=require('fs'),vm=require('vm'),assert=require('node:assert/strict');
const html=fs.readFileSync('dashboard/Revenue SO(RP).html','utf8');
const start=html.indexOf('    const lateJobs = [');const end=html.indexOf('    if (!pharmaOnly) fillMcmEthicalTarget',start);
(async()=>{
 for(const pharmaOnly of [false,true]){
  const started=[],release={};const load=name=>async()=>{started.push(name);await new Promise(r=>release[name]=r);};
  const context={Promise,pharmaOnly,workbook:{},selectedPeriod:'2026-11',upbPending:{bj:{},nonBj:{}},replaceBodMnjTemplateSheet:load('bod'),replaceBodKxSellInSheet:load('kx'),replaceMnjReportSheet:load('mnj'),replaceUpbBjKxSheet:load('bj'),replaceUpbNonBjSheet:load('nonBj'),replaceUpbDistrSheet:load('distr'),replaceDataParetoUpbSheet:load('pareto')};
  const pending=vm.runInNewContext('(async()=>{'+html.slice(start,end)+'return requireLate;})()',context);await Promise.resolve();await Promise.resolve();
  assert.equal(started.length,pharmaOnly?2:7,'All independent sources start before a response');release.bod();release.kx();const requireLate=await pending;
  if(!pharmaOnly){let done=false;const barrier=requireLate([2,3,4,5,6]).then(()=>done=true);await Promise.resolve();assert(!done);for(const name of ['mnj','bj','nonBj','distr','pareto'])release[name]();await barrier;assert(done);}
 }
 console.log('PASS 7 independent export loaders start together, BOD calculation barrier, remaining-source barriers and Pharma scope. Synthetic promises only.');
})().catch(e=>{console.error(e);process.exitCode=1;});
