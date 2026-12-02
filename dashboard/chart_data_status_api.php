<?php
require_once __DIR__.'/../includes/report_access.php';enforceReportAccess('chart_data_status_api');
require_once __DIR__.'/../includes/chart_data_status.php';require_once __DIR__.'/../includes/database.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');$db=null;
try{
 if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);throw new InvalidArgumentException('Gunakan GET untuk status sumber chart.');}
 foreach(['chart','tab','period'] as $key)if(!isset($_GET[$key])||!is_string($_GET[$key]))throw new InvalidArgumentException('Konteks dashboard tidak valid.');
 // Validate scope before opening the metadata connection.
 chartStatusDependencies($_GET['chart'],$_GET['tab'],(reportIsPharma()&&in_array($_GET['chart'],['selling-out','mcm','selling-in','unit-out','unit-in','ratio-biaya','ratio-rp','ratio-unit','mtm-contribution','achievement'],true)));
 $db=openReportConnection();
 if($_GET['chart']==='upb-konimex'){require_once __DIR__.'/../includes/upb_non_bj_coverage.php';ensureUpbNonBjCoverage($db,$_GET['period']);}
 $rows=chartDataStatus($db,$_GET['chart'],$_GET['tab'],$_GET['period'],(reportIsPharma()&&in_array($_GET['chart'],['selling-out','mcm','selling-in','unit-out','unit-in','ratio-biaya','ratio-rp','ratio-unit','mtm-contribution','achievement'],true)));
 echo json_encode(['success'=>true,'period'=>$_GET['period'],'data'=>$rows]);
}catch(Throwable $e){$code=(int)$e->getCode();http_response_code($code===403?403:($e instanceof InvalidArgumentException?(http_response_code()===405?405:400):500));error_log('Chart source metadata: '.get_class($e));echo json_encode(['success'=>false,'message'=>$e instanceof InvalidArgumentException?$e->getMessage():'Status kelengkapan data belum dapat diperiksa.']);}finally{if($db)$db->close();}
