<?php
/** Provision the explicitly requested Treasury upload account. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../includes/database.php';
require __DIR__.'/../includes/portal_users.php';
$db=openReportConnection();
try{
 portalUsersSchema($db);
 $username='treasury';
 $permissions=['account:login','menu:upload','upload:BOD BI.Opr & BOD BI.SDM'];
 $permissions=portalValidateGrants($username,$permissions);
 $db->begin_transaction();
 try{
  $q=portalUserQuery($db,'SELECT username FROM portal_users WHERE username=? FOR UPDATE','s',[$username]);$exists=$q->get_result()->fetch_assoc();$q->close();
  if($exists)throw new RuntimeException('Akun TREASURY sudah ada; password dan aksesnya tidak diubah.');
  $json=json_encode($permissions,JSON_THROW_ON_ERROR);$hash=password_hash('test',PASSWORD_DEFAULT);
  $q=portalUserQuery($db,'INSERT INTO portal_users(username,role,permissions) VALUES (?,?,?)','sss',[$username,'TREASURY',$json]);$q->close();
  $q=portalUserQuery($db,'INSERT INTO portal_user_credentials(username,display_name,password_hash) VALUES (?,?,?)','sss',[$username,'TREASURY',$hash]);$q->close();
  $q=portalUserQuery($db,"INSERT INTO portal_user_events(username,actor,action,permissions) VALUES (?,'admin 2','create',?)",'ss',[$username,$json]);$q->close();
  $saved=portalLoadUser($db,$username);portalAssertActive($saved);
  if($saved['permissions']!==$permissions||!portalLoginPasswordValid($db,$username,'test'))throw new RuntimeException('Verifikasi akun TREASURY gagal.');
  $db->commit();echo "PASS TREASURY created: login and BOD BI.Opr & BOD BI.SDM upload verified.\n";
 }catch(Throwable $e){$db->rollback();throw $e;}
}finally{$db->close();}
