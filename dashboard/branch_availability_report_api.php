<?php
require_once __DIR__.'/../includes/report_access.php';
enforceReportAccess('branch_availability_report_api');
require_once __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/../includes/branch_availability.php';
require_once __DIR__.'/../includes/database.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
try {
    if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);throw new InvalidArgumentException('Gunakan GET untuk mengunduh sheet BRANCH AVAILABILITY.');}
    $period=$_GET['period']??'';if(!is_string($period))throw new InvalidArgumentException('Periode BRANCH AVAILABILITY tidak valid.');
    $db=openReportConnection();try{$book=loadBranchAvailability($db,$period,$source);}finally{$db->close();}$path=tempnam(sys_get_temp_dir(),'doi-report-');
    try{(new PhpOffice\PhpSpreadsheet\Writer\Ods($book))->save($path);$bytes=file_get_contents($path);if($bytes===false)throw new RuntimeException('Sheet BRANCH AVAILABILITY gagal dibuat.');}
    finally{@unlink($path);$book->disconnectWorksheets();}
    echo json_encode(['success'=>true,'base64'=>base64_encode($bytes),'source'=>$source]);
}catch(InvalidArgumentException $e){if(http_response_code()!==405)http_response_code(400);echo json_encode(['success'=>false,'message'=>$e->getMessage()]);}
catch(Throwable $e){http_response_code(500);echo json_encode(['success'=>false,'message'=>'Sheet BRANCH AVAILABILITY gagal dibuat.']);}
