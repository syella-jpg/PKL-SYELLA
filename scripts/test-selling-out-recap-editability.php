<?php
// Generated workbook only. No database or API access.
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../includes/unit_revenue_template_history.php';
require __DIR__.'/../includes/raw_template_protection.php';
function recapCheck($ok,$why){if(!$ok)throw new RuntimeException($why);}
$empty=array_fill(0,12,null);
$row=['gb'=>'1','product_code'=>'001','principal_product_code'=>'01','product_name'=>'Dummy February','kategori'=>'A','qty'=>array_replace($empty,[1=>10.0]),'rev'=>array_replace($empty,[1=>100.0]),'target_qty'=>array_fill(0,12,20.0),'target_rev'=>array_fill(0,12,200.0),'target_schema'=>'SELLING_OUT_V3'];
$b=buildSellingOutMonthlyTemplate('2026-02',[$row],'2026-01',3);$feb=$b->getSheetByName('FEBRUARI');$recap=$b->getSheetByName('REKAP');
$sideColumn=sellingOutCellColumn(count(sellingOutMonthlyGroups())*7+3);
recapCheck($recap->getCell('E7')->getValue()==="='FEBRUARI'!".$sideColumn.'7','Main recap directly references monthly recap cell');
$working=locateSellingOutMonthlyTables($feb)[1];recapCheck($working['last']-$working['first']+1>=3,'Not-yet-uploaded month retains spare input rows');
$existing=locateSellingOutMonthlyTables($feb)[1]['summary']['existing'];
$feb->insertNewRowBefore($existing);foreach(['002','02','Dummy inserted NP','NP',3,30] as $c=>$value)$feb->setCellValue([$c+1,$existing],$value);
\PhpOffice\PhpSpreadsheet\Calculation\Calculation::getInstance($b)->clearCalculationCache();
recapCheck($recap->getCell('E7')->getCalculatedValue()===10.0&&$recap->getCell('E8')->getCalculatedValue()===3.0,'Simple recap follows insertion and category subtotals');
recapCheck($feb->getCell([count(sellingOutMonthlyGroups())*7+3,8])->getCalculatedValue()===3.0,'Side recap follows inserted subtotal row');
$feb->removeRow($existing);\PhpOffice\PhpSpreadsheet\Calculation\Calculation::getInstance($b)->clearCalculationCache();
recapCheck($recap->getCell('E7')->getCalculatedValue()===10.0&&$recap->getCell('E8')->getCalculatedValue()===0.0,'Simple recap follows deletion of inserted product row');
protectRawTemplate($b,'2026-02','UNIT & Revenue');addRawTemplateInstructions($b);
foreach(locateSellingOutMonthlyTables($feb) as $layout){
 foreach([$layout['first'],$layout['last']] as $r)foreach([4,5] as $offset)recapCheck($feb->getStyle([$layout['start']+$offset,$r])->getProtection()->getLocked()==='unprotected','February UNIT/REVENUE editable through last input row');
 recapCheck($feb->getStyle([$layout['start']+4,$layout['summary']['existing']])->getProtection()->getLocked()==='protected','Subtotal formula protected');
}
$p=tempnam(sys_get_temp_dir(),'recap-editable-');
try{
 $w=\PhpOffice\PhpSpreadsheet\IOFactory::createWriter($b,'Xlsx');$w->setPreCalculateFormulas(false)->save($p);
 $saved=\PhpOffice\PhpSpreadsheet\IOFactory::load($p);
 recapCheck($saved->getSheetByName('FEBRUARI')->getStyle('E7')->getProtection()->getLocked()==='unprotected','Exported XLSX February input editable');
 recapCheck($saved->getSheetByName('JANUARI')->getStyle('E7')->getProtection()->getLocked()==='protected','January remains protected');
 recapCheck($saved->getSheetByName('TARGET')->getStyle('E8')->getProtection()->getLocked()==='protected','Annual target protected after January');
 $saved->disconnectWorksheets();
}finally{unlink($p);$b->disconnectWorksheets();}
$working=buildSellingOutMonthlyTemplate('2026-02',[$row],'2026-01');
protectRawTemplate($working,'2026-02','UNIT & Revenue');
$input=locateSellingOutMonthlyTables($working->getSheetByName('FEBRUARI'))[1];
recapCheck($input['last']-$input['first']+1>=500,'Working month keeps at least 500 input rows even with copied data');
foreach(['E40','F40','E506','F506'] as $cell)recapCheck($working->getSheetByName('FEBRUARI')->getStyle($cell)->getProtection()->getLocked()==='unprotected','Working input remains editable: '.$cell);
$working->disconnectWorksheets();
echo "PASS simplified main/side recap formulas, row insertion/deletion and exported XLSX February editable inputs with protected subtotals/January/target. Synthetic only.\n";
