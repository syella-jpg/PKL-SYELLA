<?php
/** Grant the new Compliance menu to existing administrator accounts and QC. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../includes/database.php';
require __DIR__.'/../includes/portal_users.php';
$db=openReportConnection();
$GLOBALS['reportAccessUser']='admin 2';
$GLOBALS['reportUserPermissions']=portalUserMaximum('admin 2');
try{
 foreach(['admin 1','admin 2','test 1','qc'] as $username){
  $user=portalLoadUser($db,$username);
  if(!empty($user['deleted_at']))continue;
  if(!in_array('dashboard:compliance',$user['permissions'],true)){
   portalSaveGrants($db,'admin 2',$username,array_merge($user['permissions'],['dashboard:compliance']),$user['revision']);
  }
  $saved=portalLoadUser($db,$username);
  if(!in_array('dashboard:compliance',$saved['permissions'],true))throw new RuntimeException('Akses menu gagal disimpan.');
  echo $username.": Compliance menu enabled\n";
 }
}finally{$db->close();}
