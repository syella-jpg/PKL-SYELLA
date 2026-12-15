// Synthetic report only; no API, DB, or private data.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const win={XLSX:X},context={window:win,location:{protocol:'https:',hostname:'example.test'},document:{currentScript:{src:'https://example.test/dashboard/report-templates.js'}},URL,TextEncoder,TextDecoder,Uint8Array};
vm.createContext(context);vm.runInContext(fs.readFileSync('dashboard/mtm-appendix.js','utf8'),context);vm.runInContext(fs.readFileSync('dashboard/report-templates.js','utf8'),context);
for(const period of ['2026-10','2026-11','2027-01'])for(const shift of [0,5]){
 const year=Number(period.slice(0,4)),rows=Array.from({length:shift},()=>[]);
 for(const direction of ['OUT','IN'])rows.push(
  [`REVENUE KONIMEX (SELLING ${direction}) – RP. (000)`],
  ['No','Parameter',`Target ${year-1}`,'',`Ach Last Year (${year-1})`,'',`Target ${year}`,'',`Ach ${year}`],
  ['','','Full Year','YTD OKT','Full Year','YTD OKT','Full Year','YTD OKT','YTD OKT'],
  ['',direction==='IN'?'KORPORAT (GB, ETHICAL, IB)':'CORPORATE',999,999,direction==='IN'?1000:100,direction==='IN'?400:40,9999,direction==='IN'?800:80,8888],
  ['','PHARMA',1,2,3,4,5,6,7],[]
 );
 const sourceRow=shift+10,s=X.utils.aoa_to_sheet(rows),book={SheetNames:['LAPORAN'],Sheets:{LAPORAN:s}};
 win.appendUpbKonimexReportTable(book,period);
 const grid=X.utils.sheet_to_json(s,{header:1,defval:''}),start=grid.findIndex(row=>row[0]==='UPB (000) KONIMEX');
 const targets=[];
 for(let r=start+3;r<grid.length;r++)if(grid[r][1]){
  targets.push(r+1);for(const [c,v]of [['C',50],['D',20],['E',60]])s[c+(r+1)]={t:'n',v};
 }
 const before=JSON.stringify(rows);win.fillUpbKonimexRatios(book,period);
 for(const r of targets){
  for(const [col,expected,num,den]of [['G',.05,'C','E'],['H',.05,'D','F'],['I',.075,'E','H']]){
   assert.equal(s[col+r].v,expected);assert.equal(s[col+r].f,`IFERROR(${num}${r}/${den}${sourceRow},"")`);
  }
  assert(Math.abs(s['J'+r].v-.5)<1e-12);
 }
 assert.equal(JSON.stringify(rows),before);
 for(const type of ['ods','xlsx']){
  const out=X.read(X.write(book,{type:'buffer',bookType:type}),{type:'buffer',cellFormula:true});
  assert.equal(out.Sheets.LAPORAN['I'+targets[0]].v,.075);
  assert.equal(out.Sheets.LAPORAN['I'+targets[0]].f,`IFERROR(E${targets[0]}/H${sourceRow},"")`);
 }
 // Seed the old wrong formula, then exercise the actual final ODS writer.
 book.reportPeriod=period;
 s['I'+targets[0]].f='E'+targets[0]+'/H'+(shift+4);s['I'+targets[0]].v=.75;
 const original=JSON.stringify(s),exported=X.read(win.writeMtmOds(book),{type:'array',cellFormula:true});
 const final=exported.Sheets.LAPORAN;
 assert.equal(final['I'+targets[0]].v,.075,'Final export overwrites Selling Out formula');
 assert.equal(final['I'+targets[0]].f,`IFERROR(E${targets[0]}/H${sourceRow},"")`);
 assert.equal(JSON.stringify(s),original,'Final export leaves original workbook intact');
 s['H'+sourceRow].v=0;win.fillUpbKonimexRatios(book,period);assert.equal(s['I'+targets[0]].v,'');
 s['B'+sourceRow].v='REMOVED';win.fillUpbKonimexRatios(book,period);
 for(const r of targets)for(const col of ['G','H','I'])assert.equal(s[col+r].v,'','Never fall back to Selling Out');
}
console.log('PASS Konimex UPB ratios: Selling In corporate prior FY/YTD and current target YTD; Selling Out decoy ignored, moved rows, years, zero/missing source, ODS/XLSX formulas.');
