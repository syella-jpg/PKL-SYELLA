<?php
// Generated template fixtures only; no DB/API/private workbook.
require_once __DIR__.'/../includes/upb_distr_input_store.php';
$GLOBALS['rawTemplateSheetPassword']='synthetic-'.bin2hex(random_bytes(8));
$start=microtime(true);$a=loadUpbDistrDownloadArtifact('2026-11','UPB DISTR',null);$cold=microtime(true)-$start;
$start=microtime(true);$b=loadUpbDistrDownloadArtifact('2026-11','UPB DISTR',null);$warm=microtime(true)-$start;
if($a!==$b)throw new RuntimeException('Repeated derived result differs');
$doc=rawPeriodDocument($b);$tables=upbBjTables($doc);
if(!isset($tables['NOVEMBER'],$tables['REKAP']))throw new RuntimeException('Expected sheets absent');
$c=loadUpbDistrDownloadArtifact('2026-12','UPB DISTR',null);
if(!isset(upbBjTables(rawPeriodDocument($c))['DESEMBER']))throw new RuntimeException('Period cache mixed');
$GLOBALS['rawTemplateSheetPassword'].='changed';$d=loadUpbDistrDownloadArtifact('2026-11','UPB DISTR',null);
if($d===$a)throw new RuntimeException('Protection password did not invalidate');
echo 'PASS template reuse, period and protection isolation; local build '.round($cold,3).'s, repeated download '.round($warm,3)."s.\n";
