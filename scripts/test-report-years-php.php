<?php
// Offline synthetic workbooks only. No connection or production endpoint is opened.
require_once __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/../includes/bod_jml_sdm_input_store.php';
require_once __DIR__.'/../includes/bod_mnj_workbook.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Ods;
function expectYear($ok,$message){if(!$ok)throw new RuntimeException($message);}
$book=new Spreadsheet();$sheet=$book->getActiveSheet();$sheet->setTitle('BOD JML SDM');
$sheet->fromArray([['KETERANGAN','REAL 2025','PLAN 2026','PLAN S/D BULAN INI','REAL S/D BULAN INI','SELISIH'],['Synthetic',123,2025,10,20,10]]);
$path=tempnam(sys_get_temp_dir(),'year-test-');
try{
 (new Ods($book))->save($path);$original=file_get_contents($path);
 foreach([2026,2027,2028,2029] as $year){
  $bytes=bodJmlSdmYearLabels($original,$year.'-10');validateBodJmlSdmInputBytes($bytes,$year.'-10');
  file_put_contents($path,$bytes);$read=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);$s=$read->getActiveSheet();
  expectYear($s->getCell('B1')->getValue()==='REAL '.($year-1),'Prior label wrong');
  expectYear($s->getCell('C1')->getValue()==='PLAN '.$year,'Current label wrong');
  expectYear((float)$s->getCell('B2')->getValue()===123.0&&(float)$s->getCell('C2')->getValue()===2025.0,'Numeric input changed');
  $read->disconnectWorksheets();
 }
 $m=new Spreadsheet();$s=$m->getActiveSheet();$s->setTitle('REVENUE EDP MNJ');$r=1;
 foreach([2026,2027,2028,2029] as $year)foreach(['REVENUE','BIAYA','MCM'] as $kind){
  $s->setCellValue('A'.$r,$kind.' TAHUN '.$year);$s->setCellValue('B'.($r+1),'TOTAL ETHICAL');$s->setCellValue('C'.($r+1),$kind==='REVENUE'?100:($kind==='BIAYA'?30:999));$r+=3;
 }
 fillEdpMcmEthical($m);
 for($r=8;$r<36;$r+=9){expectYear($s->getCell('C'.$r)->isFormula(),'Missing MCM formula');expectYear($s->getCell('C'.$r)->getOldCalculatedValue()===70,'Wrong MCM year');}
 $a=new Spreadsheet();$source=$a->getActiveSheet();$source->fromArray([['','SALES MNJ TH 2026'],['','','S/D OKTOBER'],['','ETHICAL',10]]);$source->setCellValue('P2','TOTAL REALISASI');$source->setCellValue('M3',7);$source->setCellValue('N3',8);$source->setCellValue('P3',20);
 $b=clone $source;$b->setCellValue('M3',999);$b->setCellValue('N3',888);$b->setCellValue('P3',777);
 mergeBodMnjAnnualTotals($source,$b,10);
 expectYear($source->getCell('M3')->getValue()===7,'October overwritten');expectYear($source->getCell('N3')->getValue()===888,'November history missing');expectYear($source->getCell('P3')->getValue()===777,'Annual total missing');
 echo "PASS PHP annual labels and MCM 2026–2029, numeric inputs preserved, same-month vs annual BOD totals. Synthetic workbooks only.\n";
}finally{@unlink($path);}
