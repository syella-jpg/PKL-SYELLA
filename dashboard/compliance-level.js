/* Compliance uses the Complaint source only, including its prior-year values. */
(async function(g){
 'use strict';
 const user=JSON.parse(sessionStorage.getItem('konimex_login_user')||'null');
 if(!user?.uploadToken){location.replace('../login/login.html');return;}
 const select=document.getElementById('period'),status=document.getElementById('status'),result=document.getElementById('result');
 const nav=document.getElementById('reportNav');
 for(const [key,feature] of Object.entries(user.access?.catalog||{})){
  if(!key.startsWith('dashboard:')||!g.PortalAccess.can(key))continue;
  const button=document.createElement('button');button.textContent=feature.label;button.classList.toggle('on',key==='dashboard:compliance');button.onclick=()=>location.href=feature.page;nav.append(button);
 }
 const now=new Date(),months=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
 for(let year=now.getFullYear();year>=2025;year--)for(let month=12;month>=1;month--){const option=new Option(months[month-1]+' '+year,year+'-'+String(month).padStart(2,'0'));select.add(option);}
 select.value=g.DashboardPeriod.restore(now.getFullYear()+'-'+String(now.getMonth()+1).padStart(2,'0'));
 let generation=0;
 async function load(){
  const request=++generation,period=select.value;result.hidden=true;status.hidden=false;status.textContent='Memuat data Complaint…';
  try{
   const book={SheetNames:['LAPORAN'],Sheets:{LAPORAN:g.XLSX.utils.aoa_to_sheet([['']])}};
   await g.replaceComplaintReportSheet(book,period);
   g.appendComplianceLevelReportTable(book,period,{includeRelated:false});
   if(request!==generation)return;
   const table=document.createElement('table'),head=table.createTHead().insertRow(),year=Number(period.slice(0,4)),month=months[Number(period.slice(5))-1];
   for(const title of ['Parameter','FY '+(year-1),'YTD '+month+' '+(year-1),'YTD '+month+' '+year,'Growth']){const th=document.createElement('th');th.scope='col';th.textContent=title;head.append(th);}
   const body=table.createTBody(),first=book.complianceLevelRange.first;
   // Recall and maturity have no connected source yet; never display example constants as actuals.
   for(const offset of [5,6,7,9]){
    const row=body.insertRow();for(let col=1;col<=5;col++){
     const cell=book.Sheets.LAPORAN[g.XLSX.utils.encode_cell({r:first+offset,c:col})],v=cell?.v;
     row.insertCell().textContent=col===1?String(v||''):typeof v==='number'&&Number.isFinite(v)?(col===5?(v*100).toLocaleString('id-ID',{maximumFractionDigits:2})+'%':v.toLocaleString('id-ID')):'—';
    }
   }
   result.replaceChildren(table);result.hidden=false;status.hidden=true;
  }catch(error){if(request===generation)status.textContent=error.message||'Data Complaint belum dapat dimuat.';}
 }
 select.addEventListener('change',load);await load();
})(window);
