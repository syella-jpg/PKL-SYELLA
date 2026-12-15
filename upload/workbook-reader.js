/* Reuse file bytes and identical parses while retaining independent editable copies. */
(function(root){
 'use strict';
 function create(X){
  const files=new WeakMap();
  function entry(file){let e=files.get(file);if(!e){e={bytes:null,books:new Map()};files.set(file,e);}return e;}
  function bytes(file){const e=entry(file);if(!e.bytes)e.bytes=Promise.resolve().then(()=>file.arrayBuffer()).catch(error=>{e.bytes=null;throw error;});return e.bytes;}
  async function read(file,options={}){
   const e=entry(file),key=JSON.stringify(Object.keys(options).sort().map(k=>[k,options[k]]));
   if(!e.books.has(key)){
    // Bound retained workbook variants for large files.
    if(e.books.size>=2)e.books.delete(e.books.keys().next().value);
    const pending=bytes(file).then(buffer=>X.read(buffer,{...options,type:'array'}));
    e.books.set(key,pending);pending.catch(()=>{if(e.books.get(key)===pending)e.books.delete(key);});
   }
   return structuredClone(await e.books.get(key));
  }
  return {bytes,read};
 }
 root.UploadWorkbookReader={create};
 if(typeof module==='object')module.exports={create};
})(typeof window==='object'?window:globalThis);
