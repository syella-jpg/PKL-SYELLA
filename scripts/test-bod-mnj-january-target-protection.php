<?php
// Synthetic files only; no API or database.
require __DIR__.'/test-raw-native-period.php';
$heading=array_fill(0,17,'');$heading[15]='TOTAL REALISASI';$heading[16]='TARGET';
$months=array_merge(['','RP.000',2025],['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],[2025,2025]);
$detail=array_fill(0,17,null);$detail[1]='GB 1';$detail[16]=1234;
$rows=[$heading,$months,$detail];
foreach(['2025-01'=>'unprotected','2025-02'=>'protected'] as $period=>$expected){
 $path=tempnam('/tmp','bod-target-');
 try{
  file_put_contents($path,protectRawNativePeriod(dummyOds(['BOD MNJ'=>$rows]),$period));
  $book=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);$sheet=$book->getSheetByName('BOD MNJ');
  verifyNative($sheet->getStyle('Q3')->getProtection()->getLocked()===$expected,'Annual target protection '.$period);
  verifyNative($sheet->getStyle('Q2')->getProtection()->getLocked()==='protected','Target year stays protected');
  verifyNative($sheet->getStyle('P3')->getProtection()->getLocked()==='protected','Annual actual stays protected');
  $book->disconnectWorksheets();
 }finally{unlink($path);}
}
echo "PASS January annual targets editable, February targets locked, headings and actual summaries protected.\n";
