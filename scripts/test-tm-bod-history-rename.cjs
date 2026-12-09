const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
const s=fs.readFileSync('dashboard/tm-bod-annual.js','utf8'),code=s.slice(s.indexOf('   function syncRenameControl(){'),s.indexOf('   async function load(){'));
function node(){return {value:'',hidden:true,disabled:false,focus(){this.focused=true;},select(){},click(){return this.onclick();}};}
const ids=['history','history-rename','rename-form','rename-name','rename-cancel','rename-save','history-status'];const nodes=Object.fromEntries(ids.map(id=>['[data-'+id+']',node()]));nodes['[data-history]'].value='3';let sent,kept;
const ctx={busy:false,target:{value:'2026'},loadedYear:'2026',version:7,historyEntries:[{version:3,template_name:'Nama lama'}],get:k=>nodes[k],message:{},lock:v=>{ctx.busy=v;},request:async(action,params)=>{sent={action,params};return {success:true,version:7};},history:async id=>{kept=id;},config:{name:'Unsaved draft'},dirty:true};
vm.createContext(ctx);vm.runInContext(code,ctx);
(async()=>{const before=JSON.stringify(ctx.config);nodes['[data-history-rename]'].onclick();assert.equal(nodes['[data-rename-form]'].hidden,false);assert.equal(nodes['[data-rename-name]'].value,'Nama lama');assert(nodes['[data-rename-name]'].focused);
 nodes['[data-rename-name]'].value='  Nama baru  ';await nodes['[data-rename-save]'].onclick();assert.equal(sent.action,'rename');assert.equal(sent.params.name,'Nama baru');assert.equal(sent.params.originalName,'Nama lama');assert.equal(sent.params.historyVersion,3);assert.equal(kept,3);assert.equal(ctx.version,7);assert.equal(JSON.stringify(ctx.config),before);assert.equal(ctx.dirty,true);
 sent=null;nodes['[data-rename-name]'].value='  ';await nodes['[data-rename-save]'].onclick();assert.equal(sent,null);
 nodes['[data-history]'].value='0';nodes['[data-history]'].onchange();assert.equal(nodes['[data-history-rename]'].disabled,true);assert.equal(nodes['[data-rename-form]'].hidden,true);
 console.log('PASS pencil rename: selected archive prefilled/focused, trimmed name request, selection preserved, unsaved draft untouched, blank name rejected, built-in protected. Synthetic requests only.');
})().catch(e=>{console.error(e);process.exitCode=1;});
