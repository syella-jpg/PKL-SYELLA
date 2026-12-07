const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
const source=fs.readFileSync('dashboard/tm-bod-preview.js','utf8');
const fn=source.match(/const categoryOf=section=>(\{[\s\S]*?\n  \});/)[1];
const classify=vm.runInNewContext('(section=>'+fn+')');
for(const [title,expected] of [['KX Revenue Selling In (Rp)','financial'],['Rasio Biaya & Rasio MCM Farma','financial'],['DOI Finished Goods','doi'],['Recall & Complain','recall'],['Service Level Kx to MNJ','service'],['STRATEGIC IT DEVELOPMENT','other'],['KX Revenue - MTM','other']])assert.equal(classify({subtitle:title}),expected);
const director=fs.readFileSync('dashboard/tm-bod-director.js','utf8');
assert(director.includes("['doi','DOI']"));assert(director.includes("['recall','Recall']"));assert(director.includes("['service','Service Level']"));assert(director.includes("['other','DLL']"));
console.log('PASS director presentation category routing: financial default, DOI, Recall, Service Level, others.');
