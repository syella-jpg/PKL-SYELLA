const fs=require('fs'),vm=require('vm'),assert=require('node:assert/strict');
function storage(){const values=new Map();return {get length(){return values.size},key:i=>[...values.keys()][i],getItem:k=>values.get(k)||null,setItem:(k,v)=>values.set(k,v),removeItem:k=>values.delete(k)};}
(async()=>{
 let calls=0,fail=false;const sessionStorage=storage(),localStorage=storage();
 const window={addEventListener(){},fetch:async()=>{calls++;if(fail)throw Error('offline');return new Response(JSON.stringify({success:true,n:calls}),{headers:{'Content-Type':'application/json'}});}};
 vm.runInNewContext(fs.readFileSync('dashboard/report-api-cache.js','utf8'),{window,sessionStorage,localStorage,URL,Response,location:{href:'https://example.test/dashboard/test.html'}});
 const url='https://example.test/dashboard/bod_mnj_api.php?period=2026-11',options={cache:'no-store'};
 await window.ReportReadScope.run(async()=>{
  const a=await (await window.fetch(url,options)).json();const b=await (await window.fetch(url,options)).json();assert.equal(calls,1);assert.deepEqual(a,b);
  await window.fetch(url,{...options,headers:{Authorization:'Bearer synthetic-other'}});assert.equal(calls,2,'Authorization isolated');
  await window.fetch('https://example.test/upload/save.php',{method:'POST'});await window.fetch(url,options);assert.equal(calls,4,'Mutation invalidates scoped reads');
 });
 await window.fetch(url,options);assert.equal(calls,5,'Fresh outside export');
 await window.ReportReadScope.run(async()=>{fail=true;await assert.rejects(window.fetch(url,options));fail=false;await window.fetch(url,options);});assert.equal(calls,7,'Failure retried');
 await assert.rejects(window.ReportReadScope.run(()=>Promise.reject(Error('build failed'))));await window.fetch(url,options);assert.equal(calls,8,'Failed build releases scope');
 console.log('PASS per-export read reuse, fresh subsequent download, authorization separation, mutation invalidation and failed-request/build cleanup. Synthetic HTTP only.');
})().catch(e=>{console.error(e);process.exitCode=1;});
