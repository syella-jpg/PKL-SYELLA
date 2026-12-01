<?php
require_once __DIR__.'/../includes/report_access.php';enforceReportAccess('user_access_api');
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
if(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'){http_response_code(405);echo json_encode(['success'=>false,'message'=>'Gunakan GET.']);exit;}
echo json_encode(['success'=>true,'access'=>$GLOBALS['reportUserAccess']],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
