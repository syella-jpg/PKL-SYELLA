// Synthetic storage and DOM events only. No API/database requests.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync('dashboard/period-selection.js','utf8'),saved=new Map();let user='admin 2';
function page(denied=false){
 let change;const win={PortalAccess:{username:()=>user}},ctx={window:win,localStorage:{getItem:k=>{if(denied)throw Error('blocked');return saved.get(k)||null;},setItem:(k,v)=>{if(denied)throw Error('blocked');saved.set(k,v);}},document:{addEventListener(type,callback,capture){assert.equal(type,'change');assert.equal(capture,true);change=callback;}}};
 vm.createContext(ctx);vm.runInContext(source,ctx);return {win,ctx,change};
}
let p=page();assert.equal(p.win.DashboardPeriod.restore('2026-12'),'2026-12');
p.change({target:{id:'period',value:'2026-06'}});
p=page();assert.equal(p.win.DashboardPeriod.restore('2026-12'),'2026-06','Refresh keeps June');
let common=0,total=0;
for(const name of fs.readdirSync('dashboard').filter(n=>n.endsWith('.html'))){
 const html=fs.readFileSync('dashboard/'+name,'utf8');if(!html.includes('id="period"'))continue;total++;
 assert(html.includes('period-selection.js?v=remember-month-20261216'),name+' shared month store');
 const init=html.match(/  const st = \{[^\n]+period:[^\n]+\};\n  st\.period = window\.DashboardPeriod\.restore\(st\.period\);/);
 if(init){
  const next=page();Object.assign(next.ctx,{CURRENT:name,TABS:['Corporate'],currentPeriod:'2026-12',currentYear:2026,currentMonth:12});
  assert.equal(vm.runInContext(init[0]+'\nst.period',next.ctx),'2026-06',name+' navigation keeps June');
  assert(html.indexOf('period-selection.js')<html.indexOf(init[0]),name+' helper loaded before state');common++;
 }else if(name==='Department.html')assert(html.includes('period.value=window.DashboardPeriod.restore('));
 else if(name==='Compliance Level.html')assert(fs.readFileSync('dashboard/compliance-level.js','utf8').includes('select.value=g.DashboardPeriod.restore('));
 else assert.fail('Monthly dashboard not wired '+name);
 for(const match of html.matchAll(/<script\b([^>]*)>([\s\S]*?)<\/script>/gi))if(!/\bsrc\s*=/.test(match[1])&&match[2].trim())new vm.Script(match[2],{filename:name});
}
assert.equal(common,21);assert.equal(total,23);
user='food';assert.equal(page().win.DashboardPeriod.restore('2026-12'),'2026-12','Accounts stay isolated');page().change({target:{id:'period',value:'2025-11'}});assert.equal(page().win.DashboardPeriod.restore('2026-12'),'2025-11');
user='admin 2';assert.equal(page().win.DashboardPeriod.restore('2026-12'),'2026-06');
p=page();p.change({target:{id:'other',value:'2026-10'}});assert.equal(p.win.DashboardPeriod.restore('2026-12'),'2026-06');
for(const value of ['2026-13','garbage','2024-01','2026-00']){p.win.DashboardPeriod.remember(value);assert.equal(p.win.DashboardPeriod.restore('2026-12'),'2026-06');}
saved.set('corporate_dashboard_period_v1:admin 2','2027-01');assert.equal(page().win.DashboardPeriod.restore('2026-12'),'2026-12','Future month cannot blank the selector');
assert.equal(page(true).win.DashboardPeriod.restore('2026-12'),'2026-12');page(true).win.DashboardPeriod.remember('2026-06');
console.log('PASS all 23 monthly dashboards: June persists through refresh/navigation, account isolation, previous years, invalid/future values and blocked storage; inline scripts compile.');
