<?php
// Independent PHP workers, temporary synthetic artifacts only.
require_once __DIR__.'/../includes/report_artifact_cache.php';
$marker=tempnam('/tmp','artifact-count-');$child=tempnam('/tmp','artifact-worker-');$key=bin2hex(random_bytes(20));$processes=[];
try{
 $code='<?php require '.var_export(realpath(__DIR__.'/../includes/report_artifact_cache.php'),true).'; echo cachedReportArtifact("concurrency-test",$argv[1],static function()use($argv){file_put_contents($argv[2],"build\\n",FILE_APPEND|LOCK_EX);usleep(150000);return "synthetic-result";});';
 file_put_contents($child,$code);
 foreach(range(1,4) as $_){$pipes=[];$p=proc_open([PHP_BINARY,$child,$key,$marker],[1=>['pipe','w'],2=>['pipe','w']],$pipes);if(!is_resource($p))throw new RuntimeException('Worker did not start');$processes[]=[$p,$pipes];}
 foreach($processes as [$p,$pipes]){$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$status=proc_close($p);if($status!==0||$out!=='synthetic-result')throw new RuntimeException('Worker failure '.$err);}
 if(file_get_contents($marker)!=="build\n")throw new RuntimeException('Duplicate artifact builds');
 echo "PASS four concurrent requests build once and return independent complete results.\n";
}finally{@unlink($child);@unlink($marker);}
