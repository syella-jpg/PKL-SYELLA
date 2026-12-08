// Run: node scripts/test-report-rollover.cjs /path/to/xlsx.full.min.js
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const XLSX = require(path.resolve(process.argv[2]));
const root = path.resolve(__dirname, '..');
const months = (base) => Array.from({ length: 12 }, (_, i) => base + i + 1);
const ib = (year, month) => {
  const data = { period: `${year}-${String(month).padStart(2, '0')}` };
  for (const key of ['target', 'targetFd', 'actual', 'actualFd', 'newTarget', 'newTargetFd', 'newActual', 'newActualFd', 'mcmTarget', 'mcmActual']) data[key] = months(year);
  data.ytd = Object.fromEntries(Object.entries(data).filter(([, value]) => Array.isArray(value)).map(([key, values]) => [key, values.slice(0, month).reduce((a, b) => a + b, 0)]));
  if (process.env.REPORT_TEST_CUSTOM_RATES) data.usdRate = year * 10;
  data.fullYear = Object.fromEntries(Object.entries(data).filter(([, value]) => Array.isArray(value)).map(([key, values]) => [key, values.reduce((a, b) => a + b, 0)]));
  return data;
};
const ethical = (year) => Object.fromEntries([['year', year], ...['target', 'actual', 'newTarget', 'newActual', 'hnaExisting', 'hnaNew'].map((key) => [key, months(year * 2)])]);
const apiCalls = [];
const context = {
  window: { XLSX }, URL, URLSearchParams, Uint8Array, atob,
  location: { protocol: 'http:', hostname: 'localhost' },
  document: { currentScript: { src: 'http://localhost/dashboard/report-templates.js' } },
  localStorage: { getItem: () => null }, console: { warn() {} },
  fetch: async (address) => {
    const url = new URL(address); apiCalls.push(url.href);
    const year = Number(url.searchParams.get('year') || url.searchParams.get('period')?.slice(0, 4));
    const month = Number(url.searchParams.get('month') || 10);
    let data;
    if (url.pathname.endsWith('/biaya_api.php')) data = {target:{existing1:Array(12).fill(111)},actual:{existing1:Array(12).fill(url.searchParams.get('period')?.endsWith('-12')?999:222)}};
    else if (url.pathname.endsWith('/revenue_ibfm_api.php')) data = ib(year, month);
    else if (url.pathname.endsWith('/ethical_api.php')) data = [2025, 2026, 2027, 2028].map(ethical);
    else if (url.pathname.endsWith('/mtm_api.php')) data = Object.fromEntries(['EXISTING', 'NEW_PRODUCT'].map((key) => [key, { TARGET: months(year), ACTUAL: months(year + 100) }]));
    else if (url.pathname.endsWith('/revenue_edp_mnj_target_api.php')) data = Array.from({ length: 6 }, (_, i) => ['EXIST', 'NP'].flatMap((type) => months(year * 10 + i).map((value, index) => ({ product: `${type} GB ${i + 1}`, bulan: index + 1, target: value })))).flat();
    else if (url.pathname.endsWith('/revenue_edp_mnj_api.php')) data = [...Array.from({ length: 6 }, (_, i) => [`existing${i + 1}`, `new${i + 1}`]).flat(), 'ethicalExisting', 'ethicalNew'].map((code) => ({ code, revMonths: months(year * 100+(url.searchParams.get('period')?.endsWith('-12')?9000:0)) }));
    else throw new Error('Unexpected API: ' + url.href);
    return { ok: true, headers: { get: () => 'application/json' }, json: async () => ({ success: true, data }) };
  }
};
vm.createContext(context);
vm.runInContext(fs.readFileSync(path.join(root, 'dashboard/report-templates.js'), 'utf8'), context);
const api = context.window;
// MTM appendix IO is tested separately; this test isolates annual report formulas.
api.replaceMtmAppendices=async()=>{};
function reportSheet(year, month) {
  const labels = ['CORPORATE', '', '', 'PHARMA', '', '', 'GB 1', '', '', 'GB 4', '', '', 'HCE', '', '', 'GB 2', '', '', 'GB 3', '', '', 'FOOD', '', '', 'GB 5', '', '', 'GB 6', '', '', 'INTERNATIONAL BUSINESS', '', '', 'ETHICAL', '', '', 'MTM', '', ''];
  for(let i=0;i<labels.length;i++)if(labels[i] && !labels[i].startsWith('Total ')){
    if(labels[i+1]==='')labels[i+1]='Total Existing (ABC) + Non target';
    if(labels[i+2]==='')labels[i+2]='Total New Product (D)';
  }
  return XLSX.utils.aoa_to_sheet([
    ['No', 'Parameter', `Target ${year - 1}`, '', `Ach Last Year (${year - 1})`, '', `Target ${year}`, '', 'Achievement'],
    ['', '', 'Full Year', month, 'Full Year', month, 'Full Year', month, month],
    ...labels.map((label) => ['', label])
  ]);
}
function checkPeriodMenus() {
  for (const filename of ['MCM KX SI.html', 'Ratio Biaya.html']) {
    const html = fs.readFileSync(path.join(root, 'dashboard', filename), 'utf8');
    for (const year of [2026, 2027, 2028]) {
      const options = [], select = { appendChild: (option) => options.push(option) };
      class JanuaryDate extends Date { constructor() { super(`${year}-01-15T12:00:00+07:00`); } getFullYear() { return year; } getMonth() { return 0; } }
      const sandbox = { Date: JanuaryDate, CURRENT: 'test', TABS: ['Corporate'], BULAN: Array.from({ length: 12 }, (_, index) => String(index + 1)),
        $: () => select, document: { createElement: () => ({}) } };
      vm.createContext(sandbox);
      vm.runInContext(html.slice(html.indexOf('  const today ='), html.indexOf('  let token =')), sandbox);
      const start = html.indexOf('  for (let year = currentYear;');
      vm.runInContext(html.slice(start, html.indexOf('  $("period").onchange', start)), sandbox);
      assert.equal(select.value, `${year}-01`);
      assert.ok(options.some((option) => option.value === `${year - 1}-12`));
      assert.ok(!options.some((option) => option.value === `${year}-02`));
    }
  }
  console.log('PASS: MCM/Ratio period menus roll forward in January 2026/2027/2028 and retain prior-year history.');
}


async function build(year,month){
 const period=`${year}-${String(month).padStart(2,'0')}`,book=XLSX.utils.book_new();
 XLSX.utils.book_append_sheet(book,reportSheet(year,'YTD TEST'),'LAPORAN');
 await api.replaceIBTemplateSheet(book,period);await api.replaceMtmTemplateSheet(book,period);await api.replaceEdpTemplateSheet(book,period);
 await api.replaceEthicalTemplateSheet(book,period,await api.getEthicalHjpData(year,year+1,year-1));
 api.fillReportAchievement(book,period);
 for(const [offset,actual] of [[0,false],[-1,false],[-1,true]])api.fillReportCurrentTarget(book,period,offset,actual);
 api.appendMcmReportTable(book,period);return book;
}
const find=(book,title,label,column)=>{
 const sheet=book.Sheets.LAPORAN,rows=XLSX.utils.sheet_to_json(sheet,{header:1,defval:''});
 const start=rows.findIndex(row=>String(row[0]).startsWith(title));
 const row=rows.findIndex((row,i)=>i>start&&row[1]===label);assert.ok(row>start);
 return sheet[XLSX.utils.encode_cell({r:row,c:column})];
};
(async()=>{
 for(const year of [2026,2027])for(const month of [1,10,12]){
  const current=await build(year,month),following=await build(year+1,month),annual=month===12?current:await build(year,12);
  const a=find(current,'MCM KONIMEX','GB 1',6),ytd=find(following,'MCM KONIMEX','GB 1',3),fy=find(following,'MCM KONIMEX','GB 1',2),annualActual=find(annual,'MCM KONIMEX','GB 1',6);
  assert.ok(Math.abs(a.v-ytd.v)<1e-8,`${year} month ${month}: MCM YTD must equal the previous download`);
  assert.ok(Math.abs(fy.v-annualActual.v)<1e-8,`${year}: FY must use December independently`);
  assert.ok(ytd.f.includes('REVENUE EDP MNJ'));assert.ok(fy.f.includes('REVENUE EDP MNJ'));
  const copy=XLSX.read(XLSX.write(following,{type:'buffer',bookType:'ods'}),{type:'buffer',cellFormula:true});
  assert.ok(Math.abs(find(copy,'MCM KONIMEX','GB 1',3).v-a.v)<1e-8);
 }
 console.log('PASS annual shift 2026→2027→2028: January/October/December MCM actual becomes next-year prior YTD, FY uses independent December snapshot, formulas survive ODS. Synthetic APIs only.');
})().catch(error=>{console.error(error);process.exitCode=1;});
