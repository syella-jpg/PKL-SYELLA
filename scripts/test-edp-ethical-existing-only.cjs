const fs=require('fs'),vm=require('vm'),XLSX=require('/tmp/target-sheetjs.js');
const source=fs.readFileSync(require('node:path').join(__dirname,'../dashboard/report-templates.js'),'utf8');
const reportRows=[
  {code:'ethicalExisting',revMonths:[17,0,0,0,0,0,0,0,3,0,0,0]},
  {code:'ethicalNew',revMonths:[5,0,0,0,0,0,0,0,2,0,0,0]},
  {code:'ethicalTotal',revMonths:[999,0,0,0,0,0,0,0,8,0,0,0]}
];
const quiet={log(){},warn(){},error(){}};
const response=(url)=>{const isTarget=String(url).includes('period=2026-09');const body={success:true,data:isTarget?[{gb:'ET',product_name:'TOTAL ETH',rev_jan:1,rev_sep:1}]:[],report_rows:isTarget?reportRows:[]};return {ok:true,headers:{get:()=> 'application/json'},json:async()=>body,clone(){return response(url);}};};
const context={console:quiet,URL,URLSearchParams,TextDecoder,Uint8Array,Date,atob:s=>Buffer.from(s,'base64').toString('binary'),location:{protocol:'http:',hostname:'localhost'},document:{currentScript:{src:'http://localhost/dashboard/report-templates.js'}},localStorage:{getItem:()=>null},fetch:async(url)=>response(url),XLSX};context.window=context;
vm.createContext(context);vm.runInContext(source,context);
(async()=>{const book=XLSX.utils.book_new(); const old=console.error;console.error=()=>{};console.warn=()=>{};try{await context.replaceEdpTemplateSheet(book,'2026-09');}finally{console.error=old;}
const s=book.Sheets['REVENUE EDP MNJ']; const g=XLSX.utils.sheet_to_json(s,{header:1,defval:''});
const existing=g.find(r=>r[1]==='EXIST ETHICAL');const np=g.find(r=>r[1]==='NP ETHICAL');const total=g.find(r=>r[1]==='TOTAL ETHICAL');
const assert=require('node:assert/strict');
assert.equal(existing[3],17/1000);assert.equal(existing[11],3/1000);assert.equal(existing[2],20/1000);
assert.equal(np[3],5/1000);assert.equal(np[11],2/1000);assert.equal(np[2],7/1000);
assert.equal(total[3],999/1000);assert.equal(total[11],8/1000);assert.equal(total[2],1007/1000);
process.stdout.write('PASS current-year EDP report uses uploaded Ethical Existing, NP and independent Total values for months and YTD\n');
})().catch(e=>{process.stderr.write(e.stack);process.exitCode=1});
