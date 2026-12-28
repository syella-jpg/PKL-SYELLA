<?php
// Synthetic saved plan only; no database/API/private workbook access.
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/unit_revenue_template_history.php';require __DIR__.'/../includes/raw_template_protection.php';
function capacityCheck($ok,$message){if(!$ok)throw new RuntimeException($message);}
$record=['gb'=>'1','product_code'=>'SYN-001','principal_product_code'=>'','product_name'=>'Synthetic saved plan','kategori'=>'A','qty'=>array_fill(0,12,null),'rev'=>array_fill(0,12,null),'target_qty'=>array_fill(0,12,10.0),'target_rev'=>array_fill(0,12,100.0),'target_only'=>true,'target_schema'=>'SELLING_OUT_V3'];
foreach(['2026-01','2026-02'] as $period){
 $b=buildSellingOutMonthlyTemplate($period,[$record],'2026-01',8);protectRawTemplate($b,$period,'UNIT & Revenue');$t=$b->getSheetByName('TARGET');$layout=locateSellingOutMonthlyTables($t,true)[1];
 $january=$period==='2026-01';capacityCheck($layout['last']-$layout['first']+1===($january?8:2),'January keeps configured spare capacity; February stays compact');
 capacityCheck($t->getCell('E8')->getValue()===10.0,'Saved target retained');capacityCheck($t->getProtection()->getInsertRows()===!$january,'January insertion permitted, February prohibited');
 $input='E'.$layout['last'];$subtotal='E'.$layout['summary']['existing'];capacityCheck($t->getStyle($input)->getProtection()->getLocked()===($january?'unprotected':'protected'),'Last input row follows period');capacityCheck($t->getStyle($subtotal)->getProtection()->getLocked()==='protected','Subtotal remains protected');
 if($january){
  $r=$layout['last'];$t->setCellValue('C'.$r,'Synthetic extra product');$t->setCellValue('D'.$r,'D');$t->setCellValue('E'.$r,7);
  \PhpOffice\PhpSpreadsheet\Calculation\Calculation::getInstance($b)->clearCalculationCache();capacityCheck((float)$t->getCell('E'.$layout['summary']['new'])->getCalculatedValue()===7.0,'Last spare row included in new product subtotal');
 }
 $b->disconnectWorksheets();
}
echo "PASS January saved TARGET keeps spare input rows, last-row subtotal, insert permission, protected formulas; February remains compact/locked. Synthetic only.\n";
