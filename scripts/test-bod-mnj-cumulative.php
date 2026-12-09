<?php
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/bod_mnj_workbook.php';require __DIR__.'/test-raw-native-period.php';require __DIR__.'/../includes/bod_mnj_input_template.php';
$months=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
$rows=[array_merge(['','PARAMETER','S/D MARET'],$months),array_merge(['','TARGET',0],[100,250,400]),array_merge(['','AKTUAL',0],[80,200,320]),array_merge(['','%',0],[.8,.8,.8])];
$b=new \PhpOffice\PhpSpreadsheet\Spreadsheet();$s=$b->getActiveSheet();$s->setTitle('BOD MNJ');$s->fromArray($rows);
convertBodMnjCumulativeToMonthly($s);populateBodMnjYtd($s,'2026-03');
foreach(['D2'=>100,'E2'=>150,'F2'=>150,'C2'=>400,'D3'=>80,'E3'=>120,'F3'=>120,'C3'=>320,'C4'=>.8] as $a=>$v)verifyNative(abs($s->getCell($a)->getCalculatedValue()-$v)<.00001,'Monthly report / YTD at '.$a);
$b->disconnectWorksheets();
$bytes=buildBodMnjInputTemplateOds('2026-03',dummyOds(['BOD MNJ'=>$rows]));$cells=upbBjCells(upbBjTables(rawPeriodDocument($bytes))['BOD MNJ']);
verifyNative($cells[2][3]->getAttributeNS(UPB_O,'value')==='400','Raw template summary reads selected cumulative input');
verifyNative(!str_contains($cells[2][3]->getAttributeNS(UPB_T,'formula'),'SUM('),'No sum of cumulative inputs');
verifyNative($cells[2][5]->getAttributeNS(UPB_O,'value')==='250','Raw cumulative input untouched');
echo "PASS synthetic cumulative input 100/250/400 -> monthly report 100/150/150, YTD 400; actual/target ratios and untouched input.\n";
