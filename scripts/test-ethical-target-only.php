<?php
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../includes/unit_sell_out_targets.php';
require __DIR__.'/../includes/ethical_source_template.php';
function targetCheck($ok,$message){if(!$ok)throw new RuntimeException($message);}
$book=buildEthicalSourceTemplate('2026-01');
$sheet=$book->getSheetByName('PRODUK NAS');
targetCheck(isEthicalSourceTemplate($book),'V7 recognized');
foreach(['PRODUK NAS','REKAP'] as $name)foreach($book->getSheetByName($name)->getCellCollection()->getCoordinates() as $address){$v=$book->getSheetByName($name)->getCell($address)->getValue();if(is_string($v)&&!str_starts_with($v,'='))targetCheck(!preg_match('/\bREAL(?:ISASI)?\b/i',$v),'Unexpected REAL header/instruction');}
$layouts=locateEthicalProductTables($sheet,2026,false,true);
foreach($layouts as $kind=>$layout){$r=$layout['first'];$sheet->setCellValue('B'.$r,'Synthetic '.$kind);$sheet->setCellValue('D'.$r,100);foreach($layout['columns']['months'] as $m=>$metrics){targetCheck(array_keys($metrics)===['unit','hna'],'Only target pair');$sheet->setCellValue([$metrics['unit'],$r],$m+1);}}
function checkMonthHeaders($book){
    $sheet=$book->getSheetByName('PRODUK NAS');
    foreach(locateEthicalProductTables($sheet,2026,false,true) as $layout)foreach(unitSellOutInputMonths() as $m=>$name){
        $column=5+$m*2;$header=$layout['header'];
        targetCheck($sheet->getCell([$column,$header])->getValue()===$name,'Visible month '.$name);
        $left=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column);$right=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column+1);
        targetCheck(isset($sheet->getMergeCells()[$left.$header.':'.$right.$header]),'Month spans exactly UNIT/HNA');
    }
}
checkMonthHeaders($book);
$data=parseEthicalSourceTemplate($book,'2026-01');
targetCheck($data['summary']['unit']['existing'][0]===2.0&&$data['summary']['hna']['new'][11]===2400.0,'Targets computed');
targetCheck(!isset($data['inputs']['actual_unit']),'No realization input');
$history=buildEthicalSourceWithHistory('2026-06',['report_year'=>2026,'payload'=>json_encode($data['inputs'])]);
targetCheck(parseEthicalSourceTemplate($history,'2026-06')===$data,'History roundtrip');
foreach(['Xlsx','Ods'] as $format){$path=tempnam('/tmp','ethical-target-');try{$writer=\PhpOffice\PhpSpreadsheet\IOFactory::createWriter($history,$format);$writer->setPreCalculateFormulas(false);$writer->save($path);$loaded=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);checkMonthHeaders($loaded);targetCheck(parseEthicalSourceTemplate($loaded,'2026-06')===$data,$format.' roundtrip');$loaded->disconnectWorksheets();}finally{unlink($path);}}
echo "PASS target-only headers, formulas, all months, history, XLSX/ODS roundtrip\n";
