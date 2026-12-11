<?php
require __DIR__.'/../includes/report_access.php';
function divisionCheck($ok,$message){if(!$ok)throw new RuntimeException($message);}
function divisionDeny($fn){try{$fn();}catch(InvalidArgumentException $e){return;}catch(RuntimeException $e){divisionCheck($e->getCode()===403,'403 required');return;}throw new RuntimeException('Unscoped access accepted');}
foreach(['pharma'=>[1,4],'hce'=>[2,3],'food'=>[5,6]] as $user=>$gbs){
 $GLOBALS['reportAccessUser']=$user;$GLOBALS['reportUserPermissions']=portalUserDefaults($user);
 divisionCheck(reportLoginValid($user,$user==='pharma'?'pharma':strtoupper($user))&&!reportLoginValid($user,'wrong password'),'Exact initial password');
 divisionCheck(reportRestricted()&&reportInputGbs()===$gbs,'Division scope');
 divisionCheck(in_array('action:download',portalUserDefaults($user),true),'Scoped report download enabled');
 divisionCheck(!in_array('settings:users',portalUserDefaults($user),true),'No global user manager');
 $rows=array_map(fn($n)=>['gb'=>(string)$n,'value'=>$n],range(1,6));
 $filtered=reportPharmaFilter('unit_api',['success'=>true,'data'=>$rows]);
 divisionCheck(array_column($filtered['data'],'gb')===array_map('strval',$gbs),'Only assigned GBs returned');
 divisionDeny(fn()=>reportPharmaRows($rows,'gb',true));
 foreach(['ethical_api','revenue_ibfm_api','revenue_kx_si_download','tm_bod_download'] as $api)divisionDeny(fn()=>assertReportRoleEndpoint($api,[],'GET'));
 divisionDeny(fn()=>assertReportRoleEndpoint('chart_data_status_api',['tab'=>'Corporate'],'GET'));
 assertReportRoleEndpoint('chart_data_status_api',['tab'=>strtoupper($user)],'GET');
 divisionDeny(fn()=>assertReportRoleEndpoint('report_input_template',['section'=>'BOD MNJ'],'GET'));
 divisionCheck(portalDefaultUser($user)['role']===($user==='pharma'?'Pharma':strtoupper($user)),'Manage-access account available');
}
echo "PASS HCE/FOOD passwords, default grants, GB read/write isolation and forbidden downloads. Synthetic data only.\n";
