<?php
// Synthetic workbooks and fake query results only; never opens a connection or calls an endpoint.
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../includes/unit_revenue_template_history.php';
require __DIR__.'/../includes/selling_out_combined_targets.php';
require __DIR__.'/../includes/raw_template_protection.php';
require __DIR__.'/../includes/raw_actual_period.php';
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
function soCheck($ok,$message){if(!$ok)throw new RuntimeException($message);}
function soReject(callable $fn,$message){try{$fn();}catch(InvalidArgumentException|RuntimeException $e){return;}throw new RuntimeException($message);}
function soClear($b){Calculation::getInstance($b)->clearCalculationCache();}
function soProducts($records){return array_values(array_filter($records,static fn($r)=>!isset($r['__kind'])));}
$records=[];
foreach(['1','2','3','4','5','6','ET'] as $gb)foreach(['A','D'] as $category){
 $records[]=['gb'=>$gb,'product_code'=>'00'.$gb.$category,'principal_product_code'=>'0001','product_name'=>'Dummy '.$gb.' '.$category,'kategori'=>$category,
 'qty'=>array_fill(0,12,$category==='A'?10.0:2.0),'rev'=>array_fill(0,12,$category==='A'?100.0:20.0),
 'target_qty'=>array_fill(0,12,$category==='A'?15.0:3.0),'target_rev'=>array_fill(0,12,$category==='A'?150.0:30.0),'target_schema'=>'SELLING_OUT_V3'];
}
$records[0]['qty'][1]=0.0;$records[0]['rev'][2]=null;
$b=buildSellingOutMonthlyTemplate('2026-01',$records,null,5);
soCheck(array_slice($b->getSheetNames(),0,14)===array_merge(['REKAP','TARGET'],sellingOutMonthlyNames()),'Sheet order REKAP/TARGET/months');
$j=$b->getSheetByName('JANUARI');$t=$b->getSheetByName('TARGET');$layouts=locateSellingOutMonthlyTables($j);$targets=locateSellingOutMonthlyTables($t,true);
foreach($layouts as $gb=>$layout){
 $start=$layout['start'];soCheck($j->getCell([$start+2,6])->getValue()==='PRODUCT NAME','Name column');
 foreach(['existing'=>[10,100],'new'=>[2,20],'total'=>[12,120]] as $kind=>$values)foreach($values as $i=>$v)soCheck($j->getCell([$start+4+$i,$layout['summary'][$kind]])->getCalculatedValue()==$v,'Monthly subtotal '.$gb.' '.$kind);
 foreach(['existing'=>[15,150],'new'=>[3,30],'total'=>[18,180]] as $kind=>$values)foreach($values as $i=>$v)soCheck($t->getCell([$targets[$gb]['start']+4+$i,$targets[$gb]['summary'][$kind]])->getCalculatedValue()==$v,'Target subtotal '.$gb.' '.$kind);
}
soCheck($b->getSheetByName('REKAP')->getCell('C7')->getCalculatedValue()===10.0,'Recap references monthly Existing');
$p=soProducts(parseUnitRevenueInputTemplate($b,'2026-01'));soCheck(count($p)===14,'No duplicate product across sheets');
$byKey=[];foreach($p as $r)$byKey[sellingOutRecordKey($r)]=$r;
foreach($records as $r){$restored=$byKey[sellingOutRecordKey($r)];foreach(['qty','rev','target_qty','target_rev'] as $field)soCheck($restored[$field]===$r[$field],'Roundtrip '.$field);}
// Inserting immediately above subtotal includes the added product in formulas and parser.
$insert=$layouts[1]['summary']['existing'];$j->insertNewRowBefore($insert);foreach(['ADD','0002','Added dummy','NP',3,30] as $c=>$v)$j->setCellValue([$c+1,$insert],$v);
$ti=$targets[1]['summary']['existing'];$t->insertNewRowBefore($ti);foreach(['ADD','0002','Added dummy','D',4,40] as $c=>$v)$t->setCellValue([$c+1,$ti],$v);soClear($b);
$l=locateSellingOutMonthlyTables($j)[1];$tl=locateSellingOutMonthlyTables($t,true)[1];
soCheck($j->getCell('E'.$l['summary']['new'])->getCalculatedValue()===5.0,'Inserted NP included');
soCheck($t->getCell('F'.$tl['summary']['new'])->getCalculatedValue()===70.0,'Inserted target included');
soCheck($b->getSheetByName('REKAP')->getCell('C8')->getCalculatedValue()===5.0,'Recap updates after insertion');
soCheck($j->getCell([count(sellingOutMonthlyGroups())*7+3,8])->getCalculatedValue()===5.0,'Monthly side NP recap updates after insertion');
soCheck(count(soProducts(parseUnitRevenueInputTemplate($b,'2026-01')))===15,'Inserted product merges across TARGET and actual');
$j->removeRow(7);$t->removeRow(8);soClear($b);$l=locateSellingOutMonthlyTables($j)[1];
soCheck($j->getCell('E'.$l['summary']['existing'])->getCalculatedValue()===0.0,'Deleted product excluded');
// Text product name equal to a group label must not be mistaken for another table.
$j->setCellValue('C7','GB 1');parseUnitRevenueInputTemplate($b,'2026-01');$j->setCellValue('C7','Dummy 1 D');
protectRawTemplate($b,'2026-01','UNIT & Revenue');addRawTemplateInstructions($b);
soCheck(array_slice($b->getSheetNames(),0,2)===['REKAP','TARGET'],'Instructions preserve front sheet order');
soCheck($t->getStyle('E8')->getProtection()->getLocked()==='unprotected','January target editable');
soCheck($j->getStyle('A5')->getProtection()->getLocked()==='protected','Headers locked');
soCheck($j->getProtection()->getInsertRows()===false,'Rows may be inserted');soCheck($b->getSheetByName('FEBRUARI')->getStyle('E7')->getProtection()->getLocked()==='protected','Other periods locked consistently with server guard');
$before=soProducts(parseUnitRevenueInputTemplate($b,'2026-01'));
foreach(['Xlsx','Ods'] as $format){$path=tempnam(sys_get_temp_dir(),'selling-out-test-');try{
 IOFactory::createWriter($b,$format)->save($path);$loaded=IOFactory::load($path);$after=soProducts(parseUnitRevenueInputTemplate($loaded,'2026-01'));
 soCheck($before===$after,$format.' download/upload roundtrip');soCheck($loaded->getSheet(0)->getTitle()==='REKAP',$format.' sheet order');$loaded->disconnectWorksheets();
}finally{unlink($path);}}
// Target-only rows must not create phantom actual products.
$only=$records[0];$only['product_code']='TARGET-ONLY';$only['qty']=$only['rev']=array_fill(0,12,null);$only['target_only']=true;
$c=buildSellingOutMonthlyTemplate('2026-02',[$records[0],$only]);$parsed=parseUnitRevenueInputTemplate($c,'2026-02');$prods=soProducts($parsed);
soCheck(count($prods)===2&&$prods[1]['target_only'],'Target-only kept separate');
$normalized=normalizeUnitRevenueInputTemplate($parsed)->getSheet(0)->toArray();soCheck(!str_contains(json_encode($normalized),'TARGET-ONLY'),'Target-only excluded from actual database rows');
$manual=array_values(array_filter($parsed,static fn($r)=>($r['__kind']??'')==='ethical_revenue'));soCheck($manual[0]['rev'][0]===null,'Empty Ethical month stays blank');
protectRawTemplate($c,'2026-02','UNIT & Revenue');soCheck($c->getSheetByName('TARGET')->getStyle('E8')->getProtection()->getLocked()==='protected','Target locked after January');
$old=sellingOutTargetPeriodValues($prods);assertRawTargetPeriod('2026-02',$old,$old);$changed=$prods;$changed[0]['target_qty'][0]++;
soReject(static fn()=>assertRawTargetPeriod('2026-02',$old,sellingOutTargetPeriodValues($changed)),'Target change blocked after January');assertRawTargetPeriod('2026-01',$old,sellingOutTargetPeriodValues($changed));
$c->getSheetByName('TARGET')->setCellValue('E8',-1);soReject(static fn()=>parseUnitRevenueInputTemplate($c,'2026-02'),'Negative targets rejected before saving');$c->disconnectWorksheets();
$totals=sellingOutCombinedTargetTotals($records);soCheck($totals[1]['qty']['total'][0]===18.0&&$totals['ET']['rev']['new'][0]===30.0,'Dashboard aggregate targets');
$units=overlaySellingOutUnitTargets([['product'=>'ib','units'=>99],['product'=>'gb1','units'=>999]],$records,2026);soCheck($units[0]['product']==='ib'&&count(array_filter($units,static fn($r)=>($r['units']??0)===999))===0,'IB kept and obsolete GB targets replaced');
$revenues=overlaySellingOutRevenueTargets([['code'=>'existing1','months'=>[999]],['code'=>'category2A','months'=>[999]]],[$records[0]]);soCheck($revenues[0]['code']==='category2A','Unaffected groups retained');
$ethical=overlaySellingOutEthicalTargets([['year'=>2026,'target'=>[999],'actual'=>[888]]],$records,2026);soCheck($ethical[0]['hnaExisting'][0]===150.0&&$ethical[0]['target']===[999]&&$ethical[0]['actual']===[888],'Ethical sell-out target overlay preserves sell-in');
$history=buildUnitRevenueTemplateWithHistory('2026-02',['source_period'=>'2026-01','records'=>$parsed]);soCheck(soProducts(parseUnitRevenueInputTemplate($history,'2026-02'))===$prods,'Monthly history retains both plans and actuals');$history->disconnectWorksheets();

$manualOnly=buildSellingOutMonthlyTemplate('2026-02',[['__kind'=>'ethical_revenue','section'=>'total','rev'=>array_replace(array_fill(0,12,null),[0=>99.0])]]);$manualParsed=parseUnitRevenueInputTemplate($manualOnly,'2026-02');$manualSummary=array_values(array_filter($manualParsed,static fn($r)=>($r['__kind']??'')==='ethical_revenue'&&$r['section']==='total'));soCheck($manualSummary[0]['rev'][0]===99.0,'Legacy manual-only Ethical history survives new layout');$manualOnly->disconnectWorksheets();
$septemberRecords=$records;foreach(['existing','new','total'] as $kind)$septemberRecords[]=['__kind'=>'ethical_revenue','section'=>$kind,'rev'=>array_replace(array_fill(0,12,null),[8=>999.0]),'formula_months'=>array_replace(array_fill(0,12,null),[8=>false])];
$september=buildSellingOutMonthlyTemplate('2026-09',$septemberRecords,null,5);$septemberSheet=$september->getSheetByName('SEPTEMBER');$ethicalLayout=locateSellingOutMonthlyTables($septemberSheet)['ET'];
foreach(['existing'=>100.0,'new'=>20.0,'total'=>120.0] as $kind=>$expected){$row=$ethicalLayout['summary'][$kind];$cell=$septemberSheet->getCell([48,$row]);soCheck($cell->isFormula(),'September Ethical REVENUE '.$kind.' remains formula-driven');soCheck((float)$cell->getCalculatedValue()===$expected,'September Ethical REVENUE '.$kind.' sums matching detail categories');}
$september->disconnectWorksheets();
// Legacy V2 uploads remain readable.
$legacy=buildUnitRevenueInputTemplate('2026-01',1);$u=$legacy->getSheetByName('UNIT');$layout=locateUnitRevenueGroupTables($u)[1];$row=$layout['first'];$u->setCellValue('B'.$row,'001');$u->setCellValue('D'.$row,'Legacy dummy');$u->setCellValue('E'.$row,'A');$u->setCellValue('F'.$row,1);soCheck(count(parseUnitRevenueInputTemplate($legacy,'2026-01'))>=1,'Legacy V2 supported');$legacy->disconnectWorksheets();
$b->disconnectWorksheets();
echo "PASS Selling Out monthly layout, annual TARGET, dynamic rows/subtotals, XLSX/ODS roundtrip, zero/blank, target locks, dashboard targets, Ethical and legacy compatibility\n";
