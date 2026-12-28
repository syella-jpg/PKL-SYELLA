<?php
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/unit_revenue_template_history.php';
$records=[];foreach(['1','2','3','4','5','6','ET'] as $gb)foreach(['A','B','C','ABC','D','NP','E','NON TARGET'] as $i=>$category){if($category==='E'&&$gb!=='ET')continue;$records[]=['gb'=>$gb,'product_code'=>'SYN'.$i,'principal_product_code'=>'','product_name'=>'Synthetic '.$category,'kategori'=>$category,'qty'=>array_fill(0,12,null),'rev'=>array_fill(0,12,null),'target_qty'=>array_fill(0,12,($i+1)*10),'target_rev'=>array_fill(0,12,($i+1)*100),'target_only'=>true,'target_schema'=>'SELLING_OUT_V3'];}

$b=buildSellingOutMonthlyTemplate('2026-01',$records,null,2);$target=$b->getSheetByName('TARGET');$formulas=[];
foreach(locateSellingOutMonthlyTables($target,true) as $gb=>$layout)foreach($layout['summary'] as $kind=>$row)for($metric=0;$metric<24;$metric++){
 $address=sellingOutCellColumn($layout['start']+4+$metric).$row;$base=$kind==='existing'?($gb==='ET'?170:100):($kind==='new'?110:($gb==='ET'?280:210));
 $formulas[$address]=[$target->getCell($address)->getValue(),$base*($metric%2?10:1)];
}
$path=tempnam(sys_get_temp_dir(),'synthetic-target-cached-');
try{
 $writer=new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($b);$writer->setPreCalculateFormulas(false)->setForceFullCalc(true);$writer->save($path);
 $bytes=cacheSellingOutTargetXlsx(file_get_contents($path),$b);file_put_contents($path,$bytes);
 $zip=new ZipArchive();$zip->open($path);$dom=new DOMDocument();$dom->loadXML($zip->getFromName('xl/worksheets/sheet2.xml'));$zip->close();$x=new DOMXPath($dom);$x->registerNamespace('s','http://schemas.openxmlformats.org/spreadsheetml/2006/main');
 foreach($formulas as $address=>[$formula,$expected]){
  $cell=$x->query('//s:c[@r="'.$address.'"]')->item(0);
  if((float)$x->evaluate('string(s:v)',$cell)!==$expected*1.0)throw new RuntimeException('Wrong cache '.$address);
  if('='.$x->evaluate('string(s:f)',$cell)!==$formula)throw new RuntimeException('Formula changed '.$address);
 }
 if(count($formulas)!==504)throw new RuntimeException('All seven GBs, twelve months, two metrics and three subtotals required');
 $loaded=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);foreach($formulas as $address=>[$formula,$expected])if((float)$loaded->getSheetByName('TARGET')->getCell($address)->getOldCalculatedValue()!==$expected*1.0)throw new RuntimeException('Roundtrip '.$address);
 echo "PASS 504 TARGET cached subtotals: seven groups, all months, UNIT/REVENUE, Existing/New/Total, category aliases, NON TARGET exclusion, formulas retained and XLSX roundtrip. Synthetic only.\n";
}finally{@unlink($path);$b->disconnectWorksheets();}
