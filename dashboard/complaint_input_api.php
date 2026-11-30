<?php
require_once __DIR__.'/../includes/report_access.php';enforceReportAccess('complaint_input_api');
require_once __DIR__.'/../includes/upload_file_locks.php';guardReportFileUpload('complaint_input_api');
require_once __DIR__.'/../vendor/autoload.php';require_once __DIR__.'/../includes/database.php';require_once __DIR__.'/../includes/complaint_input.php';
header('Content-Type: application/json; charset=utf-8');$db=null;
try{
 if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){http_response_code(405);throw new InvalidArgumentException('Gunakan POST untuk upload COMPLAINT.');}
 $period=$_POST['period']??'';if(!is_string($period))throw new InvalidArgumentException('Periode COMPLAINT tidak valid.');doiPeriod($period);
 $file=$_FILES['file']??null;if(!$file||$file['error']!==UPLOAD_ERR_OK||!is_uploaded_file($file['tmp_name']))throw new InvalidArgumentException('Pilih template raw data COMPLAINT.');
 $bytes=file_get_contents($file['tmp_name']);if($bytes===false)throw new InvalidArgumentException('File COMPLAINT tidak dapat dibaca.');
 $db=openReportConnection();$canonical=canonicalComplaintInput($bytes,$period,$db);$path=tempnam(sys_get_temp_dir(),'complaint-store-');try{(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($canonical))->save($path);$bytes=file_get_contents($path);}finally{@unlink($path);$canonical->disconnectWorksheets();}$db->query(file_get_contents(__DIR__.'/../database/migrations/2026-11-30-complaint-input.sql'));$filename=mb_substr(basename($file['name']),0,255);$base64=base64_encode($bytes);
 $q=$db->prepare('INSERT INTO `complaint`(report_period,filename,base64) VALUES(?,?,?) ON DUPLICATE KEY UPDATE filename=VALUES(filename),base64=VALUES(base64)');$q->bind_param('sss',$period,$filename,$base64);$q->execute();$q->close();
 echo json_encode(['success'=>true,'period'=>$period]);
}catch(InvalidArgumentException $e){if(http_response_code()!==405)http_response_code(400);echo json_encode(['success'=>false,'message'=>$e->getMessage()]);}
catch(Throwable $e){http_response_code(500);error_log('COMPLAINT upload: '.$e->getMessage());echo json_encode(['success'=>false,'message'=>'Upload COMPLAINT gagal. Periksa migrasi dan koneksi database.']);}
finally{if($db)$db->close();}
