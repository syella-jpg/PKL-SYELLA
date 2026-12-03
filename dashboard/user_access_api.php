<?php
require_once __DIR__.'/../includes/report_access.php';enforceReportAccess('user_access_api');
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
try{
 $method=$_SERVER['REQUEST_METHOD']??'GET';
 if($method==='GET'){echo json_encode(['success'=>true,'access'=>$GLOBALS['reportUserAccess']],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;}
 if($method!=='POST'){http_response_code(405);echo json_encode(['success'=>false,'message'=>'Gunakan GET atau POST.']);exit;}
 $data=json_decode(file_get_contents('php://input'),true);
 if(!is_array($data)||($data['action']??'')!=='change_password')throw new InvalidArgumentException('Permintaan tidak valid.');
 $db=openReportConnection();try{portalChangePassword($db,reportRoleUser(),$data);}finally{$db->close();}
 setcookie('konimex_report_session','',['expires'=>time()-3600,'path'=>'/','httponly'=>true,'samesite'=>'Lax']);
 echo json_encode(['success'=>true,'message'=>'Kata sandi berhasil diubah. Silakan login kembali.']);
}catch(Throwable $e){http_response_code($e instanceof InvalidArgumentException?400:500);echo json_encode(['success'=>false,'message'=>$e instanceof InvalidArgumentException?$e->getMessage():'Kata sandi gagal diubah. Coba lagi.']);}
