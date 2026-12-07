const fs=require('fs'),vm=require('vm'),assert=require('assert'),X=require('../dashboard/assets/sheetjs/xlsx-0.20.3.full.min.js');
const source=fs.readFileSync('dashboard/report-templates.js','utf8'),window={XLSX:X};vm.runInNewContext(source,{window,location:{protocol:'file:'},document:{},URL,TextEncoder,TextDecoder,Uint8Array});
const edp=process.argv.includes('--edp'),sheetName=edp?'REVENUE EDP MNJ':'UNIT';
const encoded=source.match(edp?/const TEMPLATE_BASE64 = "([^"]+)"/:/const UNIT_TEMPLATE_BASE64 = "([^"]+)"/)[1],template=X.read(encoded,{type:'base64',cellStyles:true,cellNF:true}),book=X.utils.book_new();
X.utils.book_append_sheet(book,template.Sheets[template.SheetNames[0]],sheetName);
const zip=X.CFB.read(new Uint8Array(X.write(book,{type:'array',bookType:'ods'})),{type:'array'}),read=()=>new TextDecoder().decode(X.CFB.find(zip,'content.xml').content),before=read(),snapshot=JSON.stringify(book);
window.addReportTableBorders(zip,book);const after=read();assert.equal(JSON.stringify(book),snapshot,'No worksheet data/style changes');
const body=xml=>xml.slice(xml.indexOf('<office:body')).replace(/ table:style-name="[^"]*"/g,'');assert.equal(body(after),body(before),'Only style references change in XML');
const ranges=edp?[[2,29],[33,56],[60,85],[89,114],[119,142],[146,173],[177,202],[206,231]]:[[2,10],[13,24],[27,56],[60,68],[71,79]],rows=after.match(/<table:table-row\b[^>]*?(?:\/>|>[\s\S]*?<\/table:table-row>)/g);
let number=1;const styles=new Map([...after.matchAll(/<style:style\b[^>]*style:name="(ReportGrid\d+)"[^>]*>[\s\S]*?<\/style:style>/g)].map(m=>[m[1],m[0]]));
for(const row of rows){const count=Number(row.match(/table:number-rows-repeated="(\d+)"/)?.[1]||1);if(ranges.some(([first,last])=>number>=first&&number<=last)){const first=row.match(/<table:(?:table-cell|covered-table-cell)\b[^>]*>/)?.[0],name=first?.match(/table:style-name="([^"]+)"/)?.[1];assert(styles.get(name)?.includes('fo:border-left="0.6pt solid #36536B"'),'Missing No column edge at row '+number);}number+=count;}
fs.writeFileSync(edp?'/tmp/edp-number-column-content.xml':'/tmp/unit-number-column-content.xml',after);console.log('PASS '+sheetName+': '+ranges.length+' tables, blank No cells, internal blank rows and unchanged values/formulas/number formats.');
