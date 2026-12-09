<?php
require __DIR__.'/test-raw-native-period.php';require __DIR__.'/../includes/bod_mnj_input_template.php';
$months=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
$rows=[array_merge(['','PARAMETER','S/D NOVEMBER'],$months),array_merge(['','TARGET',0],array_map(static fn($m)=>$m*100,range(1,12))),array_merge(['','AKTUAL',0],array_map(static fn($m)=>$m*80,range(1,12)))];
$input=buildBodMnjInputTemplateOds('2026-11',dummyOds(['BOD MNJ'=>$rows]));$out=buildBodMnjRawDataOds('2026-11',$input);
$source=bodMnjInputCells(upbBjTables(rawPeriodDocument($input))['BOD MNJ']);$cells=bodMnjInputCells(upbBjTables(rawPeriodDocument($out))['BOD MNJ']);
verifyNative((float)$source[3][13]->getAttributeNS(UPB_O,'value')===800.0&&(float)$source[3][14]->getAttributeNS(UPB_O,'value')===880.0,'Input October-November remains cumulative');
foreach(range(4,15) as $c)verifyNative((float)$cells[3][$c]->getAttributeNS(UPB_O,'value')===80.0,'Raw review download monthly actual at column '.$c);
verifyNative((float)$cells[3][3]->getAttributeNS(UPB_O,'value')===880.0,'YTD November remains cumulative');
verifyNative(!$cells[3][3]->hasAttributeNS(UPB_T,'formula'),'Review YTD is a value, not a formula');
$route=file_get_contents(__DIR__.'/../dashboard/report_input_template.php');verifyNative(str_contains($route,'$bodMonthly?loadBodMnjMonthlyDownloadOds($conn,$period):loadBodMnjInputTemplateOds($conn,$period)'),'Only raw-data download uses monthly conversion');
echo "PASS synthetic raw-data review Jan-Dec monthly, October-November differences, YTD correct; editing template stays cumulative. No DB/API.\n";
$doc=rawPeriodDocument($out);$tables=upbBjTables($doc);
verifyNative(!isset($tables['INPUT KUMULATIF']),'No hidden cumulative source sheet');
$xp=new DOMXPath($doc);$xp->registerNamespace('t',UPB_T);verifyNative($xp->query('//*[@t:formula]')->length===0,'Download contains no formulas');
$path=tempnam('/tmp','dummy-bod-values-');
try{
 file_put_contents($path,protectRawNativePeriod($out,'2026-11'));$b=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);$s=$b->getSheetByName('BOD MNJ');
 foreach(['D3','E3','F3','M3','N3'] as $a)verifyNative(!$s->getCell($a)->isFormula()&&(float)$s->getCell($a)->getValue()===80.0,'Reopened monthly cell is a plain number at '.$a);
 $b->disconnectWorksheets();
}finally{unlink($path);}
// Exact example requested by the user: 50m, 100m, 150m cumulative -> 50m each month.
$example=[array_merge(['','PARAMETER','S/D MARET'],$months),array_merge(['','AKTUAL',0],[50000000,100000000,150000000])];
$bytes=buildBodMnjRawDataOds('2026-03',buildBodMnjInputTemplateOds('2026-03',dummyOds(['BOD MNJ'=>$example])));
$c=bodMnjInputCells(upbBjTables(rawPeriodDocument($bytes))['BOD MNJ']);
foreach([4,5,6] as $column)verifyNative((float)$c[2][$column]->getAttributeNS(UPB_O,'value')===50000000.0&&!$c[2][$column]->hasAttributeNS(UPB_T,'formula'),'User example monthly value');
verifyNative((float)$c[2][3]->getAttributeNS(UPB_O,'value')===150000000.0,'User example cumulative YTD retained');
echo "PASS value-only download and user example 50m/100m/150m -> 50m/50m/50m, YTD150m; no formulas or hidden source.\n";
// Non-uniform months, including zero and a negative correction, prove reconstruction.
$expected=[50,50,50,25,0,75,-10,60,30,40,20,10];$running=0;$cumulative=[];
foreach($expected as $v){$running+=$v;$cumulative[]=$running;}
$rows=[array_merge(['','PARAMETER','S/D DESEMBER'],$months),array_merge(['','AKTUAL',0],$cumulative)];
$out=buildBodMnjRawDataOds('2026-12',buildBodMnjInputTemplateOds('2026-12',dummyOds(['BOD MNJ'=>$rows])));
$doc=rawPeriodDocument($out);$cells=bodMnjInputCells(upbBjTables($doc)['BOD MNJ']);$sum=0;
foreach($expected as $m=>$value){$actual=(float)$cells[2][$m+4]->getAttributeNS(UPB_O,'value');verifyNative(abs($actual-$value)<.000001,'Correct monthly value for month '.($m+1));$sum+=$actual;verifyNative(abs($sum-$cumulative[$m])<.000001,'Monthly results reconstruct cumulative input through month '.($m+1));}
$xp=new DOMXPath($doc);$xp->registerNamespace('t',UPB_T);verifyNative($xp->query('//*[@t:formula]')->length===0,'All twelve months and summaries export without formulas');
echo "PASS 12 irregular months: current cumulative minus previous monthly total; zero/negative corrections retained, no formulas exported.\n";
