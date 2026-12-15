// Synthetic promises; no network, endpoint or database.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync('dashboard/portal-access.js','utf8');
const code=source.slice(source.indexOf(' function createLocalReadQueue('),source.indexOf(' // Share the local read budget'));
const context={};vm.createContext(context);vm.runInContext(code,context);
(async()=>{
 const queue=context.createLocalReadQueue(2);let active=0,max=0,started=0;const releases=[];
 const jobs=Array.from({length:6},(_,i)=>queue(async()=>{active++;max=Math.max(max,active);started++;try{await new Promise(resolve=>releases.push(resolve));if(i===2)throw Error('synthetic failure');return i;}finally{active--;}}));
 const done=Promise.allSettled(jobs);
 await new Promise(setImmediate);assert.equal(started,2);
 while(started<6||active){const batch=releases.splice(0);batch.forEach(resolve=>resolve());await new Promise(setImmediate);}
 const results=await done;assert.equal(max,2);assert.equal(results[2].status,'rejected');assert.equal(results[5].value,5);
 const router=fs.readFileSync('api/report.php','utf8');assert(router.indexOf("=== 'OPTIONS'")<router.indexOf('require $endpoint'));assert(router.includes('Access-Control-Max-Age: 86400'));
 console.log('PASS local read budget: six reads max two active, rejection releases slot, router handles/caches preflight before endpoint includes.');
})().catch(error=>{console.error(error);process.exitCode=1;});
