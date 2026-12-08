<?php
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../includes/unit_sell_out_targets.php';
function noIbCheck($ok,$message){if(!$ok)throw new RuntimeException($message);}
$endpoint=file_get_contents(__DIR__.'/../dashboard/unit_sell_out_targets_api.php');
$start=strpos($endpoint,' // IB UNIT belongs to GM IB.');$end=strpos($endpoint,' $conn=openReportConnection();',$start);
$method='POST';$records=[['product'=>'ib','units'=>999],['product'=>'gb1','units'=>123]];$inputData=['inputs'=>['ib'=>['A'=>[999]],'gb1'=>['A'=>[123]]],'ib_shared'=>true];
eval(substr($endpoint,$start,$end-$start));
noIbCheck(array_column($records,'product')===['gb1']&&!isset($inputData['inputs']['ib'])&&!isset($inputData['ib_shared']),'Legacy upload could overwrite IB');
$book=buildUnitSellOutProductTemplate('2026-11');
noIbCheck(!$book->getSheetByName('IB'),'IB removed from new download');
$gb=$book->getSheetByName('GB 1');$gb->setCellValue('B8','Synthetic unit');$gb->setCellValue('D8',123);
$data=parseUnitSellOutInputTemplate($book,2026);
noIbCheck(!isset($data['inputs']['ib']),'Upload must not replace IB payload');
noIbCheck(!in_array('ib',array_column($data['records'],'product'),true),'Upload must not delete or insert IB targets');
noIbCheck($data['inputs']['gb1']['rows'][0]['months'][0]===123.0,'GB values unchanged');
$parts=['A'=>array_fill(0,12,100),'B'=>array_fill(0,12,20),'actual_A'=>array_fill(0,12,5),'actual_B'=>array_fill(0,12,2)];
$history=[['report_year'=>2026,'product'=>'ib','payload'=>json_encode($parts)]];$snapshot=serialize($history);
$restored=buildUnitSellOutProductWithHistory('2026-11',$history);
noIbCheck(!$restored->getSheetByName('IB'),'IB history must not recreate input sheet');
noIbCheck(serialize($history)===$snapshot,'Stored source unchanged');
$gm=new PhpOffice\PhpSpreadsheet\Spreadsheet();$sheet=$gm->getActiveSheet();$sheet->setTitle('GM IB');appendIbUnitTable($sheet,'2026-11',true);fillIbUnitTable($sheet,true,$parts,'2026-11');
$read=readIbUnitTable($sheet,true);noIbCheck($read['A'][0]===100.0&&$read['B'][0]===20.0,'GM IB target input still works');
$monthly=ibUnitMonthlyRecords(2026,$read);noIbCheck((float)$monthly[0]['units']===120.0,'Report placement retains monthly IB source');
foreach(['Xlsx','Ods'] as $format){$path=tempnam('/tmp','no-ib-');try{PhpOffice\PhpSpreadsheet\IOFactory::createWriter($book,$format)->save($path);$loaded=PhpOffice\PhpSpreadsheet\IOFactory::load($path);$parsed=parseUnitSellOutInputTemplate($loaded,2026);noIbCheck(!isset($parsed['inputs']['ib']),'Roundtrip recreated IB');$loaded->disconnectWorksheets();}finally{unlink($path);}}
echo "PASS no IB sheet in new target download/history/XLSX/ODS; uploads exclude IB replacement; GM IB and monthly report source preserved. Synthetic fixtures only.\n";
