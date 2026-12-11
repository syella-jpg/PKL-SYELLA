<?php
// Generated dummy cells only: no DB/API or private workbook reads.
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../includes/unit_revenue_template_history.php';
require __DIR__.'/../includes/raw_template_protection.php';
function wideCheck($ok,$message){if(!$ok)throw new RuntimeException($message);}
$b=buildSellingOutMonthlyTemplate('2026-01');$target=$b->getSheetByName('TARGET');$layouts=locateSellingOutMonthlyTables($target,true);$index=0;
foreach($layouts as $gb=>$layout){wideCheck($layout['start']===$index*29+1&&$layout['first']===8,'TARGET groups side by side');wideCheck($layout['last']-$layout['first']+1===500,'500 spare target rows');$index++;}
foreach(sellingOutMonthlyNames() as $name)foreach(locateSellingOutMonthlyTables($b->getSheetByName($name)) as $layout)wideCheck($layout['last']-$layout['first']+1===500,'Empty monthly GB has 500 input rows');
$jan=$b->getSheetByName('JANUARI');$actual=locateSellingOutMonthlyTables($jan)[1];$last=$actual['last'];
foreach(['0001','00001','Dummy bottom product','A',10,100] as $c=>$v)$jan->setCellValue([$c+1,$last],$v);
$lastTarget=$layouts[1]['last'];foreach(['0001','00001','Dummy bottom product','A',15,150] as $c=>$v)$target->setCellValue([$c+1,$lastTarget],$v);
// Last group must accept values too, without corrupting the preceding GB's months.
$et=$layouts['ET'];foreach(['0002','00002','Dummy Ethical plan','NP',2,20] as $c=>$v)$target->setCellValue([$et['start']+$c,$et['last']],$v);
$records=parseUnitRevenueInputTemplate($b,'2026-01');$products=array_values(array_filter($records,static fn($r)=>!isset($r['__kind'])));
wideCheck(count($products)===2,'Thousands of unused rows excluded on upload');
wideCheck($products[0]['product_code']==='0001'&&$products[0]['qty'][0]===10.0&&$products[0]['target_rev'][0]===150.0,'Bottom inputs survive parsing');
wideCheck($products[1]['gb']==='ET'&&$products[1]['target_qty'][0]===2.0,'Far-right Ethical target preserved');
$start=count(sellingOutMonthlyGroups())*7+1;
foreach(['existing'=>0,'new'=>1,'total'=>2] as $kind=>$offset){$cell=$jan->getCell([$start+2,7+$offset]);wideCheck($cell->getCalculatedValue()===($kind==='new'?0.0:10.0),'Side recap UNIT '.$kind);}
wideCheck($jan->getCell([$start+3,7])->getCalculatedValue()===100.0,'Side recap REVENUE Existing');
protectRawTemplate($b,'2026-01','UNIT & Revenue');
wideCheck($target->getStyle(sellingOutCellColumn($et['start']+4).$et['last'])->getProtection()->getLocked()==='unprotected','Far-right target input editable');
wideCheck($jan->getStyle(sellingOutCellColumn($start+2).'7')->getProtection()->getLocked()==='protected','Monthly side recap protected');
$b->disconnectWorksheets();
$next=buildUnitRevenueTemplateWithHistory('2026-02',['source_period'=>'2026-01','records'=>$records]);
wideCheck(locateSellingOutMonthlyTables($next->getSheetByName('JANUARI'))[1]['last']===8,'Uploaded filled monthly GB compacted to product plus one spare');
wideCheck(locateSellingOutMonthlyTables($next->getSheetByName('FEBRUARI'))[1]['last']===506,'Unfilled following month retains 500 rows');
wideCheck(locateSellingOutMonthlyTables($next->getSheetByName('TARGET'),true)[1]['last']===9,'Filled target GB compacted after upload');
$next->disconnectWorksheets();
echo "PASS 500 blank rows per GB/month, wide annual TARGET through Ethical, bottom inputs, blank-row cleanup, monthly side Existing/NP/Total recap, protection and compact history. Dummy data only.\n";
