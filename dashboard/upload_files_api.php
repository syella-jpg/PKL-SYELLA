<?php
require_once __DIR__.'/../includes/report_access.php';
enforceReportAccess('upload_files_api');
require_once __DIR__.'/../includes/database.php';
require_once __DIR__.'/../includes/upload_file_locks.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');uploadGuardCors();
$method=$_SERVER['REQUEST_METHOD']??'GET';if($method==='OPTIONS'){http_response_code(204);exit;}$db=null;$loginStage='request';
try{
 if(!in_array($method,['GET','POST'],true))throw new InvalidArgumentException('Gunakan GET atau POST.');
 $data=$method==='POST'?json_decode(file_get_contents('php://input'),true):$_GET;if(!is_array($data))throw new InvalidArgumentException('Permintaan tidak valid.');
 $loginStage='connection';$db=openReportConnection();$loginStage='session-schema';uploadLockSchema($db);
 if($method==='POST'&&($data['action']??'')==='login'){
  $user=strtolower(trim((string)($data['username']??'')));$password=$data['password']??'';
  $loginStage='credentials';
  if(!is_string($password)||!portalLoginPasswordValid($db,$user,$password))throw new RuntimeException('Username atau password salah.',401);
  $loginStage='account-schema';portalUsersSchema($db);
  $loginStage='account';$account=portalLoadUser($db,$user);portalAssertActive($account);
  if(portalTryUpgradeDivisionDownload($db,$user)){$account=portalLoadUser($db,$user);portalAssertActive($account);}
  $loginStage='session-create';
  $token=bin2hex(random_bytes(32));$hash=hash('sha256',$token);
  $q=uploadLockQuery($db,'INSERT INTO report_upload_sessions(token_hash,username,expires_at) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 1 DAY))','ss',[$hash,$user]);$q->close();
  setcookie('konimex_report_session',$token,['expires'=>time()+86400,'path'=>'/','httponly'=>true,'secure'=>(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off'),'samesite'=>'Lax']);
  echo json_encode(['success'=>true,'token'=>$token,'access'=>portalPublicAccess($account)]);exit;
 }
 // Session token travels in a header for GET to avoid leaking it in URLs/logs.
 $auth=$_SERVER['HTTP_AUTHORIZATION']??'';$token=preg_match('/^Bearer ([a-f0-9]{64})$/D',$auth,$m)?$m[1]:(string)($data['upload_token']??'');
 $user=uploadSessionUser($db,$token);
 if($method==='POST'&&($data['action']??'')==='logout'){$hash=hash('sha256',$token);$q=uploadLockQuery($db,'DELETE FROM report_upload_sessions WHERE token_hash=?','s',[$hash]);$q->close();setcookie('konimex_report_session','',['expires'=>time()-3600,'path'=>'/','httponly'=>true,'samesite'=>'Lax']);echo json_encode(['success'=>true]);exit;}
 if(!uploadCanManage($user))throw new RuntimeException('Kelola File hanya tersedia untuk admin 2.',403);
 $period=$data['period']??'';if(!is_string($period)||!preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D',$period))throw new InvalidArgumentException('Pilih periode laporan yang valid.');
 foreach(uploadFileCatalog() as $section)uploadSeedLegacy($db,$section,$period);
 if($method==='POST'){
  if(!in_array($data['action']??'',['unlock','lock'],true)||!is_string($data['section']??null))throw new InvalidArgumentException('Aksi tidak valid.');
  if($data['action']==='lock')uploadLockRelock($db,uploadCanonicalSection($data['section']),$period,$user);
  else uploadLockUnlock($db,uploadCanonicalSection($data['section']),$period,$user);
 }
 foreach(uploadFileCatalog() as $section)uploadSeedLegacy($db,$section,$period);
 $q=uploadLockQuery($db,'SELECT section,has_upload,locked,filename,uploaded_by,uploaded_at,unlocked_by,unlocked_at,revision FROM report_upload_files WHERE report_period=?','s',[$period]);$stored=[];
 foreach($q->get_result()->fetch_all(MYSQLI_ASSOC) as $row)$stored[$row['section']]=$row;$q->close();
 $rows=[];foreach(uploadFileCatalog() as $section){$record=$stored[$section]??[];if(empty($record['has_upload'])&&!uploadIsAnnual($section)){ $effective=uploadEffectiveMetadata($db,$section,$period);if($effective)$record=array_merge($record,$effective);}$rows[]=array_merge(['section'=>$section,'filename'=>null,'uploaded_by'=>null,'uploaded_at'=>null,'unlocked_by'=>null,'unlocked_at'=>null,'revision'=>0,'annual'=>uploadIsAnnual($section)],$record,['uploaded'=>!empty($record['has_upload']),'locked'=>!empty($record['locked'])]);}
 echo json_encode(['success'=>true,'period'=>$period,'canUnlock'=>uploadCanUnlock($user)&&reportPermission('files:unlock'),'timezone'=>'Asia/Jakarta','data'=>$rows]);
}catch(Throwable $error){
 $missingField='';
 if((int)$error->getCode()===1364&&preg_match("/Field '([a-zA-Z0-9_]+)' doesn't have a default value/i",$error->getMessage(),$fieldMatch))$missingField=' missing-field '.$fieldMatch[1];
 error_log('Upload/login backend: stage '.$loginStage.' '.get_class($error).' code '.(int)$error->getCode().$missingField);$code=(int)$error->getCode();http_response_code(in_array($code,[401,403,423],true)?$code:($error instanceof InvalidArgumentException?400:500));echo json_encode(['success'=>false,'message'=>$error instanceof InvalidArgumentException||in_array($code,[401,403,423],true)?$error->getMessage():(($data['action']??'')==='login'?'Login gagal diproses. Periksa konfigurasi database dan file migrasi di server.':'Kelola File gagal diakses. Periksa migrasi dan koneksi database.')]);}
finally{if($db)$db->close();}
