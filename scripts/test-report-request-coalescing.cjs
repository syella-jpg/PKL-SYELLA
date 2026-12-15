const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
const source=fs.readFileSync('dashboard/report-templates.js','utf8');
const code=source.slice(source.indexOf('  const pendingReportApiReads'),source.indexOf('  // Supplied UPB'));
let calls=[],release=[];
const ctx={Map,JSON,String,Error,location:{hostname:'synthetic.vercel.app'},fetch:async(url,options)=>{
 calls.push({url,options});await new Promise(resolve=>release.push(resolve));
 return new Response(JSON.stringify({success:true,id:calls.length}),{headers:{'content-type':'application/json'}});
}};
vm.createContext(ctx);vm.runInContext(code+'\nglobalThis.read=fetchReportApi;',ctx);
(async()=>{
 const first=ctx.read('https://synthetic.vercel.app/a.php?period=2025-04',{cache:'no-store'});
 const second=ctx.read('https://synthetic.vercel.app/a.php?period=2025-04',{cache:'no-store'});
 assert.equal(calls.length,1,'Concurrent same source has one actual fetch');release.splice(0).forEach(f=>f());
 const replies=await Promise.all([first,second]);const values=await Promise.all(replies.map(r=>r.json()));assert.deepEqual(values[0],values[1],'Every caller gets an independently readable response body');
 const fresh=ctx.read('https://synthetic.vercel.app/a.php?period=2025-04',{cache:'no-store'});assert.equal(calls.length,2,'Completed request is not reused as stale cache');release.splice(0).forEach(f=>f());await fresh;
 const variants=[ctx.read('/a.php?period=2025-05'),ctx.read('/a.php?period=2025-06'),ctx.read('/a.php',{method:'POST'}),ctx.read('/a.php',{method:'POST'})];assert.equal(calls.length,6,'Different periods and writes remain independent');release.splice(0).forEach(f=>f());await Promise.all(variants);
 assert(calls[0].url.includes('/a?'),'Vercel extension routing remains supported');
 console.log('PASS coalesced concurrent GETs, cloned readable bodies, fresh subsequent reads, distinct periods and independent POSTs. No API access.');
})().catch(error=>{console.error(error);process.exitCode=1;});
