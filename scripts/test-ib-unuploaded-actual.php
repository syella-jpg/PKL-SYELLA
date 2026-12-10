<?php
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/ib_template_history.php';require __DIR__.'/../includes/report_input_templates.php';
function absentIbCheck($ok,$why){if(!$ok)throw new RuntimeException($why);}
$fields=['actual_ib_fm','actual_ib_fd','actual_new_ib_fm','actual_new_ib_fd','actual_mcm'];$primary=[];$history=[];$raw=[];
foreach(range(1,12) as $m){$row=['report_period'=>'2026-10','month_number'=>$m,'target_ib_fm'=>25];foreach($fields as $field)$row[$field]=$m<=10?10:-100;$primary[]=$row;}
foreach(['revenue_exist_cum'=>'IB_FM','revenue_new_cum'=>'IB_FM','mcm_cum'=>'GROUP'] as $metric=>$unit)foreach([10=>100,11=>0,12=>0] as $m=>$amount)$raw[]=['report_period'=>'2026-10','month_number'=>$m,'metric_code'=>$metric,'business_unit'=>$unit,'value_type'=>'ACTUAL','amount'=>$amount];
$history=$primary;
$records=repairIbMonthlyFromCumulative(mergeIbMonthlyHistory($primary,$history,'2026-11'),$raw,'2026-11');
foreach($records as $r){foreach($fields as $field)absentIbCheck($r[$field]===((int)$r['month_number']<=10?10:null),'No November/December actual from October upload: '.$field);absentIbCheck($r['target_ib_fm']===25,'Future annual target preserved');}
// A primary blank cannot be repaired from the future columns of an older source either.
$empty=$primary;foreach($fields as $field)$empty[10][$field]=null;
$repaired=repairIbMonthlyFromCumulative(mergeIbMonthlyHistory($empty,$history,'2026-11'),$raw,'2026-11');absentIbCheck($repaired[10]['actual_ib_fm']===null,'No fabricated difference from future cumulative zero');
$book=buildReportInputTemplate('IB','2026-11');fillIbTemplateHistory($book,'2026-11',$records,$raw);
foreach(['YFR - IBFM','IAP','HRU'] as $name){$sheet=getIbInputSheet($book,$name);absentIbCheck($sheet->getCell('O7')->getValue()===null,'Raw November actual blank '.$name);}
$sheet=getIbInputSheet($book,'HRU');$r=ibUnitTemplateRows(true);
foreach(['actual_A'=>90,'actual_B'=>10] as $key=>$amount)$sheet->setCellValue('O'.$r[$key],$amount);
absentIbCheck($sheet->getCell('P'.($r['monthly']+1))->getCalculatedValue()==='','Missing November UNIT cannot subtract October');
$sheet->setCellValue('P'.$r['actual_A'],180);$sheet->setCellValue('P'.$r['actual_B'],20);
\PhpOffice\PhpSpreadsheet\Calculation\Calculation::getInstance($book)->clearCalculationCache();
absentIbCheck((float)$sheet->getCell('P'.($r['monthly']+1))->getCalculatedValue()===100.0,'Real November input calculates normally');
$sheet->setCellValue('P'.$r['actual_A'],null);$sheet->setCellValue('P'.$r['actual_B'],null);
$path=tempnam('/tmp','synthetic-ib-empty-month-');
try{
 $writer=new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book);$writer->setPreCalculateFormulas(false);$writer->save($path);
 $loaded=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);$loadedSheet=getIbInputSheet($loaded,'HRU');
 absentIbCheck($loadedSheet->getCell('O7')->getValue()===null,'Exported raw USD November remains empty');
 absentIbCheck($loadedSheet->getCell('P'.($r['monthly']+1))->getCalculatedValue()==='','Exported raw UNIT November remains empty');
 $loaded->disconnectWorksheets();
}finally{unlink($path);}
$book->disconnectWorksheets();
// Valid historical numbers in a later snapshot remain usable for an earlier view.
$valid=$primary;foreach($valid as &$row)$row['report_period']='2026-11';unset($row);$valid[10]['actual_ib_fm']=0;
$visible=maskIbSnapshotActuals($valid,'2026-11');absentIbCheck($visible[10]['actual_ib_fm']===0,'Explicit November zero preserved');
$earlier=maskIbSnapshotActuals($valid,'2026-09');absentIbCheck($earlier[8]['actual_ib_fm']===10&&$earlier[9]['actual_ib_fm']===null,'Earlier months remain usable; selected period respected');
echo "PASS synthetic IB: October snapshots cannot invent November/December actuals, cumulative repair cannot resurrect them, annual targets retained, raw USD/UNIT blanks and explicit zero correct. No DB/API.\n";
