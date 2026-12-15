const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
const html=fs.readFileSync('dashboard/Revenue SO(RP).html','utf8');
const start=html.indexOf('    const coreSheetJobs = [');const end=html.indexOf('    if (!pharmaOnly) {\n      if (!options.chartOnly)',start);const batch=html.slice(start,end);
async function scenario(pharmaOnly){
 const workbook={Sheets:{UNIT:{original:true}},SheetNames:['UNIT']},started=[],release={};
 const load=name=>async book=>{started.push(name);await new Promise(resolve=>release[name]=resolve);book.Sheets[name]={value:name};if(name==='BOD')book.sourceBod='synthetic';};
 const ctx={workbook,pharmaOnly,options:{chartOnly:false},selectedPeriod:'2025-04',Promise,toast:message=>{throw Error(message);},upbPending:{bj:null,nonBj:null},
 replaceUnitTemplateSheet:load('UNIT'),replaceEdpTemplateSheet:load('EDP'),replaceIBTemplateSheet:load('IB'),replaceMtmTemplateSheet:load('MTM'),
 replaceBodMnjTemplateSheet:load('BOD'),replaceBodKxSellInSheet:async book=>{assert.equal(book.Sheets.UNIT.value,'UNIT','BOD KX must wait for real UNIT');started.push('KX');book.Sheets.UNIT.updatedByKx=true;},
 replaceMnjReportSheet:load('MNJ'),replaceUpbBjKxSheet:load('BJ'),replaceUpbNonBjSheet:load('NONBJ'),replaceUpbDistrSheet:load('DISTR'),replaceDataParetoUpbSheet:load('PARETO')};
 for(const name of ['replaceDaftarTemplateSheet','replaceServiceLevelSheet','replaceLaunchTemplateSheet','replaceBodJmlSdmTemplateSheet','replaceBodBiReportSheets'])ctx[name]=async()=>{};
 const run=vm.runInNewContext('(async()=>{'+batch+'return {requireLate};})()',ctx);await Promise.resolve();await Promise.resolve();
 assert(started.includes('BOD')&&started.includes('UNIT'),'BOD and core start before either completes');assert(!started.includes('KX'));
 const early=pharmaOnly?['BOD']:['BOD','MNJ','BJ','NONBJ','DISTR','PARETO'];
 early.forEach(name=>release[name]());await Promise.resolve();await Promise.resolve();
 assert.equal(workbook.Sheets.BOD,undefined,'Early results are staged, not exposed to earlier report calculations');assert.equal(workbook.sourceBod,undefined);
 for(const name of pharmaOnly?['UNIT','EDP']:['UNIT','EDP','IB','MTM'])release[name]();
 const {requireLate}=await run;await requireLate([0,1]);assert.equal(workbook.Sheets.BOD.value,'BOD');assert.equal(workbook.sourceBod,'synthetic');assert(workbook.Sheets.UNIT.updatedByKx);
 if(!pharmaOnly){assert.equal(workbook.Sheets.MNJ,undefined);await requireLate([2]);assert.equal(workbook.Sheets.MNJ.value,'MNJ');await requireLate([3,4,5,6]);}
}
(async()=>{await scenario(false);await scenario(true);console.log('PASS early parallel BOD/UPB reads, deferred sheet/metadata commits, UNIT-dependent KX ordering and restricted account scope. Synthetic only.');})().catch(error=>{console.error(error);process.exitCode=1;});
