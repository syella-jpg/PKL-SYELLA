<?php
// Synthetic workbooks only; no API or database.
require __DIR__.'/test-raw-native-period.php';
require __DIR__.'/../includes/bod_mnj_input_template.php';
$months=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
$rows=[['','BIAYA NON PRODUCT (000.000)'],array_merge(['','2025','S/D FEBRUARI'],$months),['','Target',0,100,100],['','Aktual',0,50,120],['','%',0,0.5,0.7]];
$before=dummyOds(['BOD MNJ'=>$rows]);$changed=$rows;$changed[4][3]=0.499999;
assertBodMnjInputPeriod('2025-02',$before,dummyOds(['BOD MNJ'=>$changed]));
foreach([2,3] as $index){
 $changed=$rows;$changed[$index][3]=999;
 try{assertBodMnjInputPeriod('2025-02',$before,dummyOds(['BOD MNJ'=>$changed]));throw new RuntimeException('Changed historical input was accepted');}
 catch(InvalidArgumentException $e){verifyNative(strpos($e->getMessage(),'D'.($index+1))!==false,'History rejection still identifies edited source cell');}
}
$changed=$rows;$changed[3][4]=130;
assertBodMnjInputPeriod('2025-02',$before,dummyOds(['BOD MNJ'=>$changed]));
echo "PASS derived percentages ignored; historical target/actual edits rejected; current-month actual accepted.\n";
