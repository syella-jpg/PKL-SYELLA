const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
const source=fs.readFileSync('dashboard/tm-bod-annual.js','utf8');
const markup=source.match(/dialog\.innerHTML='([^\n]+)'\s*;/)[1];
const selectors=[...source.matchAll(/get\('\[(data-[a-z-]+)\]'\)/g)].map(m=>m[1]);
for(const selector of selectors)assert(new RegExp('\\b'+selector+'(?:[\\s=>])').test(markup),'Dialog missing '+selector);
const nodes={};const dialog={setAttribute(){},querySelector(selector){const attr=selector.slice(1,-1);return markup.includes(attr)?(nodes[attr]??={value:'',style:{},dataset:{}}):null;}};
const code=source.slice(source.indexOf('  launch.onclick=async()=>{')+'  launch.onclick='.length,source.indexOf('   async function load(){'))+'return dialog; }';
const ctx={document:{querySelectorAll:()=>[],createElement:tag=>{assert.equal(tag,'dialog');return dialog;}},year:'2026',status:{},global:{},Array};
(async()=>{const open=vm.runInNewContext('('+code+')',ctx);assert.equal(await open(),dialog);assert.equal(typeof nodes['data-history-rename'].onclick,'function');assert.equal(typeof nodes['data-rename-save'].onclick,'function');assert.equal(nodes['data-year'].value,'2026');console.log('PASS actual dialog markup contains every wired control; launch setup completes with pencil/rename handlers installed. Synthetic DOM only.');})().catch(e=>{console.error(e);process.exitCode=1;});
