<?php
require __DIR__.'/test-raw-native-period.php';
// Invented BOD layout: TARGET is a row, not a header for column B.
$rows=[['','BIAYA NON PRODUCT'],['','2026'],['','PARAMETER','','JAN','FEB'],['','TARGET','',100,200],['','AKTUAL','',10,20],['','RINGKASAN','S/D JANUARI'],['',30,'Jumlah aktual']];
$before=dummyOds(['BOD MNJ'=>$rows]);
$edit=$rows;$edit[4][4]=40;$edit[5][2]='S/D FEBRUARI';$edit[6][1]=50;
assertRawNativePeriod('2026-02',$before,dummyOds(['BOD MNJ'=>$edit]));
$edit[3][4]=999;
try{assertRawNativePeriod('2026-02',$before,dummyOds(['BOD MNJ'=>$edit]));throw new RuntimeException('Changed monthly target accepted');}catch(InvalidArgumentException $e){verifyNative(str_contains($e->getMessage(),'target'),'Wrong rejection');}
$sdm=[['KETERANGAN','REAL 2025','PLAN 2026','REAL S/D BULAN INI'],['Dummy',10,100,20]];
$before=dummyOds(['BOD JML SDM'=>$sdm]);$edit=$sdm;$edit[1][3]=30;
assertRawNativePeriod('2026-02',$before,dummyOds(['BOD JML SDM'=>$edit]));
$edit[1][2]=999;
try{assertRawNativePeriod('2026-02',$before,dummyOds(['BOD JML SDM'=>$edit]));throw new RuntimeException('Changed annual plan accepted');}catch(InvalidArgumentException $e){}
assertRawNativePeriod('2026-01',$before,dummyOds(['BOD JML SDM'=>$edit]));
echo "PASS synthetic target-row versus annual-column classification; monthly and annual target locks remain enforced.\n";
