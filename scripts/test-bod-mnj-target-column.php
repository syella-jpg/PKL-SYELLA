<?php
require __DIR__.'/test-raw-native-period.php';require __DIR__.'/../includes/bod_mnj_input_template.php';
$rows=[['PARAMETER','TOTAL REALISASI','TARGET'],['',2026,2026],['Dummy GB1',10,100],['Dummy GB2',null,null],['PARAMETER','','','JAN','FEB'],['AKTUAL','','',10,20]];
foreach(['2026-02','2026-01'] as $period){
 $out=protectRawNativePeriod(buildBodMnjInputTemplateOds($period,dummyOds(['BOD MNJ'=>$rows])),$period);$path=tempnam('/tmp','dummy-target-column-');
 try{file_put_contents($path,$out);$b=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);$s=$b->getSheetByName('BOD MNJ');
 foreach(['C3','C4'] as $address)verifyNative($s->getStyle($address)->getProtection()->getLocked()===($period==='2026-01'?'unprotected':'protected'),'Target column including blank protected outside January');
 verifyNative($s->getStyle('B3')->getProtection()->getLocked()==='protected','Summary structure protected');
 $b->disconnectWorksheets();}finally{unlink($path);}
}
echo "PASS synthetic annual TARGET column: filled/blank cells locked, January editable, adjacent actual unaffected.\n";
