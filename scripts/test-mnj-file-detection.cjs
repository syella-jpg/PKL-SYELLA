const fs=require('fs'),assert=require('assert'),X=require('/tmp/target-sheetjs.js'),detect=require('../upload/file-detection.js');
const fixtures=JSON.parse(fs.readFileSync('/tmp/dummy-mnj-detection.json'));
for(const [period,fixture] of Object.entries(fixtures)){
 const xlsx=X.read(fs.readFileSync(fixture.xlsx),{type:'buffer',sheetRows:1000,cellFormula:false,cellStyles:false,cellNF:false});
 for(const book of [xlsx,fixture.ods]){
  for(const filename of ['renamed.xlsx','BOD MNJ 2099-03.ods']){
   const result=detect(book,filename);assert.deepEqual(result.choices,[{section:'MNJ',label:'MNJ'}]);assert.equal(result.year,+period.slice(0,4));assert.equal(result.month,+period.slice(5));
  }
  const withoutMeta=structuredClone(book);delete withoutMeta.Sheets._TEMPLATE;withoutMeta.SheetNames=withoutMeta.SheetNames.filter(name=>name!=='_TEMPLATE');
  const structural=detect(withoutMeta,'renamed-2099-03.ods');assert.equal(structural.choices[0].section,'MNJ');assert.equal(structural.year,+period.slice(0,4));assert.equal(structural.month,+period.slice(5));
  const invalid=structuredClone(book);invalid.Sheets._TEMPLATE.A2.v='2026-13';const unknown=detect(invalid,'2026-01.xlsx');assert.equal(unknown.year,null);assert.equal(unknown.month,null);
 }
}
const bod={SheetNames:['Data'],Sheets:{Data:{A1:{v:'BIAYA PROMOSI MNJ TH 2026'},A2:{v:'BIAYA NON PRODUCT'}}}};
assert.equal(detect(bod,'MNJ.xlsx').choices[0].section,'BOD MNJ');
const generic={SheetNames:['MNJ'],Sheets:{MNJ:{A1:{v:'REVENUE'},A2:{v:'BIAYA'}}}};assert(!detect(generic,'MNJ.xlsx').choices.some(c=>c.section==='MNJ'));
console.log('PASS MNJ actual dummy XLSX/ODS: authoritative metadata, renamed/misleading filenames, DCM content fallback, invalid periods, year boundary and separation from BOD MNJ.');
