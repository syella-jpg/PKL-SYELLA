<?php
require_once __DIR__.'/../includes/report_access.php';
enforceReportAccess('upb_bj_input_api');
require_once __DIR__.'/../includes/upload_file_locks.php';
guardReportFileUpload('upb_bj_input_api');
require_once __DIR__.'/../includes/database.php';require_once __DIR__.'/../includes/upb_bj_template_history.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
$origin=$_SERVER['HTTP_ORIGIN']??'';if(in_array($origin,['null','http://127.0.0.1:8000','http://localhost:8000'],true)){header('Access-Control-Allow-Origin: '.$origin);header('Vary: Origin');header('Access-Control-Allow-Methods: POST, OPTIONS');}
if(($_SERVER['REQUEST_METHOD']??'')==='OPTIONS'){http_response_code(204);exit;}$conn=null;
try{
 if(($_SERVER['REQUEST_METHOD']??'')!=='POST')throw new InvalidArgumentException('Gunakan POST untuk upload UPB BJ.');
 $period=$_POST['period']??'';if(!is_string($period)||!preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D',$period))throw new InvalidArgumentException('Periode UPB BJ tidak valid.');
 $file=$_FILES['file']??null;if(!$file||$file['error']!==UPLOAD_ERR_OK)throw new InvalidArgumentException('Upload file ODS UPB BJ gagal.');$bytes=file_get_contents($file['tmp_name']);if($bytes===false)throw new InvalidArgumentException('File tidak dapat dibaca.');validateUpbBjOds($bytes,$period);validateUpbBjSelectedMonthHasRows($bytes,$period);
 $conn=openReportConnection();ensureUpbBjInputStore($conn);
 require_once __DIR__.'/../includes/raw_native_period.php';guardStoredNativePeriod($conn,'upb bj kx',$period,$bytes);
 // A corrected month must also replace that month in any later saved
 // snapshots; otherwise the August snapshot can hide a newly uploaded July.
 $future=[];$last=substr($period,0,4).'-12';$q=$conn->prepare('SELECT report_period,base64 FROM `upb bj kx` WHERE report_period>? AND report_period<=? ORDER BY report_period');$q->bind_param('ss',$period,$last);$q->execute();$result=$q->get_result();
 while($row=$result->fetch_assoc()){$saved=base64_decode($row['base64'],true);if($saved===false)throw new RuntimeException('Riwayat UPB BJ tidak valid.');$future[$row['report_period']]=base64_encode(propagateUpbBjEarlierMonths($saved,$bytes,$period));}$q->close();
 $base64=base64_encode($bytes);$conn->begin_transaction();
 try{$q=$conn->prepare('INSERT INTO `upb bj kx` (report_period,base64) VALUES (?,?) ON DUPLICATE KEY UPDATE base64=VALUES(base64)');$q->bind_param('ss',$period,$base64);$q->execute();$q->close();
  if($future){$q=$conn->prepare('UPDATE `upb bj kx` SET base64=? WHERE report_period=?');foreach($future as $futurePeriod=>$futureBase64){$q->bind_param('ss',$futureBase64,$futurePeriod);$q->execute();}$q->close();}
  $conn->commit();
 }catch(Throwable $e){$conn->rollback();throw $e;}
 echo json_encode(['success'=>true,'period'=>$period]);
}catch(InvalidArgumentException $e){http_response_code(400);echo json_encode(['success'=>false,'message'=>$e->getMessage()]);}catch(Throwable $e){error_log('UPB BJ input: '.$e->getMessage());http_response_code(500);echo json_encode(['success'=>false,'message'=>'UPB BJ gagal disimpan. Periksa koneksi database.']);}finally{if($conn)$conn->close();}
