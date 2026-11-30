<?php
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/mnj_input_template.php';require __DIR__.'/../includes/ods_upload_detection.php';
$fixtures=[];
foreach(['2026-01','2026-02','2027-12'] as $period){
 $book=buildMnjInputTemplate($period);
 $xlsx='/tmp/dummy-mnj-detection-'.$period.'.xlsx';(new PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($xlsx);
 $ods='/tmp/dummy-mnj-detection-'.$period.'.ods';(new PhpOffice\PhpSpreadsheet\Writer\Ods($book))->save($ods);
 $fixtures[$period]=['xlsx'=>$xlsx,'ods'=>readOdsUploadDetection($ods)];$book->disconnectWorksheets();
}
file_put_contents('/tmp/dummy-mnj-detection.json',json_encode($fixtures,JSON_THROW_ON_ERROR));
echo "PASS generated dummy MNJ XLSX and bounded ODS previews. No database or user workbooks.\n";
