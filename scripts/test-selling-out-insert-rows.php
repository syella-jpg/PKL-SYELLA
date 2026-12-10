<?php
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../includes/unit_revenue_template_history.php';
require __DIR__.'/../includes/raw_template_protection.php';
function insertCheck($ok,$why){if(!$ok)throw new RuntimeException($why);}
foreach(['UNIT & Revenue','REVENUE VERSI EDP MNJ'] as $section){
 $book=buildUnitRevenueInputTemplate('2026-11',14);protectRawTemplate($book,'2026-11',$section);
 foreach(['UNIT','REVENUE'] as $name){
  $s=$book->getSheetByName($name);$layout=locateUnitRevenueGroupTables($s)[1];$r=$layout['first'];
  insertCheck($s->getProtection()->getSheet()===true,'Sheet remains protected');
  insertCheck($s->getProtection()->getInsertRows()===false,'Insert row permitted');
  insertCheck($s->getProtection()->getDeleteRows()===true,'Historical row deletion remains prohibited');
  insertCheck($s->getStyle('F'.$r)->getProtection()->getLocked()==='protected','January remains locked');
  insertCheck($s->getStyle('P'.$r)->getProtection()->getLocked()==='unprotected','November stays editable');
 }
 $path=tempnam('/tmp','synthetic-row-permission-');
 try{
  (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->setPreCalculateFormulas(false)->save($path);
  $z=new ZipArchive();$z->open($path);$xml=$z->getFromName('xl/worksheets/sheet1.xml');$z->close();
  insertCheck(str_contains($xml,'insertRows="0"'),'Downloaded XLSX exports insertion permission');
  $loaded=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);
  insertCheck($loaded->getSheetByName('UNIT')->getProtection()->getInsertRows()===false,'Reopened permission retained');$loaded->disconnectWorksheets();
 }finally{@unlink($path);$book->disconnectWorksheets();}
}
echo "PASS synthetic selling-out UNIT/REVENUE row insertion permissions, protected history/current inputs, exported and reopened XLSX. No DB/API.\n";
