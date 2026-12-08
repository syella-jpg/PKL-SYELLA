// Offline UNIT annual shift test. Target layout/target IO have separate tests.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const calls=[],window={XLSX:X,updateUnitTargetLayout(){},replaceUnitSellOutTargets:async()=>{}};
vm.runInNewContext(fs.readFileSync('dashboard/report-templates.js','utf8'),{window,document:{},location:{protocol:'file:',hostname:''},URL,URLSearchParams,atob,Uint8Array,TextEncoder,TextDecoder,
 fetch:async address=>{const url=new URL(address),period=url.searchParams.get('period');calls.push(period);
 const year=Number(period.slice(0,4)),annual=period.endsWith('-12'),fields=['jan','feb','mar','apr','mei','jun','jul','agt','sep','okt','nov','des'];
 return {ok:true,headers:{get:()=> 'application/json'},json:async()=>({success:true,data:[{product_name:'TOTAL GB 1',...Object.fromEntries(fields.map((name,i)=>['unit_'+name,year+(annual?1000:0)+i]))}]})};}
});
(async()=>{
 for(const year of [2027,2028,2029])for(const month of [1,10,12]){
  const period=`${year}-${String(month).padStart(2,'0')}`;
  const a=X.utils.book_new(),b=X.utils.book_new(),fy=X.utils.book_new();
  await window.replaceUnitTemplateSheet(a,`${year-1}${period.slice(4)}`);await window.replaceUnitTemplateSheet(b,period);await window.replaceUnitTemplateSheet(fy,`${year-1}-12`);
  assert.equal(b.Sheets.UNIT.C61.v,a.Sheets.UNIT.C3.v);assert.equal(b.Sheets.UNIT.P61.v,fy.Sheets.UNIT.P3.v);
  assert.equal(b.Sheets.UNIT.D61.v,a.Sheets.UNIT.D3.v);
  if(month<12)assert.equal(b.Sheets.UNIT.O61.v,fy.Sheets.UNIT.O3.v);
 }
 console.log('PASS UNIT 2027–2029: prior YTD equals previous-year same-month download; FY and later months use December, no current-year data copied.');
})().catch(error=>{console.error(error);process.exitCode=1;});
