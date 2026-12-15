<?php
require __DIR__.'/test-raw-native-period.php';
require __DIR__.'/../includes/bod_mnj_input_template.php';
$months=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
$targets=[100,80,120,90,110,70,130,100,60,140,50,150];
$actual=[];$sum=0;foreach(range(1,12) as $m){$sum+=40;$actual[]=$sum;}
$rows=[['','BIAYA NON PRODUCT (000.000)'],array_merge(['','PARAMETER','S/D NOVEMBER'],$months),array_merge(['','TARGET',0],$targets),array_merge(['','AKTUAL',0],$actual),array_merge(['','%',0],array_fill(0,12,0))];
$input=buildBodMnjInputTemplateOds('2026-11',dummyOds(['BOD MNJ'=>$rows]));
$read=static fn($bytes)=>bodMnjInputCells(upbBjTables(rawPeriodDocument($bytes))['BOD MNJ']);
$in=$read($input);verifyNative((float)$in[3][3]->getAttributeNS(UPB_O,'value')===1050.0,'Input target YTD sums monthly targets');
$out=buildBodMnjRawDataOds('2026-11',$input);$cells=$read($out);
foreach([3,4] as $r){
 verifyNative($cells[$r][16]->getAttributeNS(UPB_T,'formula')==='of:=SUM([.D'.$r.':.O'.$r.'])','Non-product annual total uses Jan-Dec SUM');
}
verifyNative($cells[5][16]->getAttributeNS(UPB_T,'formula')==='of:=IFERROR([.P4]/[.P3];"")','Annual achievement uses annual actual/target');
verifyNative((float)$cells[3][16]->getAttributeNS(UPB_O,'value')===1200.0,'Annual target cache matches all twelve months');
foreach($targets as $m=>$value){
 verifyNative((float)$cells[3][$m+4]->getAttributeNS(UPB_O,'value')===(float)$value,'Monthly target unchanged month '.($m+1));
 verifyNative((float)$cells[4][$m+4]->getAttributeNS(UPB_O,'value')===40.0,'Actual remains cumulative input to monthly output');
 verifyNative(abs((float)$cells[5][$m+4]->getAttributeNS(UPB_O,'value')-40/$value)<1e-8,'Monthly achievement uses monthly target');
}
verifyNative((float)$cells[3][3]->getAttributeNS(UPB_O,'value')===1050.0,'Raw target YTD correct');
verifyNative((float)$cells[4][3]->getAttributeNS(UPB_O,'value')===440.0,'Raw actual YTD correct');
// Rebuild later downloads using an earlier snapshot; targets still come from monthly source.
$later=$read(buildBodMnjRawDataOds('2026-12',buildBodMnjInputTemplateOds('2026-12',dummyOds(['BOD MNJ'=>$rows])),$out,11));
foreach($targets as $m=>$value)verifyNative((float)$later[3][$m+4]->getAttributeNS(UPB_O,'value')===(float)$value,'History never differences monthly target');
verifyNative((float)$later[3][3]->getAttributeNS(UPB_O,'value')===1200.0,'December target YTD');
echo "PASS non-product monthly targets Jan-Dec, decreasing targets preserved, target/actual YTD, achievement and historical download. Synthetic data only.\n";
// A later selected period may have no input yet: existing monthly history must still total.
$missing=$rows;$missing[3]=array_merge(['','AKTUAL',0],array_slice($actual,0,10));
$history=buildBodMnjRawDataOds('2026-10',buildBodMnjInputTemplateOds('2026-10',dummyOds(['BOD MNJ'=>$missing])));
$result=$read(buildBodMnjRawDataOds('2026-11',buildBodMnjInputTemplateOds('2026-11',dummyOds(['BOD MNJ'=>$missing])),$history,10));
verifyNative((float)$result[4][3]->getAttributeNS(UPB_O,'value')===400.0,'Actual S/D retains January-October total when November empty');
verifyNative(abs((float)$result[5][3]->getAttributeNS(UPB_O,'value')-400/1050)<1e-8,'Achievement S/D uses summed actual and target');
echo "PASS Actual S/D sums existing monthly history even when selected month is empty; percentage stays consistent.\n";
