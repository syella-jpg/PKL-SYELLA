<?php
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/unit_revenue_template_history.php';
function subtotalCheck($ok,$why){if(!$ok)throw new RuntimeException($why);}
$b=buildUnitRevenueInputTemplate('2026-11',14);
foreach(['UNIT','REVENUE'] as $name){
 $s=$b->getSheetByName($name);$layout=locateUnitRevenueGroupTables($s)[1];
 $s->setCellValue('E'.$layout['first'],'A');$s->setCellValue('F'.$layout['first'],10);
 $boundary=$layout['existing'];$s->insertNewRowBefore($boundary,2);
 foreach([['ABC',7],['NP',4]] as $i=>[$category,$value]){$r=$boundary+$i;$s->setCellValue('E'.$r,$category);$s->setCellValue('F'.$r,$value);}
 $layout=locateUnitRevenueGroupTables($s)[1];
 \PhpOffice\PhpSpreadsheet\Calculation\Calculation::getInstance($b)->clearCalculationCache();
 foreach(['existing'=>17,'new'=>4,'total'=>21] as $kind=>$expected)subtotalCheck((float)$s->getCell('F'.$layout[$kind])->getCalculatedValue()===(float)$expected,$name.' inserted boundary '.$kind);
}
foreach(['Xlsx','Ods'] as $format){
 $path=tempnam('/tmp','synthetic-dynamic-subtotals-');
 try{
  $writer=\PhpOffice\PhpSpreadsheet\IOFactory::createWriter($b,$format);$writer->setPreCalculateFormulas(false);$writer->save($path);
  $loaded=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);
  foreach(['UNIT','REVENUE'] as $name){$sheet=$loaded->getSheetByName($name);$layout=locateUnitRevenueGroupTables($sheet)[1];foreach(['existing'=>17,'new'=>4,'total'=>21] as $kind=>$expected)subtotalCheck((float)$sheet->getCell('F'.$layout[$kind])->getCalculatedValue()===(float)$expected,$format.' reopens dynamic '.$name.' '.$kind);}
  $loaded->disconnectWorksheets();
 }finally{@unlink($path);}
}
$b->disconnectWorksheets();echo "PASS synthetic UNIT and REVENUE subtotals include products inserted immediately before Existing subtotal, without rebuilding formulas.\n";
