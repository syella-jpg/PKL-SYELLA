const fs=require('fs'),vm=require('vm'),assert=require('assert'),X=require('/tmp/target-sheetjs.js'),{fixReportFormulaReferences}=require('../dashboard/ods-formula-references.js');
const window={XLSX:X,fixReportFormulaReferences};const ctx={window,location:{protocol:'file:',hostname:''},document:{},URL,URLSearchParams,TextEncoder,TextDecoder,Uint8Array};vm.runInNewContext(fs.readFileSync('dashboard/report-templates.js','utf8'),ctx);
// DOI has separate integration tests; these fixtures cover Compliance/Service Level only.
ctx.window.appendDoiReportTable=()=>{};
for(const period of ['2026-10','2027-02']){
 const source={'!ref':'A1:Q59'};for(const [a,v]of Object.entries({P17:100,B17:40,B9:60,P18:80,B18:20,B12:10,P29:7,B29:2,B28:3}))source[a]={t:'n',v};
 const book={SheetNames:['LAPORAN','complaint - Accident'],Sheets:{LAPORAN:X.utils.aoa_to_sheet([['Existing',42]]),'complaint - Accident':source}};const before=JSON.stringify(source);window.appendOnTimeFormulationReportTable(book,period);const s=book.Sheets.LAPORAN,b=book.complianceLevelRange;
 const address=(offset,col)=>X.utils.encode_cell({r:b.first+offset,c:col}),cell=(offset,col)=>s[address(offset,col)];
 for(const [offset,refs,values]of [[6,['P17','B17','B9'],[100,40,60]],[7,['P18','B18','B12'],[80,20,10]],[9,['P29','B29','B28'],[7,2,3]]])for(let i=0;i<3;i++){assert.equal(cell(offset,i+2).f,"'complaint - Accident'!"+refs[i]);assert.equal(cell(offset,i+2).v,values[i]);}
 for(let col=2;col<=4;col++){assert.equal(cell(5,col).f,address(6,col)+'+'+address(7,col));assert.equal(cell(5,col).v,[180,60,70][col-2]);}
 for(const [offset,expected]of [[5,70/60-1],[6,.5],[7,-.5],[9,.5]]){assert(Math.abs(cell(offset,5).v-expected)<1e-10);assert.equal(cell(offset,5).f,'IFERROR('+address(offset,4)+'/'+address(offset,3)+'-1,"")');assert.equal(cell(offset,5).z,'0.00%');}
 assert.deepEqual([cell(3,2).v,cell(3,3).v,cell(3,4).v],[3,0,0]);assert.equal(cell(11,4).v,'');assert.equal(JSON.stringify(source),before);assert.equal(s.A1.v,'Existing');
 const bytes=window.writeMtmOds(book);const zip=X.CFB.read(new Uint8Array(bytes),{type:'array'}),xml=new TextDecoder().decode(X.CFB.find(zip,'content.xml').content);assert(xml.includes("of:=[$'complaint - Accident'.P17]"));assert(xml.includes('style:data-style-name="OTFPercent2"'));
 if(period==='2026-10'){
  fs.writeFileSync('/tmp/dummy-compliance-report.ods',Buffer.from(bytes));fs.writeFileSync('/tmp/dummy-compliance-addresses.json',JSON.stringify({farmasi:address(6,4),growth:address(6,5),total:address(5,4),accident:address(9,4),accidentGrowth:address(9,5),quality:address(11,4)}));
  for(const a of ['B17','B18','B29'])source[a].v=0;window.fillComplianceLevelReport(book,period);for(const offset of [5,6,7,9])assert.equal(cell(offset,5).v,'');fs.writeFileSync('/tmp/dummy-compliance-report-zero.ods',Buffer.from(window.writeMtmOds(book)));
 }
}
console.log('PASS Compliance: direct source formulas, complaint sums, growth/percentages, recall example, moved table positions, zero denominators, untouched source and ODS formula links. Dummy only.');
