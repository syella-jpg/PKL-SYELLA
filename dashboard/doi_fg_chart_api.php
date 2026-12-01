<?php
require_once __DIR__.'/../includes/report_access.php';enforceReportAccess('doi_fg_chart_api');
require_once __DIR__.'/../vendor/autoload.php';require_once __DIR__.'/../includes/doi_input.php';require_once __DIR__.'/../includes/database.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');$db=null;
try{
 if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);throw new InvalidArgumentException('Gunakan GET untuk chart DOI.');}
 $period=$_GET['period']??'';if(!is_string($period))throw new InvalidArgumentException('Periode DOI tidak valid.');[$year,$month]=doiPeriod($period);$previous=sprintf('%04d-%02d',$month===1?$year-1:$year,$month===1?12:$month-1);
 $db=openReportConnection();$current=findDoiInput($db,$period);$prior=findDoiInput($db,$previous);
 echo json_encode(['success'=>true,'period'=>$period,'previous_period'=>$previous,'data'=>['current'=>$current['fg']??[],'previous'=>$prior['fg']??[]]]);
}catch(Throwable $e){http_response_code($e instanceof InvalidArgumentException?(http_response_code()===405?405:400):500);error_log('DOI FG chart: '.get_class($e));echo json_encode(['success'=>false,'message'=>$e instanceof InvalidArgumentException?$e->getMessage():'Data chart DOI belum dapat dimuat.']);}finally{if($db)$db->close();}
