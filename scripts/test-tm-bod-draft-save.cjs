const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
const source=fs.readFileSync('dashboard/tm-bod-annual.js','utf8'),code=source.slice(source.indexOf('   function syncDraftState(){'),source.indexOf("   get('[data-history-apply]').onclick="));
async function scenario(kind){
 const nodes={'[data-save]':{},'[data-activate]':{},'[data-apply]':{hidden:true}},calls=[];
 const ctx={global:{},config:{slides:[{title:'old'}]},version:5,loadedYear:'2026',target:{value:'2026'},dirty:false,busy:false,savedConfig:JSON.stringify({slides:[{title:'old'}]}),message:{},get:s=>nodes[s],dialog:{contains:()=>true},lock(value){ctx.busy=value;},history:async()=>{},document:{activeElement:null},request:async(action,params)=>{
  calls.push({action,params});if(kind==='failed'&&action==='save')throw new Error('Synthetic save failed');
  if(kind==='concurrent'&&action==='save'){ctx.config.slides[0].title='edited during save';}
  return {success:true,version:params.version+1};
 }};
 vm.createContext(ctx);vm.runInContext(code,ctx);
 ctx.document.activeElement={blur(){ctx.config.slides[0].title='latest typed text';ctx.dirty=true;}};
 if(kind==='save'){await nodes['[data-save]'].onclick();assert.equal(calls[0].params.config.slides[0].title,'latest typed text');assert.equal(ctx.dirty,false);assert.equal(ctx.version,6);}
 if(kind==='activate'){await nodes['[data-activate]'].onclick();assert.deepEqual(calls.map(c=>c.action),['save','activate']);assert.equal(calls[1].params.version,6);assert.equal(ctx.version,7);assert.equal(nodes['[data-apply]'].hidden,false);}
 if(kind==='initial'){ctx.version=0;ctx.document.activeElement=null;await nodes['[data-activate]'].onclick();assert.deepEqual(calls.map(c=>c.action),['save','activate']);}
 if(kind==='saved'){ctx.document.activeElement=null;await nodes['[data-activate]'].onclick();assert.deepEqual(calls.map(c=>c.action),['activate']);}
 if(kind==='failed'||kind==='concurrent'){await nodes['[data-activate]'].onclick();assert.deepEqual(calls.map(c=>c.action),['save']);assert.equal(nodes['[data-apply]'].hidden,true);assert.equal(ctx.dirty,true);}
 if(kind==='year'){ctx.target.value='2027';await nodes['[data-activate]'].onclick();assert.equal(calls.length,0);}
 assert.equal(ctx.busy,false);
}
(async()=>{for(const kind of ['save','activate','saved','failed','concurrent','year','initial'])await scenario(kind);console.log('PASS draft save/activate: focused input flushed, latest snapshot saved first, version forwarded, clean draft skips duplicate save, failures/concurrent edits/year mismatch block activation; synthetic requests only.');})().catch(e=>{console.error(e);process.exitCode=1;});
