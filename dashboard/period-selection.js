/* Remember the last explicitly selected month across dashboard navigation. */
(function(g){
 'use strict';
 const valid=value=>typeof value==='string'&&/^20\d{2}-(0[1-9]|1[0-2])$/.test(value)&&value>='2025-01';
 function key(){const username=g.PortalAccess?.username?.();return username?'corporate_dashboard_period_v1:'+String(username).trim().toLowerCase():null;}
 function restore(fallback){
  try{const name=key(),saved=name?localStorage.getItem(name):null;return valid(saved)&&(!valid(fallback)||saved<=fallback)?saved:fallback;}catch{return fallback;}
 }
 function remember(period){
  if(!valid(period))return;
  try{const name=key();if(name)localStorage.setItem(name,period);}catch{/* Disabled storage must not prevent navigation or loading. */}
 }
 g.DashboardPeriod={restore,remember};
 document.addEventListener('change',event=>{if(event.target?.id==='period')remember(event.target.value);},true);
})(window);
