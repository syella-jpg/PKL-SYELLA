// Synthetic PHP-scoped sources to final division ODS; no API/DB/private file.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
for(const [user,gbs]of [['pharma',[1,4]],['hce',[2,3]],['food',[5,6]]]){
 const raw=JSON.parse(fs.readFileSync(process.argv[2],'utf8'))[user];
 assert(!raw.some(row=>/^GB /.test(row[1])&&!gbs.includes(Number(row[1].slice(3)))));
 const win={XLSX:X,PortalAccess:{username:()=>user,division:()=>user.toUpperCase(),gbs:()=>gbs}},ctx={window:win,location:{protocol:'https:',hostname:'example.test'},document:{currentScript:{src:'https://example.test/dashboard/report-templates.js'}},URL,URLSearchParams,TextEncoder,TextDecoder,Uint8Array};
 vm.createContext(ctx);for(const p of ['mtm-appendix.js','report-templates.js','ratio-biaya-report.js'])vm.runInContext(fs.readFileSync('dashboard/'+p,'utf8'),ctx);
 const book={SheetNames:['LAPORAN','BOD MNJ'],Sheets:{LAPORAN:X.utils.aoa_to_sheet([['Synthetic report']]),'BOD MNJ':X.utils.aoa_to_sheet(raw)}};
 win.appendSellingInReportTable(book,'2026-10');
 let grid=X.utils.sheet_to_json(book.Sheets.LAPORAN,{header:1,defval:''});
 for(let r=0;r<grid.length;r++)if(/^GB [1-6]$/.test(grid[r][1]||''))for(const c of ['E','F','G','I'])book.Sheets.LAPORAN[c+(r+1)]={t:'n',v:10000};
 win.appendRatioBiayaReportTable(book,'2026-10');win.fillRatioBiayaReport(book,'2026-10');
 const scoped=win.scopeDivisionReport(book),sheet=scoped.Sheets[scoped.SheetNames[0]],rows=X.utils.sheet_to_json(sheet,{header:1,defval:''}),title=rows.findIndex(row=>String(row[0]).startsWith('RATIO BIAYA'));
 for(let r=title+3;r<rows.length;r++)if(/^GB /.test(rows[r][1]||'')){
  const n=Number(rows[r][1].slice(3));assert(gbs.includes(n));assert.equal(rows[r][2],n*100);assert.equal(rows[r][3],n*10);assert.equal(rows[r][4],n*10);assert.equal(rows[r][5],n*200);assert.equal(rows[r][6],n*100/10000);
 }
 assert(sheet['!merges'].some(m=>m.s.r===title&&m.e.c===11));assert(sheet['!merges'].some(m=>m.s.r===title+1&&m.s.c===2&&m.e.c===3));
 const original=JSON.stringify(book),bytes=win.writeMtmOds(book),out=X.read(bytes,{type:'array',cellFormula:true});assert.equal(JSON.stringify(book),original);
 assert.deepEqual(out.SheetNames,['LAPORAN '+user.toUpperCase()]);assert(!Object.values(out.Sheets[out.SheetNames[0]]).some(c=>c?.f));
 const zip=X.CFB.read(new Uint8Array(bytes),{type:'array'}),xml=new TextDecoder().decode(X.CFB.find(zip,'content.xml').content);
 assert(xml.includes('fo:text-align="center"'));assert(xml.includes('style:vertical-align="middle"'));assert(xml.includes('table:number-columns-spanned="12"'));
}
console.log('PASS Pharma/HCE/Food: split BOD headings, scoped promotion FY/YTD/budget/ratio values, merged and centered final ODS, source immutability and no other-division/source/formula leaks.');
