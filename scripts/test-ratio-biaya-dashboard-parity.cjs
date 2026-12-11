// Synthetic workbook sources only. No network, API, database or private report files.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const XLSX=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const html=fs.readFileSync('dashboard/Revenue SO(RP).html','utf8'),templates=fs.readFileSync('dashboard/report-templates.js','utf8');
const builder=html.slice(html.indexOf('  async function buildRatioBiayaChartWorkbook('),html.indexOf('  async function buildRatioUnitChartWorkbook('));
assert.ok(builder.includes('fillRatioBiayaReport(workbook,period)'));
assert.ok(html.includes('fillRatioBiayaReport(workbook, selectedPeriod)'));
const norm=v=>String(v??'').trim().toUpperCase().replace(/\s+/g,' ');
function sourceSheet(year){
 const rows=[];
 for(const y of [year,year-1])for(const heading of ['REALISASI PENJUALAN KONIMEX','TARGET SELL IN']){
  rows.push([heading],[`TAHUN ${y} ( RP )`],['','','S/D OCT']);
  for(const [i,label] of ['GB 1','GB 2','GB 3','GB 4','BISKUIT','CANDY','ETHICAL','EKSTRAKSI SOLONAT','KODC','TOLL IN','IB FARMASI','IB FOOD'].entries()){
   const r=['',label,(i+1)*100000];r[15]=(i+1)*1000000;rows.push(r);
  }
 }
 return XLSX.utils.aoa_to_sheet(rows);
}
function costSheet(year){
 const rows=[];
 for(const y of [year,year-1]){
  const header=[];header[2]='S/D OCT';header[15]='TOTAL REALISASI';header[16]='TARGET';rows.push([`BIAYA PROMOSI MNJ TH ${y}`],header);
  for(const [i,label] of ['GB 1','GB 2','GB 3','GB 4','GB 5','GB 6','ETHICAL','EXPORT (IDR)'].entries()){
   const r=['',label,(i+1)*10];r[15]=(i+1)*100;r[16]=(i+1)*200;rows.push(r);
  }
  const h=['',y,'S/D OCT'];h[15]='TOTAL';const t=['','Target'];t[15]=50;const a=['','Aktual',20];a[15]=40;
  rows.push(['BIAYA NON PRODUCT (000.000)'],h,t,a);
 }
 return XLSX.utils.aoa_to_sheet(rows);
}
function ibSheet(year){
 const rows=[];for(const y of [year-1,year]){
  const header=['','RP (000)','','YTD OCT',y];header[15]='TOTAL FY';rows.push(['','1 USD = RP'],header);
  for(const section of ['REVENUE EXIST','REVENUE NEW']){
   rows.push(['',section]);for(const label of ['TARGET IB FM','TARGET IB FD','AKTUAL IB FM','AKTUAL IB FD']){const r=['','',label,25];r[15]=250;rows.push(r);}
  }
 }
 return XLSX.utils.aoa_to_sheet(rows);
}
async function scenario(period,pharma,promotion){
 const year=Number(period.slice(0,4)),started=[],releases=[];
 const context={XLSX,Promise,Date,console,PortalAccess:{pharma:()=>pharma}};context.window=context;vm.createContext(context);
 vm.runInContext(fs.readFileSync('dashboard/ratio-biaya-report.js','utf8'),context);
 vm.runInContext(fs.readFileSync('dashboard/ratio-biaya-chart.js','utf8'),context);
 vm.runInContext(templates.slice(templates.indexOf('  global.appendSellingInReportTable ='),templates.indexOf('  global.appendSellOutSellInRatioTable =')).replace(/global\./g,'window.'),context);
 vm.runInContext(templates.slice(templates.indexOf('  global.replaceEthicalTemplateSheet ='),templates.indexOf('  const IB_TEMPLATE_BASE64')).replace(/global\./g,'window.'),context);
 const selling=fs.readFileSync('dashboard/bod-kx-sell-in.js','utf8');vm.runInContext(selling.slice(selling.indexOf(' global.fillSellingInReportTargets='),selling.lastIndexOf('})(window)')).replace(/global\./g,'window.'),context);
 const data={year,hnaExisting:Array(12).fill(1),hnaNew:Array(12).fill(2),promotion:Array.from({length:12},()=>[0,promotion])};
 const gate=name=>{started.push(name);return new Promise(resolve=>releases.push(resolve));};
 context.replaceBodKxSellInSheet=async book=>{await gate('SELL IN');book.Sheets['BOD KX SELL IN']=sourceSheet(year);};
 context.replaceBodMnjTemplateSheet=async book=>{await gate('BOD MNJ');book.Sheets['BOD MNJ']=costSheet(year);};
 context.replaceIBTemplateSheet=async book=>{assert.equal(pharma,false);await gate('IB');book.Sheets.IB=ibSheet(year);};
 context.getEthicalHjpData=async(...years)=>{assert.equal(pharma,false);assert.deepEqual(years,[year,year+1,year-1]);await gate('ETHICAL');return data;};
 vm.runInContext(builder,context);
 const pending=context.buildRatioBiayaChartWorkbook(period);
 assert.deepEqual(started,pharma?['SELL IN','BOD MNJ']:['SELL IN','BOD MNJ','IB','ETHICAL'],'All required sources start together');releases.forEach(resolve=>resolve());
 const chart=await pending;
 // Download layout includes unrelated content; compare business values independently of row offsets.
 const full=XLSX.utils.book_new();XLSX.utils.book_append_sheet(full,XLSX.utils.aoa_to_sheet([['Other report'],[],['Other table']]),'LAPORAN');
 full.Sheets['BOD KX SELL IN']=sourceSheet(year);full.Sheets['BOD MNJ']=costSheet(year);
 if(!pharma){full.Sheets.IB=ibSheet(year);await context.replaceEthicalTemplateSheet(full,period,data);}
 context.appendSellingInReportTable(full,period);context.fillSellingInReportTargets(full,period);context.appendRatioBiayaReportTable(full,period);context.fillRatioBiayaReport(full,period);
 const read=book=>{const rows=XLSX.utils.sheet_to_json(book.Sheets.LAPORAN,{header:1,defval:''}),start=rows.findIndex(r=>norm(r[0])==='RATIO BIAYA (BIAYA VS SELLING IN)');return new Map(rows.slice(start+3,start+15).map(row=>[norm(row[1]),row.slice(2,12)]));};
 const expected=read(full),actual=read(chart);assert.deepEqual(actual,expected,'Dashboard and download match all ten numeric columns for every business unit');
 assert.ok(Number.isFinite(actual.get('GB 1')[4]),'Prior full-year ratio is filled in the chart too');
 if(!pharma){assert.equal(actual.get('ETHICAL')[3],1400+promotion/1000,'Ethical budget includes the same promotion source');assert.equal(chart.Sheets.ETHICAL.J14.v,promotion);}
 for(const tab of ['Total (Domestik + Export)','FARMASI','HCE','BISKUIT','CANDY','BIAYA CM','ETHICAL','IB']){
  assert.deepEqual(JSON.parse(JSON.stringify(context.ratioBiayaChartData(chart,tab,period))),JSON.parse(JSON.stringify(context.ratioBiayaChartData(full,tab,period))),'KPI/chart match download for '+tab);
 }
 if(!pharma){context.getEthicalHjpData=async()=>{throw Error('Synthetic Ethical source failure');};context.replaceBodKxSellInSheet=async()=>{};context.replaceBodMnjTemplateSheet=async()=>{};context.replaceIBTemplateSheet=async()=>{};await assert.rejects(context.buildRatioBiayaChartWorkbook(period),/Synthetic Ethical source failure/,'Source failure must not silently produce incomplete numbers');}
}
(async()=>{await scenario('2026-11',false,1500000);await scenario('2027-01',false,0);await scenario('2026-09',true,999);for(const file of ['dashboard/Revenue SO(RP).html','dashboard/Ratio Biaya.html'])for(const m of fs.readFileSync(file,'utf8').matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/gi))new vm.Script(m[1]);console.log('PASS Ratio Biaya dashboard/download parity: every business unit and numeric column, Ethical promotion, explicit zero, prior FY ratio, parallel sources, Pharma scope, failure handling and inline syntax. Synthetic workbooks only.');})().catch(e=>{console.error(e);process.exitCode=1;});
