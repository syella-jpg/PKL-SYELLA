/* Inline download preparation and measured transfer progress. */
(function(global){
  let styled=false;const busy=new WeakSet();
  function start(anchor){
    if(!styled){const style=document.createElement('style');style.textContent='.download-progress{display:block;width:100%;min-width:120px;margin-top:7px;text-align:left;font:11px Arial,sans-serif;color:#23577a}.download-progress[hidden]{display:none}.download-progress-label{position:absolute;width:1px;height:1px;padding:0;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap}.download-progress-host{position:relative}.download-progress-host>.download-progress{position:absolute;top:100%;left:0;margin-top:7px}.download-progress-track{height:3px;background:#dcefff;border-radius:3px;overflow:hidden;margin-top:0}.download-progress-line{height:100%;width:30%;background:#147bfa;animation:download-progress-slide 1.3s ease-in-out infinite}.download-progress[data-measured] .download-progress-line{animation:none;transition:width .18s linear}.download-progress-anchor{display:inline-flex;flex-direction:column;align-items:stretch;vertical-align:top}@keyframes download-progress-slide{from{transform:translateX(-100%)}to{transform:translateX(400%)}}@media(prefers-reduced-motion:reduce){.download-progress-line{animation:none}}';document.head.append(style);styled=true;}
    const box=document.createElement('div');box.className='download-progress';box.setAttribute('role','status');box.setAttribute('aria-live','polite');
    const label=document.createElement('span');label.className='download-progress-label';label.textContent='Menyiapkan unduhan…';const track=document.createElement('div');track.className='download-progress-track';const line=document.createElement('div');line.className='download-progress-line';line.setAttribute('aria-hidden','true');track.append(line);box.append(label,track);
    const button=anchor?.id==='templateHelp'?document.getElementById('downloadTemplate'):anchor;
    const original=button?.innerHTML;let lastText;
    const buttonLabel=text=>{if(button){lastText=text;button.textContent=text;}label.textContent=text;};
    const oldWidth=button?.style.minWidth;
    if(button?.getBoundingClientRect)button.style.minWidth=button.getBoundingClientRect().width+'px';
    buttonLabel('Menyiapkan…');
    if(anchor?.id==='dl'&&anchor.parentElement?.classList.contains('ctrl')){anchor.parentElement.classList.add('download-progress-host');anchor.parentElement.append(box);}
    else if(anchor?.id==='templateHelp')anchor.after(box);
    else if(anchor){let wrap=anchor.parentElement;if(!wrap?.classList.contains('download-progress-anchor')){wrap=document.createElement('span');wrap.className='download-progress-anchor';anchor.before(wrap);wrap.append(anchor);}wrap.append(box);}
    else document.body.append(box);
    let done=false;
    const finish=()=>{if(done)return;done=true;box.remove();if(button){if(button.textContent===lastText)button.innerHTML=original;button.style.minWidth=oldWidth||'';}};
    finish.update=(loaded,total)=>{if(done||!Number.isFinite(total)||total<=0)return;const percent=Math.min(99,Math.floor(loaded/total*100));box.setAttribute('data-measured','');line.style.width=percent+'%';buttonLabel('Mengunduh '+percent+'%');};
    finish.complete=()=>{if(done)return;box.setAttribute('data-measured','');line.style.width='100%';buttonLabel('Selesai · 100%');};
    return finish;
  }
  async function blob(response,progress){
    const total=Number(response.headers.get('Content-Length')),encoded=response.headers.get('Content-Encoding');
    if(!response.body?.getReader||!total||(encoded&&encoded!=='identity'))return response.blob();
    const reader=response.body.getReader(),chunks=[];let loaded=0;
    progress?.update(0,total);
    try{while(true){const {done,value}=await reader.read();if(done)break;chunks.push(value);loaded+=value.byteLength;progress?.update(loaded,total);}}finally{reader.releaseLock();}
    return new Blob(chunks,{type:response.headers.get('Content-Type')||'application/octet-stream'});
  }
  global.DownloadProgress={start,blob,async run(task,anchor){const finish=start(anchor);try{await new Promise(resolve=>setTimeout(resolve,0));const result=await task();finish.complete();return result;}finally{finish();}}};
  function setup(){const button=document.getElementById('dl');if(!button||typeof button.onclick!=='function')return;const original=button.onclick;button.onclick=async function(event){if(button.disabled||busy.has(button))return;busy.add(button);try{return await global.DownloadProgress.run(()=>original.call(this,event),button);}finally{busy.delete(button);}};}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',setup,{once:true});else setup();
})(window);
