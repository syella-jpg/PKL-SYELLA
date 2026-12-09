<?php
require __DIR__.'/test-raw-native-period.php';require __DIR__.'/../includes/bod_mnj_input_template.php';
$months=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
$rows=[['','SALES MNJ TH 2026'],array_merge(['','PARAMETER','S/D MARET'],$months),array_merge(['','TARGET','=IF(COUNT(F3)=0,"",F3)'],[100,200,300,400,500,600,700,800,900,1000,1100,1200]),array_merge(['','AKTUAL','=IF(COUNT(F4)=0,"",F4)'],[80,160,240]),array_merge(['','%','=C4/C3'],[.8,.8,.8])];
$march=protectRawNativePeriod(buildBodMnjInputTemplateOds('2026-03',dummyOds(['BOD MNJ'=>$rows])),'2026-03');
$april=protectRawNativePeriod(buildBodMnjInputTemplateOds('2026-04',$march),'2026-04');
assertBodMnjInputPeriod('2026-04',$march,$april);
$doc=rawPeriodDocument($april);$cells=upbBjCells(upbBjTables($doc)['BOD MNJ']);
$headers=rawNativeMonthHeaders($cells[2]);verifyNative(!isset($headers[3]),'S/D April summary excluded from monthly inputs');verifyNative(($headers[7]??null)===3,'Real April input retained');
// Fill only April actual, without changing annual targets or Jan-Mar.
$path=tempnam('/tmp','dummy-april-edit-');try{file_put_contents($path,$april);$b=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);$b->getSheetByName('BOD MNJ')->setCellValue('G4',320);$w=new \PhpOffice\PhpSpreadsheet\Writer\Ods($b);$w->setPreCalculateFormulas(false);$w->save($path);$edited=file_get_contents($path);$b->disconnectWorksheets();assertBodMnjInputPeriod('2026-04',$march,$edited);}finally{unlink($path);}
echo "PASS synthetic March -> April download/upload untouched and April actual edits; S/D summary is not a locked target input.\n";
