(function(g){
 const label=s=>s==='UNIT & Revenue'?'Realisasi selling out':s==='TARGET REVENUE'?'TARGET REVENUE SELLING OUT':s;
 function groups(rows,query=''){
  const map=new Map(),q=query.trim().toLocaleLowerCase();
  rows.forEach((row,index)=>{
   const base=row.section.replace(/\s*·\s*GB\s*[1-6]\s*$/i,'');
   if(['TARGET REVENUE','TARGET UNIT SELL OUT','REVENUE VERSI EDP MNJ','REVENUE VERSI EDP MNJ Target','TOP 10 NEAR ED','Revenue Konimex Selling Out','RATIO UPB'].includes(base))return;
   if(!map.has(base))map.set(base,{base,name:label(base),items:[]});
   map.get(base).items.push({...row,index,detail:row.section.slice(base.length).replace(/^\s*·\s*/,'')||'Umum'});
  });
  return [...map.values()].map(group=>{
   const scoped=group.items.filter(row=>row.detail!=='Umum'),common=group.items.find(row=>row.detail==='Umum');
   const items=scoped.length?scoped:group.items,uploaded=items.filter(row=>row.uploaded).length;
   return {...group,items,common:scoped.length?common:null,uploaded,state:uploaded===items.length?'complete':uploaded?'partial':'empty'};
  }).filter(group=>!q||[group.name,...group.items.flatMap(row=>[row.section,row.detail,row.filename,row.uploaded_by,row.uploaded?'sudah diunggah':'belum diunggah'])].some(value=>String(value||'').toLocaleLowerCase().includes(q)));
 }
 g.FileManagerGroups={label,groups};
})(typeof window==='undefined'?globalThis:window);
