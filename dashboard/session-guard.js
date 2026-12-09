/* Gate page visibility and API reads on a server-validated login session. */
(function (global) {
  'use strict';
  const key='konimex_login_user',nativeFetch=global.fetch.bind(global);
  const login=new URL('../login/login.html',location.href).href;
  const endpoint=location.protocol==='file:'?'http://127.0.0.1:8000/api/report.php?endpoint=user_access_api':new URL('../api/report.php?endpoint=user_access_api',location.href).href;
  let pending=null,verifiedToken='',redirecting=false,message=null;
  const session=()=>{try{const value=JSON.parse(sessionStorage.getItem(key)||'null');return value&&typeof value.username==='string'&&value.username.trim()&&typeof value.uploadToken==='string'&&/^[a-f0-9]{64}$/.test(value.uploadToken)?value:null;}catch{return null;}};
  const conceal=()=>document.documentElement.setAttribute('data-session-pending','');
  function reveal(){document.documentElement.removeAttribute('data-session-pending');}
  function redirect(){
    verifiedToken='';conceal();
    try{sessionStorage.removeItem(key);for(let i=sessionStorage.length-1;i>=0;i--){const name=sessionStorage.key(i);if(name&&/^(?:corporate_api_cache_|konimex_api_cache)/.test(name))sessionStorage.removeItem(name);}}catch{}
    if(!redirecting){redirecting=true;location.replace(login);}
  }
  function unavailable(){
    if(redirecting||message)return;
    const show=()=>{
      if(message||redirecting)return;
      message=document.createElement('div');message.className='portal-session-message';message.setAttribute('role','alert');
      message.style.cssText='visibility:visible;position:fixed;inset:0;z-index:2147483647;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:16px;background:#f3faff;color:#174565;font:14px Arial,sans-serif';
      const text=document.createElement('p');text.textContent='Sesi login belum dapat diperiksa. Silakan coba lagi.';
      const retry=document.createElement('button');retry.type='button';retry.textContent='Coba lagi';retry.onclick=()=>{message.remove();message=null;validate();};
      const link=document.createElement('a');link.href=login;link.textContent='Kembali ke login';message.append(text,retry,link);document.body.append(message);
    };
    if(document.body)show();else document.addEventListener('DOMContentLoaded',show,{once:true});
  }
  function validate(){
    const user=session();
    if(!user){redirect();return Promise.resolve(null);}
    if(pending)return pending;
    const token=user.uploadToken,background=verifiedToken===token;
    if(background)reveal();else{conceal();verifiedToken='';}
    const request=(async()=>{
      const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),30000);
      try{
        const response=await nativeFetch(endpoint,{cache:'no-store',headers:{Authorization:'Bearer '+token},signal:controller.signal});
        if(session()?.uploadToken!==token)return null;
        if(response.status===401||response.status===403){redirect();return null;}
        if(!response.ok)throw new Error('Session unavailable');
        const result=await response.json();
        if(session()?.uploadToken!==token)return null;
        if(!result?.success||!result.access||!Array.isArray(result.access.permissions))throw new Error('Session unavailable');
        verifiedToken=token;if(message){message.remove();message=null;}reveal();return result;
      }catch{if(session()?.uploadToken===token&&!background)unavailable();return null;}finally{clearTimeout(timer);}
    })();
    pending=request;request.finally(()=>{if(pending===request)pending=null;});return request;
  }
  const isApi=input=>{try{const u=new URL(typeof input==='string'||input instanceof URL?input:input.url,location.href);return (u.origin===location.origin||location.protocol==='file:'&&u.origin==='http://127.0.0.1:8000')&&/\/(?:api|dashboard|upload)\//.test(u.pathname)&&(/\.php$/.test(u.pathname)||u.searchParams.has('endpoint')||/_api$/.test(u.pathname)||u.pathname.endsWith('/upload'));}catch{return false;}};
  const denied=(status=401)=>new Response(JSON.stringify({success:false,message:status===401?'Silakan login untuk melanjutkan.':'Sesi login belum dapat diperiksa. Silakan coba lagi.'}),{status,headers:{'Content-Type':'application/json'}});
  const ready=validate();
  global.PortalSession={ready,validate,redirect,authenticated:()=>!!session()&&session().uploadToken===verifiedToken};
  global.fetch=async function(input,options){
    if(!isApi(input))return nativeFetch(input,options);
    if(session()?.uploadToken!==verifiedToken)await (pending||ready);
    const user=session();if(!user){redirect();return denied();}
    if(user.uploadToken!==verifiedToken)return denied(503);
    const token=verifiedToken,response=await nativeFetch(input,options);
    if(response.status===401&&session()?.uploadToken===token)redirect();return response;
  };
  global.addEventListener('pagehide',()=>{conceal();});
  global.addEventListener('pageshow',event=>{if(event.persisted)validate();});
  global.addEventListener('focus',()=>validate());
  global.addEventListener('storage',event=>{if(event.storageArea===sessionStorage&&event.key===key)validate();});
})(window);
