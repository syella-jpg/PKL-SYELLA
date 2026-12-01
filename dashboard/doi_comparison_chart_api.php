<?php
require_once __DIR__.'/../includes/report_access.php';enforceReportAccess('doi_comparison_chart_api');
require_once __DIR__.'/../vendor/autoload.php';require_once __DIR__.'/../includes/doi_input.php';require_once __DIR__.'/../includes/database.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');$db=null;
try{
 if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);throw new InvalidArgumentException('Gunakan GET untuk chart DOI.');}
 $period=$_GET['period']??'';if(!is_string($period))throw new InvalidArgumentException('Periode DOI tidak valid.');doiPeriod($period);
 $db=openReportConnection();$current=findDoiInput($db,$period);echo json_encode(['success'=>true,'period'=>$period,'data'=>$current['comparison']??[]]);
}catch(Throwable $e){http_response_code($e instanceof InvalidArgumentException?(http_response_code()===405?405:400):500);error_log('DOI comparison chart: '.get_class($e));echo json_encode(['success'=>false,'message'=>$e instanceof InvalidArgumentException?$e->getMessage():'Data chart DOI FG belum dapat dimuat.']);}finally{if($db)$db->close();}
