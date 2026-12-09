(function(g){
 'use strict';
 const months=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const periodLabel=p=>/^20\d{2}-(0[1-9]|1[0-2])$/.test(p||'')?months[Number(p.slice(5))-1]+' '+p.slice(0,4):'';
 function summary(rows,period){
  const issues=rows.filter(r=>r.state!=='complete');
  if(!rows.length)return {state:'unknown',html:'<h3>Status data</h3><p>Status sumber chart ini belum tersedia.</p>'};
  if(!issues.length)return {state:'complete',html:'<h3>Data periode ini tersedia</h3><p>'+esc(periodLabel(period))+'</p>'};
  const list=issues.map(r=>{
   const heading='<strong>'+esc(r.label)+'</strong>';
   if(r.state==='unverified')return '<li>'+heading+'<span>Data tahun '+esc(period.slice(0,4))+' tersedia; kelengkapan bulan belum dapat dipastikan.</span></li>';
   const message=r.annual?'Target tahun '+period.slice(0,4)+' belum tersedia.':(r.period&&r.period!==period?periodLabel(r.period)+' belum lengkap.':'Belum lengkap.');
   // The upload catalog is not proof of which workbook values were used. State the
   // available source month explicitly, rather than inventing chart provenance.
   const note=r.source_period?'(data sumber tersedia: '+periodLabel(r.source_period)+')':r.latest_period?'(unggahan tersedia: '+periodLabel(r.latest_period)+'; data periode ini belum tersedia)':'(belum ada data sumber)';
   return '<li>'+heading+'<span>'+esc(message)+'</span><small>'+esc(note)+'</small></li>';
  }).join('');
  return {state:'warning',html:'<h3>⚠ Data belum lengkap</h3><p>'+esc(periodLabel(period))+'</p><ul aria-label="Kelengkapan unggahan sumber chart">'+list+'</ul>'};
 }
 function setup({chart:key,context}){
  const chart=document.getElementById('chart');if(!chart)return {sync(){}};
  const actions=chart.previousElementSibling;
  const layout=document.createElement('div');layout.className='chart-status-layout';chart.before(layout);
  if(actions?.classList.contains('chart-actions')){layout.dataset.hasActions='true';layout.append(actions);}
  layout.append(chart);
  const panel=document.createElement('aside');panel.className='chart-data-status';panel.setAttribute('aria-label','Kelengkapan data chart');panel.setAttribute('aria-live','polite');layout.append(panel);
  let generation=0,lastKey='',controller=null,minimized=false;
  function paint(html){
   panel.dataset.minimized=String(minimized);layout.dataset.statusMinimized=String(minimized);
   panel.innerHTML=(minimized?html.replace(/<h3>.*?<\/h3>/,'<h3></h3>'):html).replace('</h3>','<button type="button" class="chart-status-toggle" aria-expanded="'+!minimized+'" aria-label="'+(minimized?'Buka rincian status data':'Minimalkan status data')+'" title="'+(minimized?'Buka':'Minimalkan')+'">'+(minimized?'Status Data <span aria-hidden="true">›</span>':'‹')+'</button></h3>');
   panel.querySelector('.chart-status-toggle').onclick=()=>{minimized=!minimized;paint(html);if(panel.dataset.state==='unknown'){const retry=panel.querySelector('.chart-status-retry');if(retry)retry.onclick=()=>sync(true);}};
  }
  const endpoint=location.protocol==='file:'?'http://127.0.0.1:8000/api/report.php':'../api/report.php';
  function revision(){try{return localStorage.getItem('konimex_report_revision')||'';}catch{return '';}}
  async function sync(force=false){
   const current=context(),period=current.period,tab=current.tab;
   if(!/^20\d{2}-(0[1-9]|1[0-2])$/.test(period||''))return;
   const nextKey=[key,tab,period,revision()].join('|');if(!force&&nextKey===lastKey)return;lastKey=nextKey;
   const request=++generation;controller?.abort();controller=new AbortController();
   panel.dataset.state='loading';paint('<h3>Status data</h3><p>Memeriksa sumber chart…</p>');
   try{
    const response=await g.fetch(endpoint+'?'+new URLSearchParams({endpoint:'chart_data_status_api',chart:key,tab,period,policy:'without-mtm-v4'}),{cache:'no-store',signal:controller.signal}),result=await response.json();
    const now=context();if(request!==generation||now.period!==period||now.tab!==tab)return;
    if(!response.ok||!result.success||!Array.isArray(result.data))throw new Error(result.message||'Status kelengkapan data belum dapat diperiksa.');
    const view=summary(result.data,period);panel.dataset.state=view.state;paint(view.html);
   }catch(e){if(request!==generation||e.name==='AbortError')return;lastKey='';panel.dataset.state='unknown';paint('<h3>Status data belum tersedia</h3><p>'+esc(e.message||'Pemeriksaan sumber gagal. Silakan coba lagi.')+'</p><button type="button" class="chart-status-retry">Coba lagi</button>');panel.querySelector('.chart-status-retry').onclick=()=>sync(true);}
  }
  g.addEventListener('storage',event=>{if(event.key===null||event.key==='konimex_report_revision')sync(true);});
  return {sync};
 }
 g.ChartDataStatus={setup,summary,periodLabel};
})(window);
