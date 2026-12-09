const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
const source=fs.readFileSync('dashboard/tm-bod-annual.js','utf8');const closeCode=source.slice(source.indexOf('   function requestClose(){'),source.indexOf("   get('[data-close]').onclick=requestClose;"));
for(const mode of ['clean','dirty','busy','upload']){
 let closed=0,focused=0;const notice={hidden:true};const ctx={busy:mode==='busy',dirty:mode==='dirty',global:{TmBodTemplateImages:{pending:mode==='upload'?1:0}},message:{},get:s=>s==='[data-unsaved]'?notice:{focus(){focused++;}},dialog:{close(){closed++;}}};vm.createContext(ctx);vm.runInContext(closeCode+'requestClose();',ctx);
 assert.equal(closed,mode==='clean'?1:0);assert.equal(notice.hidden,mode!=='dirty');assert.equal(focused,mode==='dirty'?1:0);
 if(mode==='busy'||mode==='upload')assert(ctx.message.textContent.includes('Tunggu'));
}
console.log('PASS dialog close: clean closes, unsaved edits remain with discard notice, saving/uploading cannot be interrupted. Synthetic state only.');
