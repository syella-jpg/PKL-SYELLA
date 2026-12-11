<?php
// Synthetic records only; no database connection or credential files.
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/unit_revenue_template_history.php';
function verifyRaw($condition){if(!$condition)throw new RuntimeException('Raw export assertion failed');}
verifyRaw(selectUnitRevenueHistoryPeriod('2026-01',['2026-01'])===null);
verifyRaw(selectUnitRevenueHistoryPeriod('2026-01',['2026-01'],true)==='2026-01');
$records=[];foreach(range(1,6) as $gb)$records[]=['gb'=>(string)$gb,'product_code'=>'000'.$gb,'principal_product_code'=>'P'.$gb,'product_name'=>'DUMMY GB '.$gb,'kategori'=>'ABC','qty'=>array_fill(0,12,$gb),'rev'=>array_fill(0,12,$gb*100)];
$book=buildUnitRevenueTemplateWithHistory('2026-01',['source_period'=>'2026-01','records'=>$records],true);
$text=[];foreach($book->getSheetByName('JANUARI')->getRowIterator() as $row)foreach($row->getCellIterator() as $cell)if(is_string($cell->getValue()))$text[]=$cell->getValue();foreach(range(1,6) as $gb)verifyRaw(in_array('DUMMY GB '.$gb,$text,true));$book->disconnectWorksheets();
echo "PASS January raw export retains all six GBs; normal January template behavior preserved. Dummy data only.\n";
