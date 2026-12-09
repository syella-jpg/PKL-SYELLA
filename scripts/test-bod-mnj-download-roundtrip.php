<?php
require __DIR__.'/test-raw-native-period.php';
require __DIR__.'/../includes/bod_mnj_input_template.php';
$rows=[['SALES MNJ TH 2026'],['PARAMETER','JAN','FEB'],['Dummy',10,20],['BIAYA NON PRODUCT'],['TARGET',100,200],['AKTUAL',10,20],['S/D JANUARI'],['SALES MNJ TH 2025'],['PARAMETER','JAN','FEB'],['TARGET',300,400],['AKTUAL',30,40]];
$stored=dummyOds(['Legacy MNJ'=>$rows]);
$download=protectRawNativePeriod(buildBodMnjInputTemplateOds('2026-02',$stored),'2026-02');
$rejected=false;try{assertRawNativePeriod('2026-02',$stored,$download);}catch(InvalidArgumentException $e){$rejected=true;}
verifyNative($rejected,'Fixture must reproduce rejection before canonical comparison');
assertBodMnjInputPeriod('2026-02',$stored,$download);
$again=protectRawNativePeriod(buildBodMnjInputTemplateOds('2026-02',$download),'2026-02');
assertBodMnjInputPeriod('2026-02',$download,$again);
$tables=upbBjTables(rawPeriodDocument($again));verifyNative(isset($tables['PETUNJUK'],$tables['BOD MNJ']),'Instructions and data remain separate');
verifyNative(str_contains($tables['BOD MNJ']->textContent,'SALES MNJ TH 2026'),'Data sheet was not replaced by instructions');
// A saved-again synthetic ODS must also work. No user workbook is opened.
$current=array_slice($rows,0,7);$current[6][0]='S/D FEBRUARI';$current[5][2]=99;
assertBodMnjInputPeriod('2026-02',$stored,dummyOds(['BOD MNJ'=>$current]));
$current[4][2]=999;
try{assertBodMnjInputPeriod('2026-02',$stored,dummyOds(['BOD MNJ'=>$current]));throw new RuntimeException('Changed target accepted');}catch(InvalidArgumentException $e){verifyNative(str_contains($e->getMessage(),'target'),'Wrong rejection');}
$current[4][1]=100;$current[4][2]=200;$current[2][1]=999;
try{assertBodMnjInputPeriod('2026-02',$stored,dummyOds(['BOD MNJ'=>$current]));throw new RuntimeException('Changed history accepted');}catch(InvalidArgumentException $e){}
echo "PASS BOD MNJ two-year legacy -> single-year download -> unchanged/current actual upload; target and past actual tampering blocked. Synthetic files only.\n";
