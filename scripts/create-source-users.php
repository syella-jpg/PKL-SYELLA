<?php
/** Explicit one-time provisioning. Existing accounts and their grants are never overwritten. */
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../includes/database.php';require __DIR__.'/../includes/portal_users.php';
$accounts=[
 'mnj'=>['MNJ',['MNJ'],['sales-mnj']],
 'mtm'=>['MTM',['MTM'],[]],
 'scm'=>['SCM',['SERVICE LEVEL','DOI'],['service-level','doi-rm','doi-finished','doi-comparison']],
 'demand planing'=>['Demand planing',['BRANCH AVAILABILITY'],['branch-availability']],
 'operation'=>['Operation',['UPB non BJ'],['upb-konimex']],
 'qc'=>['QC',['complaint - Accident'],['compliance']]
];
$db=openReportConnection();portalUsersSchema($db);$db->begin_transaction();
try{
 foreach($accounts as $username=>[$name,$sections,$dashboards]){
  $q=portalUserQuery($db,'SELECT username FROM portal_users WHERE username=?','s',[$username]);$exists=$q->get_result()->fetch_assoc();$q->close();
  if($exists){echo $name.": existing account preserved\n";continue;}
  $grants=['account:login','menu:upload'];foreach($sections as $section)$grants[]='upload:'.$section;
  foreach($dashboards as $dashboard)$grants[]='dashboard:'.$dashboard;if($dashboards)$grants[]='action:png';
  $grants=portalValidateGrants($username,$grants);$json=json_encode($grants,JSON_THROW_ON_ERROR);$hash=password_hash('test',PASSWORD_DEFAULT);
  $q=portalUserQuery($db,'INSERT INTO portal_users(username,role,permissions) VALUES (?,?,?)','sss',[$username,$name,$json]);$q->close();
  $q=portalUserQuery($db,'INSERT INTO portal_user_credentials(username,display_name,password_hash) VALUES (?,?,?)','sss',[$username,$name,$hash]);$q->close();
  $q=portalUserQuery($db,"INSERT INTO portal_user_events(username,actor,action,permissions) VALUES (?,'admin 2','create',?)",'ss',[$username,$json]);$q->close();echo $name.": created\n";
 }
 foreach($accounts as $username=>[$name,$sections]){$user=portalLoadUser($db,$username);portalAssertActive($user);if(!portalCredentialValid($db,$username,'test'))throw new RuntimeException('Password verification failed for '.$name);foreach($sections as $section)if(!in_array('upload:'.$section,$user['permissions'],true))throw new RuntimeException('Missing upload grant for '.$name);}
 $db->commit();
 echo "PASS all six accounts: login test password and requested upload grants verified.\n";
}catch(Throwable $e){$db->rollback();throw $e;}finally{$db->close();}
