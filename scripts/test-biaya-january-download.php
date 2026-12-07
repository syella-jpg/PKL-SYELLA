<?php
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../includes/biaya_template_history.php';
require __DIR__.'/../includes/raw_template_protection.php';
function checkJanuary($ok,$message){if(!$ok)throw new RuntimeException($message);}
// Exercise the actual endpoint's initialization/dispatch conditions without loading
// authentication, database settings, or connecting to any database.
$source=file_get_contents(__DIR__.'/../dashboard/report_input_template.php');
preg_match('/    \$rebuildFromHistory = [^;]+;/', $source, $assignment);
preg_match('/    if \(([^\n]+)\) \{\n        require_once __DIR__\.\'\/\.\.\/includes\/database.php\';\n        \$conn = openReportConnection\(\);/', $source, $dispatch);
checkJanuary(!empty($assignment[0])&&!empty($dispatch[1]),'Download dispatch not found');
foreach(range(1,12) as $month){
 $section='BIAYA';$period=sprintf('2026-%02d',$month);$rawData=false;
 eval($assignment[0]);$loadsHistory=eval('return '.$dispatch[1].';');
 checkJanuary($rebuildFromHistory&&$loadsHistory,'BIAYA must reach builder in '.$period);
}
$records=[];
foreach(['target','actual'] as $type)$records[]=['report_year'=>2026,'report_period'=>'2026-01','jenis'=>$type,'gb'=>1,'kategori'=>'EXIS','nomor_produk'=>1,'nama_produk'=>'Synthetic January','jan'=>$type==='target'?125.5:0,'feb'=>null];
$before=serialize($records);
foreach([$records,[]] as $history){
 $book=buildBiayaTemplateWithHistory('2026-01',$history);
 protectRawTemplate($book,'2026-01','BIAYA');
 checkJanuary(!$book->getSheetByName('TARGET')->getProtection()->getSheet(),'January target remains editable');
 checkJanuary(!$book->getSheetByName('REALISASI')->getProtection()->getSheet(),'January actual remains editable');
 $stream=fopen('php://temp','w+b');(new PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($stream);
 rewind($stream);$bytes=stream_get_contents($stream);fclose($stream);
 checkJanuary(str_starts_with($bytes,'PK'),'Download is an XLSX');
 if($history){
  checkJanuary($book->getSheetByName('TARGET')->getCell('E7')->getValue()===125.5,'Saved target retained');
  checkJanuary($book->getSheetByName('REALISASI')->getCell('E7')->getValue()===0.0,'Saved zero actual retained');
 }
 $book->disconnectWorksheets();
}
checkJanuary(serialize($records)===$before,'History mutated');
echo "PASS BIAYA all-month dispatch, January XLSX with/without history, editable cells, saved target/zero actual and immutable source. Synthetic fixtures only.\n";
