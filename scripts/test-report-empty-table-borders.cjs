const fs=require('fs'),vm=require('vm'),assert=require('assert'),X=require('../dashboard/assets/vendor/sheetjs/xlsx-0.20.3.full.min.js');
const window={XLSX:X},ctx={window,location:{protocol:'file:'},document:{},URL,TextEncoder,TextDecoder,Uint8Array};vm.runInNewContext(fs.readFileSync('dashboard/report-templates.js','utf8'),ctx);
const b=X.utils.book_new();X.utils.book_append_sheet(b,X.utils.aoa_to_sheet([['Title']]),'LAPORAN');window.appendUnitSellOutReportTable(b,'2026-11');window.appendSalesMnjReportTable(b,'2026-11');
const s=b.Sheets.LAPORAN,grid=X.utils.sheet_to_json(s,{header:1}),first=grid.findIndex(r=>r[0]==='REVENUE KONIMEX (UNIT) – SELL OUT');
assert.equal(s[X.utils.encode_cell({r:first+1,c:10})].v,'Contribution');assert.equal(s[X.utils.encode_cell({r:first+2,c:10})].v,'vs Divisi');assert.equal(s[X.utils.encode_cell({r:first+2,c:11})].v,'vs Corporate');
const lastUnit=first+19;for(const c of [10,11])delete s[X.utils.encode_cell({r:lastUnit,c})].s.border;
const zip=X.CFB.read(new Uint8Array(X.write(b,{type:'array',bookType:'ods'})),{type:'array'});const snapshot=JSON.stringify(b);window.addReportTableBorders(zip,b);assert.equal(JSON.stringify(b),snapshot);
const xml=new TextDecoder().decode(X.CFB.find(zip,'content.xml').content),rows=xml.match(/<table:table-row\b[^>]*?(?:\/>|>[\s\S]*?<\/table:table-row>)/g);let r=0;
for(const row of rows){const n=Number(row.match(/table:number-rows-repeated="(\d+)"/)?.[1]||1);const expected=Object.entries(s).filter(([a,c])=>!a.startsWith('!')&&c.s?.border&&X.utils.decode_cell(a).r===r).length;if(expected){let bordered=0;for(const m of row.matchAll(/<table:(?:table-cell|covered-table-cell)\b[^>]*>/g))if(/table:style-name="ReportGrid/.test(m[0]))bordered+=Number(m[0].match(/table:number-columns-repeated="(\d+)"/)?.[1]||1);if(r===lastUnit)assert.equal(bordered,12,'Trailing unstyled contribution cells framed');assert(bordered>=expected,'Every blank trailing cell framed at row '+r);}r+=n;}
fs.writeFileSync('/tmp/report-empty-borders-content.xml',xml);console.log('PASS contribution headings and borders through blank trailing columns/rows; workbook numbers and formulas unchanged.');
// Reproduce the main Revenue SO builder: only headers styled, final MTM
// contribution cells absent altogether, and single-label section rows in between.
const real=X.utils.book_new(),main=X.utils.aoa_to_sheet([['No','Parameter',...Array(10).fill('Header'),'Contribution',''],['','',...Array(10).fill('YTD'),'vs Divisi','vs Corporate'],['','CORPORATE'],['','Total Existing',10],['','MTM'],[31,'Total Existing (ABC)',10],[32,'Total New Product (D)',20]]);
for(let c=0;c<14;c++)main[X.utils.encode_cell({r:0,c})].s={border:{top:{style:'thin'}}};X.utils.book_append_sheet(real,main,'LAPORAN');
const z=X.CFB.read(new Uint8Array(X.write(real,{type:'array',bookType:'ods'})),{type:'array'});window.addReportTableBorders(z,real);
const content=new TextDecoder().decode(X.CFB.find(z,'content.xml').content),all=content.match(/<table:table-row\b[^>]*?(?:\/>|>[\s\S]*?<\/table:table-row>)/g);
for(const r of [4,5,6]){let count=0;for(const cell of all[r].matchAll(/<table:(?:table-cell|covered-table-cell)\b[^>]*>/g))if(/table:style-name="ReportGrid/.test(cell[0]))count+=Number(cell[0].match(/table:number-columns-repeated="(\d+)"/)?.[1]||1);assert.equal(count,14,'MTM row '+r+' includes all missing contribution cells');}
fs.writeFileSync('/tmp/report-mtm-border-content.xml',content);console.log('PASS actual Revenue SO layout: MTM and final rows have 14 bordered cells even with missing trailing cells.');
