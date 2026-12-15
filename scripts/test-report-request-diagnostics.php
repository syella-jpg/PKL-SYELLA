<?php
// Synthetic exceptions only. No endpoints, credentials or live connections.
require_once __DIR__.'/../includes/report_request_diagnostics.php';
$error=new RuntimeException('password=synthetic-secret; SQL SELECT private; host=private-host',1045);
$log=reportFailureDiagnostic('synthetic-id','upload_files_api',500,$error);
foreach(['request=synthetic-id','endpoint=upload_files_api','status=500','type=RuntimeException','code=1045'] as $expected)if(!str_contains($log,$expected))throw new RuntimeException('Missing diagnostic '.$expected);
foreach(['synthetic-secret','SELECT private','private-host',__DIR__] as $forbidden)if(str_contains($log,$forbidden))throw new RuntimeException('Diagnostic leaked exception text or full path');
$log=reportFailureDiagnostic('synthetic-id','upload_files_api',500,null,['type'=>E_ERROR,'file'=>'/private/location/example.php','line'=>42,'message'=>'synthetic-secret']);
if(!str_contains($log,'fatal_type=1 file=example.php line=42')||str_contains($log,'/private')||str_contains($log,'synthetic-secret'))throw new RuntimeException('Fatal diagnostic unsafe');
echo "PASS failure correlation, exception/fatal type and code; no message, payload, SQL, credentials or full paths logged.\n";
