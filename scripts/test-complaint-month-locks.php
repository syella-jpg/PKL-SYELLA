<?php
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/complaint_input.php';
// Synthetic workbooks only. Inspect the exported XLSX, not just the in-memory style.
$path=tempnam('/tmp','dummy-complaint-locks-');
try{
 for($month=1;$month<=12;$month++){
  $period=sprintf('2026-%02d',$month);$book=buildComplaintInput($period);$sheet=$book->getSheet(0);
  foreach(complaintDetailRows($month) as $group=>$row)foreach(['B','Q'] as $column){
   if($sheet->getStyle($column.$row)->getProtection()->getLocked()!=='unprotected')throw new RuntimeException("$period $group is locked");
  }
  (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path);
  $zip=new ZipArchive();$zip->open($path);$styles=simplexml_load_string($zip->getFromName('xl/styles.xml'));$xml=simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));$zip->close();
  foreach([35,48] as $first)for($offset=0;$offset<12;$offset++){
   $row=$first+$offset;$cells=$xml->xpath('//*[local-name()="c" and @r="B'.$row.'"]');
   if(!$cells)throw new RuntimeException('Missing writing field B'.$row);
   $index=(int)$cells[0]['s'];$style=$styles->cellXfs->xf[$index];$unlocked=isset($style->protection['locked'])&&in_array((string)$style->protection['locked'],['0','false'],true);
   if($unlocked!==($offset+1===$month))throw new RuntimeException("Exported $period B$row protection mismatch");
  }
  if(in_array($month,[1,2,12],true))copy($path,sprintf('/tmp/dummy-complaint-lock-%02d.xlsx',$month));
  $book->disconnectWorksheets();
 }
 echo "PASS 12 periods: BOTH FARMASI & NATPRO and FOOD selected-month fields unlocked in exported XLSX; all other months locked. Dummy only; no DB.\n";
}finally{@unlink($path);}
