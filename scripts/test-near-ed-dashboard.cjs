const fs=require('fs'),vm=require('vm'),assert=require('assert');
const context={window:{}};vm.runInNewContext(fs.readFileSync('dashboard/near-ed.js','utf8'),context);
const api=context.window.NearEd,data={};for(let i=1;i<=6;i++)data['GB '+i]=Array.from({length:4},(_,bucket)=>({units:i*(bucket+1),rupiah:10*i*(bucket+1)}));
for(const [tab,members] of Object.entries({FARMA:[1,4],HEC:[2,3],'GB 5':[5],'GB 6':[6]})){
 const rows=api.rows(data,tab),last=rows[rows.length-1];assert.equal(last.group,tab);assert.equal(last.units,members.reduce((a,b)=>a+b,0)*10);assert.equal(last.unitRatio,1);assert.equal(rows[0].unitRatio,.1);
 const html=api.table(data,tab);assert(html.includes('rowspan="5"'));assert(html.includes('<caption>'));assert(!html.includes('<svg'));
}
const zero=Object.fromEntries(Object.keys(data).map(key=>[key,Array.from({length:4},()=>({units:0,rupiah:0}))]));assert.equal(api.rows(zero,'FARMA')[0].unitRatio,null);assert(!/NaN|Infinity/.test(api.table(zero,'HEC')));assert.throws(()=>api.rows({},'FARMA'));
const page=fs.readFileSync('dashboard/NEAR ED.html','utf8');for(const match of page.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/g))new vm.Script(match[1]);
assert(page.includes("view:'dashboard'"));assert(!page.includes('loadCorporateReportBuffer(period)'));assert(page.includes('AnalysisToTmBod.send'));assert(page.includes('DashboardPeriod.restore'));
for(const file of fs.readdirSync('dashboard').filter(name=>name.endsWith('.html'))){const text=fs.readFileSync('dashboard/'+file,'utf8');for(const match of text.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/g))new vm.Script(match[1],{filename:file});}
console.log('PASS NEAR ED dashboard: four tabs, division totals, percentages, zero/missing values, table-only display, monthly context and page syntax.');
