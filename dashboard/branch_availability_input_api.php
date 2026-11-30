<?php
require_once __DIR__.'/../includes/report_access.php';enforceReportAccess('branch_availability_input_api');
require_once __DIR__.'/../includes/upload_file_locks.php';guardReportFileUpload('branch_availability_input_api');
require_once __DIR__.'/../vendor/autoload.php';require_once __DIR__.'/../includes/database.php';require_once __DIR__.'/../includes/branch_availability.php';
header('Content-Type: application/json; charset=utf-8');$db=null;
try{
 if(($_SERVER['REQUEST_METHOD']??'')!=='POST'){http_response_code(405);throw new InvalidArgumentException('Gunakan POST untuk upload BRANCH AVAILABILITY.');}
 $period=$_POST['period']??'';if(!is_string($period))throw new InvalidArgumentException('Periode BRANCH AVAILABILITY tidak valid.');doiPeriod($period);
 $file=$_FILES['file']??null;if(!$file||$file['error']!==UPLOAD_ERR_OK||!is_uploaded_file($file['tmp_name']))throw new InvalidArgumentException('Pilih template raw data BRANCH AVAILABILITY.');
 $bytes=file_get_contents($file['tmp_name']);if($bytes===false)throw new InvalidArgumentException('File BRANCH AVAILABILITY tidak dapat dibaca.');readBranchAvailability($bytes,$period);
 $db=openReportConnection();$db->query(file_get_contents(__DIR__.'/../database/migrations/2026-11-30-branch-availability-input.sql'));$filename=mb_substr(basename($file['name']),0,255);$base64=base64_encode($bytes);
 $q=$db->prepare('INSERT INTO `branch availability`(report_period,filename,base64) VALUES(?,?,?) ON DUPLICATE KEY UPDATE filename=VALUES(filename),base64=VALUES(base64)');$q->bind_param('sss',$period,$filename,$base64);$q->execute();$q->close();
 echo json_encode(['success'=>true,'period'=>$period]);
}catch(InvalidArgumentException $e){if(http_response_code()!==405)http_response_code(400);echo json_encode(['success'=>false,'message'=>$e->getMessage()]);}
catch(Throwable $e){http_response_code(500);error_log('BRANCH AVAILABILITY upload: '.$e->getMessage());echo json_encode(['success'=>false,'message'=>'Upload BRANCH AVAILABILITY gagal. Periksa migrasi dan koneksi database.']);}
finally{if($db)$db->close();}
