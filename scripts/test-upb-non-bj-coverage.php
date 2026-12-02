<?php
require __DIR__.'/../includes/upb_non_bj_coverage.php';require __DIR__.'/../includes/chart_data_status.php';
function coverageFixture(bool $missingSection=false): string {
 $xml='<?xml version="1.0"?><office:document-content xmlns:office="'.UPB_O.'" xmlns:table="'.UPB_T.'" xmlns:text="urn:oasis:names:tc:opendocument:xmlns:text:1.0"><office:body><office:spreadsheet><table:table table:name="UPB non BJ">';
 for($section=1;$section<=3;$section++){
  $xml.='<table:table-row><table:table-cell><text:p>BAGIAN</text:p></table:table-cell></table:table-row><table:table-row>';
  for($col=1;$col<=15;$col++){
   if($col===1)$xml.='<table:table-cell><text:p>Prod. Food 1</text:p></table:table-cell>';
   elseif($col===12||($col===13&&!($missingSection&&$section===3)))$xml.='<table:table-cell office:value-type="float" office:value="0"><text:p>0</text:p></table:table-cell>';
   elseif($col===14)$xml.='<table:table-cell table:formula="of:=0" office:value-type="float" office:value="0"><text:p>0</text:p></table:table-cell>';
   else $xml.='<table:table-cell/>';
  }
  $xml.='</table:table-row><table:table-row><table:table-cell><text:p>TOTAL</text:p></table:table-cell></table:table-row>';
 }
 $xml.='</table:table></office:spreadsheet></office:body></office:document-content>';$path=tempnam('/tmp','coverage-dummy-');$z=new ZipArchive();$z->open($path,ZipArchive::OVERWRITE);$z->addFromString('content.xml',$xml);$z->close();$bytes=file_get_contents($path);unlink($path);return $bytes;
}
if(upbNonBjCoveredMonths(coverageFixture())!==[9,10])throw new RuntimeException('Explicit zero in all sections must count; formula-only November must not count');
if(upbNonBjCoveredMonths(coverageFixture(true))!==[9])throw new RuntimeException('Missing WIP October must not be marked available');
$spec=chartStatusCatalog()['upb_non'];$a=['periods'=>['2026-09','2026-10'],'year_only'=>false];if(chartStatusDescribe($spec,'2026-10',$a)['state']!=='complete'||chartStatusDescribe($spec,'2026-11',$a)['state']!=='stale')throw new RuntimeException('October complete / November unavailable');
echo "PASS UPB non BJ coverage: three sections, zero inputs valid, formula-only months excluded, missing section rejected, October complete and November still stale. Synthetic ODS only.\n";
