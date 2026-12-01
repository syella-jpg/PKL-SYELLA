<?php
require_once __DIR__.'/../includes/report_access.php';enforceReportAccess('users_api');
require_once __DIR__.'/../includes/database.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');$db=null;
try{
 $actor=reportRoleUser();portalAssertManager($actor);assertReportPermission('settings:users');$method=$_SERVER['REQUEST_METHOD']??'GET';if(!in_array($method,['GET','POST'],true))throw new RuntimeException('Gunakan GET atau POST.',405);
 $db=openReportConnection();portalUsersSchema($db);
 if($method==='POST'){$data=json_decode(file_get_contents('php://input'),true);if(!is_array($data)||!is_string($data['username']??null)||!in_array($data['username'],portalUserNames(),true)||!is_int($data['revision']??null)||$data['revision']<1)throw new InvalidArgumentException('Pilih user dan muat akses terbaru.');
  if(($data['action']??'')==='save'){if(!is_array($data['permissions']??null)||!array_is_list($data['permissions'])||array_filter($data['permissions'],static fn($v)=>!is_string($v)))throw new InvalidArgumentException('Daftar hak akses tidak valid.');$unknown=array_diff($data['permissions'],array_keys(portalFeatureCatalog()));$outside=array_diff($data['permissions'],portalUserMaximum($data['username']));if($unknown||$outside)throw new InvalidArgumentException('Pilihan fitur berada di luar lingkup akun ini.');portalSaveGrants($db,$actor,$data['username'],$data['permissions'],$data['revision']);}
  elseif(($data['action']??'')==='delete')portalDeleteUser($db,$actor,$data['username'],$data['revision']);else throw new InvalidArgumentException('Aksi tidak valid.');
 }
 $users=[];foreach(portalUserNames() as $username){$user=portalLoadUser($db,$username);if($user['deleted_at'])continue;$users[]=['username'=>$username,'role'=>$user['role'],'revision'=>$user['revision'],'permissions'=>$user['permissions'],'available'=>portalUserMaximum($username),'protected'=>$username==='admin 2'];}
 echo json_encode(['success'=>true,'users'=>$users,'catalog'=>portalFeatureCatalog()],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
}catch(Throwable $e){$code=(int)$e->getCode();http_response_code(in_array($code,[401,403,405,409],true)?$code:($e instanceof InvalidArgumentException?400:500));echo json_encode(['success'=>false,'message'=>$e instanceof InvalidArgumentException||in_array($code,[401,403,405,409],true)?$e->getMessage():'Kelola User belum dapat dimuat. Periksa koneksi database.']);}finally{if($db)$db->close();}
