<?php
// Generated identities and numbers only; never connects to the database/API.
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../includes/unit_revenue_template_history.php';
require __DIR__.'/../includes/raw_actual_period.php';
function isolatedCheck($ok,$why){if(!$ok)throw new RuntimeException($why);}
$blank=array_fill(0,12,null);$records=[];
foreach(['A','D'] as $i=>$category){
 $records[]=['gb'=>'1','product_code'=>'','principal_product_code'=>'','product_name'=>'Dummy plan '.($i+1),'kategori'=>$category,'qty'=>$blank,'rev'=>$blank,'target_qty'=>array_replace($blank,[0=>10.0+$i]),'target_rev'=>array_replace($blank,[0=>100.0+$i]),'target_only'=>true,'target_schema'=>'SELLING_OUT_V3'];
 // Different spelling/code/category from the target must not append another blank target row.
 $records[]=['gb'=>'1','product_code'=>'CODE'.($i+1),'principal_product_code'=>'PR'.($i+1),'product_name'=>'Dummy actual product '.($i+1),'kategori'=>$category,'qty'=>array_replace($blank,[0=>2.0+$i]),'rev'=>array_replace($blank,[0=>20.0+$i]),'target_qty'=>$blank,'target_rev'=>$blank,'target_schema'=>'SELLING_OUT_V3'];
}
$records[]=['gb'=>'1','product_code'=>'','principal_product_code'=>'','product_name'=>'Dummy explicit blank plan','kategori'=>'A','qty'=>$blank,'rev'=>$blank,'target_qty'=>$blank,'target_rev'=>$blank,'target_only'=>true,'target_schema'=>'SELLING_OUT_V3'];
$book=buildSellingOutMonthlyTemplate('2026-02',$records,'2026-01',2);
$t=$book->getSheetByName('TARGET');$layout=locateSellingOutMonthlyTables($t,true)[1];$names=[];
for($r=$layout['first'];$r<=$layout['last'];$r++){if($name=$t->getCell([3,$r])->getValue())$names[]=$name;}
isolatedCheck($names===['Dummy plan 1','Dummy plan 2','Dummy explicit blank plan'],'Only saved target rows displayed, including intentionally blank plan');
isolatedCheck($layout['last']-$layout['first']+1===4,'Three plans plus one spare, without appended actual rows');
$j=$book->getSheetByName('JANUARI');isolatedCheck($j->getCell('A7')->getValue()==='CODE1'&&$j->getCell('A8')->getValue()==='CODE2','Actual identities preserved in monthly sheet');
isolatedCheck($j->getCell('E7')->getValue()===2.0&&$j->getCell('F8')->getValue()===21.0,'Actual values preserved');
$parsed=parseUnitRevenueInputTemplate($book,'2026-02');
assertRawTargetPeriod('2026-02',sellingOutTargetPeriodValues($records),sellingOutTargetPeriodValues($parsed));
assertRawActualPeriod('2026-02',unitRevenueActualPeriodValues($records),unitRevenueActualPeriodValues($parsed));
$book->disconnectWorksheets();
$again=buildSellingOutMonthlyTemplate('2026-03',$parsed,'2026-02',2);$againLayout=locateSellingOutMonthlyTables($again->getSheetByName('TARGET'),true)[1];
isolatedCheck($againLayout['last']-$againLayout['first']+1===4,'Repeated upload/download does not grow target table');$again->disconnectWorksheets();
echo "PASS TARGET keeps only planned rows, actual-only rows stay monthly, explicit blank plans retained, period checks and repeated downloads stable. Dummy only.\n";
