<?php
require __DIR__.'/test-raw-native-period.php';require __DIR__.'/../includes/bod_mnj_input_template.php';
$months=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
$rows=[['','SALES MNJ TH 2026'],['','PARAMETER','TOTAL REALISASI','TARGET'],['','','2026',2026],['','Dummy annual','=C7',1200],[],array_merge(['','PARAMETER','S/D JANUARI'],$months),array_merge(['','TARGET',0],array_map(static fn($m)=>$m*100,range(1,12))),array_merge(['','AKTUAL',0],array_map(static fn($m)=>$m*80,range(1,12))),array_merge(['','%',0],array_fill(0,12,.8))];
$saved=dummyOds(['BOD MNJ'=>$rows]);
for($m=1;$m<=12;$m++){
 $period=sprintf('2026-%02d',$m);$download=protectRawNativePeriod(buildBodMnjInputTemplateOds($period,$saved),$period);
 assertBodMnjInputPeriod($period,$saved,$download);
 assertBodMnjInputPeriod($period,$download,protectRawNativePeriod(buildBodMnjInputTemplateOds($period,$download),$period));
 $saved=$download;
}
// A target of zero replaced with a formula must not bypass validation.
$before=dummyOds(['BOD MNJ'=>[['PARAMETER','TARGET'],['','2026'],['Dummy target',0]]]);
$after=dummyOds(['BOD MNJ'=>[['PARAMETER','TARGET'],['','2026'],['Dummy target','=1+1']]]);
try{assertBodMnjInputPeriod('2026-04',$before,$after);throw new RuntimeException('Formula replacement bypassed target protection');}
catch(InvalidArgumentException $e){verifyNative(str_contains($e->getMessage(),'B3')&&str_contains($e->getMessage(),'BOD-MNJ-SEL-20261209'),'Rejection identifies cell and validator without values');}
echo "PASS synthetic Jan-Dec transitions and repeat downloads; annual target formula tampering rejected with cell-only diagnostic.\n";
