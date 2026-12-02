<?php
require __DIR__.'/../includes/portal_users.php';
$GLOBALS['reportAccessUser']='operation';$GLOBALS['reportUserPermissions']=['account:login','menu:upload','upload:UPB non BJ','dashboard:upb-konimex','action:png'];
$public=portalPublicAccess(['username'=>'operation','role'=>'Operation','revision'=>1,'permissions'=>$GLOBALS['reportUserPermissions']]);if($public['tabs']['UPB Konimex.html']!==['Rusak Produksi Non barang Jadi'])throw new RuntimeException('Wrong scope');
portalAssertEndpoint('upb_non_bj_report_api',[],'GET');portalAssertEndpoint('chart_data_status_api',['chart'=>'upb-konimex','tab'=>'Rusak Produksi Non barang Jadi'],'GET');
foreach([['chart_data_status_api',['chart'=>'upb-konimex','tab'=>'Barang Jadi']],['chart_data_status_api',['chart'=>'upb-konimex','tab'=>'Korporat']],['upb_bj_report_api',[]]] as [$api,$data]){try{portalAssertEndpoint($api,$data,'GET');throw new RuntimeException('Forbidden tab allowed');}catch(RuntimeException $e){if($e->getCode()!==403)throw $e;}}
echo "PASS Operation: non-BJ allowed, Corporate/Barang Jadi status and BJ source rejected; public tab scope limited.\n";
