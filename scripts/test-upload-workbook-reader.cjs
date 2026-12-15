const assert=require('node:assert/strict'),{create}=require('../upload/workbook-reader.js');
(async()=>{
 let reads=0,parses=0,fail=false;const file={arrayBuffer:async()=>{reads++;return new ArrayBuffer(4);}};
 const reader=create({read(bytes,options){parses++;if(fail)throw Error('synthetic');return {Sheets:{A:{A1:{v:42}}},options};}});
 const [a,b]=await Promise.all([reader.read(file,{cellDates:false}),reader.read(file,{cellDates:false})]);
 assert.equal(reads,1);assert.equal(parses,1);a.Sheets.A.A1.v=99;assert.equal(b.Sheets.A.A1.v,42);
 await reader.bytes(file);await reader.read(file,{cellNF:true});assert.equal(reads,1);assert.equal(parses,2);
 fail=true;await assert.rejects(reader.read(file,{cellStyles:true}));fail=false;await reader.read(file,{cellStyles:true});assert.equal(parses,4);
 await reader.read({arrayBuffer:file.arrayBuffer},{cellDates:false});assert.equal(reads,2);
 console.log('PASS upload: file bytes and concurrent parses reused, independent workbooks, option/file isolation, failed parse retried.');
})();
