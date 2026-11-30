const fs=require('fs'),vm=require('vm'),assert=require('assert'),X=require('/tmp/target-sheetjs.js'),{toOpenFormula}=require('../dashboard/ods-formula-references.js');
const global={XLSX:X,toReportOpenFormula:toOpenFormula};vm.runInNewContext(fs.readFileSync('dashboard/ratio-upb-report.js','utf8'),{globalThis:global,TextEncoder,TextDecoder});
function fixture(year,shift=0){
 const non={},bj={},bod={C22:{t:'n',v:1000000},C23:{t:'n',v:2000000}},put=(s,r,c,v)=>s[X.utils.encode_cell({r:r-1,c:c-1})]={t:typeof v==='number'?'n':'s',v};
 const names=['Prod. Food 1','Prod. Food 2','Pre Process','Prod. Farmasi 1/ Eff','Prod. Farmasi 1A','Prod. Farmasi 1B','Prod. Farmasi 2','Prod. Natpro','Prod. Ekstraksi','Logistik','Supply Planning Food','Supply Planning Fm'];let row=1+shift;
 for(const y of [year-1,year])for(const [kind,mult] of [['BAHAN BAKU',1],['BAHAN KEMAS',2],['WIP',3]]){
  put(non,row++,1,'UPB '+kind+' '+y+' (RP)');put(non,row,1,'BAGIAN');put(non,row++,2,'YTD OCT');
  for(const [i,name]of names.entries()){put(non,row,1,name);put(non,row++,2,(y===year?1:99)*(i+1)*mult*100);}
 }
 non['!ref']='A1:C'+row;
 put(bj,2+shift,9,'UPB BJ KONIMEX TH. '+(year-1)+' ( 000 )');put(bj,3+shift,9,'TOTAL FARMASI');put(bj,3+shift,10,99999);
 put(bj,16+shift,9,'UPB BJ KONIMEX TH. '+year+' ( 000 )');put(bj,17+shift,12,'JAN');
 for(const [i,label]of ['FARMASI','SOBISCO','CANDY'].entries()){put(bj,18+shift+i,9,'TOTAL '+label);put(bj,18+shift+i,10,10+i);put(bj,18+shift+i,13,999999);}
 bj['!ref']='A1:X'+(23+shift);bod['!ref']='A1:C23';
 return {SheetNames:['LAPORAN','UPB non BJ','UPB BJ kx','BOD KX SELL IN'],Sheets:{LAPORAN:X.utils.aoa_to_sheet([['Preserved',42]]),'UPB non BJ':non,'UPB BJ kx':bj,'BOD KX SELL IN':bod}};
}
for(const period of ['2026-10','2027-01'])for(const shift of [0,4]){
 const book=fixture(+period.slice(0,4),shift),before=JSON.stringify(book.Sheets);global.buildRatioUpbSheet(book,period);const s=book.Sheets['RATIO UPB'];
 assert.equal(s.B4.v,100);assert.equal(s.C4.v,200);assert.equal(s.D4.v,300);assert.equal(s.E17.v,10000);assert.equal(s.E18.v,23000);assert(s.E17.f.endsWith('J'+(18+shift)+'*1000'));
 assert.equal(s.B23.v,1000000);assert.equal(s.B24.v,2000000);assert.equal(s.B25.v,3000000);
 assert.equal(s.I4.v,300/2000000);assert.equal(s.H9.f,'IFERROR(SUM(B18:C18)/B24,"")');assert.equal(s.H19.f,'IFERROR(SUM(B20:C20)/B25,"")');assert.equal(s.H20.f,'IFERROR(SUM(B13:C13)/B25,"")');assert(!s.H22.f);assert.equal(s.J17.f,'IFERROR(E18/B24,"")');assert.equal(s.J18.f,'IFERROR(E17/B23,"")');
 assert.equal(s.H24.v,.008);assert.equal(s.I24.v,.0005);assert.equal(s.J24.v,.0015);assert.equal(s.H25.v,.01);assert.equal(s.I4.z,'0.00%');assert.equal(s.E4.s.fill.fgColor.rgb,'E2E2E2');assert.equal(s.B4.s.border.top.style,'thin');
 const after={...book.Sheets};delete after['RATIO UPB'];assert.equal(JSON.stringify(after),before,'Source data and formulas untouched');assert(s.G2.v.endsWith(period.slice(0,4)));
 const zip=X.CFB.read(new Uint8Array(X.write(book,{type:'array',bookType:'ods'})),{type:'array'});global.preserveRatioUpbOds(book,zip);const xml=new TextDecoder().decode(X.CFB.find(zip,'content.xml').content);
 assert(xml.includes('RUPBPercent'));assert(xml.includes('fo:border="0.5pt solid #000000"'));assert(xml.includes("of:=[$'UPB non BJ'."));assert(xml.includes('table:formula="of:=IFERROR(SUM([.B18:.C18])/[.B24];&quot;&quot;)"'));
 if(period==='2026-10'&&shift===0)fs.writeFileSync('/tmp/dummy-ratio-upb-report.ods',Buffer.from(X.CFB.write(zip,{type:'array',fileType:'zip',compression:true})));
}
const empty={SheetNames:['RATIO UPB'],Sheets:{'RATIO UPB':{}}};global.buildRatioUpbSheet(empty,'2026-02');assert.equal(empty.Sheets['RATIO UPB'].I4.v,'');assert.equal(empty.Sheets['RATIO UPB'].G2.v,'YTD FEBRUARY 2026');
console.log('PASS RATIO UPB: requested tables/formulas, current-year source selection, shifted rows, Rp scaling, correct denominator, percentages, blank cells, borders and ODS formulas; source sheets unchanged. Dummy only.');
