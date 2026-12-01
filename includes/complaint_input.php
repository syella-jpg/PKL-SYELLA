<?php
require_once __DIR__.'/doi_report.php';
require_once __DIR__.'/template_password.php';
function complaintInputRows(?int $year=null): array { return $year===2025?[9,12,17,18,28,29]:[5,6,7,8,10,11,17,18,28,29]; }
function complaintDetailRows(int $month): array {
 if($month<1||$month>12)throw new InvalidArgumentException('Bulan COMPLAINT tidak valid.');
 return ['FARMASI & NATPRO'=>34+$month,'FOOD'=>47+$month];
}
function complaintPeriodBook(string $period): \PhpOffice\PhpSpreadsheet\Spreadsheet {
 [$year,$month]=doiPeriod($period);
 static $layout=null;
 if($layout===null)$layout=\PhpOffice\PhpSpreadsheet\IOFactory::load(__DIR__.'/../dashboard/assets/input-templates/complaint.ods');
 $book=clone $layout;
 $s=$book->getSheet(0);$s->setTitle('complaint - Accident');
 $months=['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'];
 foreach(['B1','B24'] as $address)$s->setCellValue($address,$months[$month-1]);
 foreach([3,33] as $row)$s->setCellValue('A'.$row,'COMPLAINT '.$year);
 $s->setCellValue('Q3','TARGET '.$year)->setCellValue('A15','COMPLAINT '.($year-1));
 foreach([4,16,27] as $row)$s->setCellValue('A'.$row,'YTD '.$months[$month-1]);
 $s->setCellValue('A28','TH. '.$year)->setCellValue('A29','TH. '.($year-1));
 foreach(['A3:B13','D3:Q13','A15:B19','D15:P19','A26:B29','D26:P29'] as $range){
  $s->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setARGB('FF000000');
 }
 foreach([5,6,7,8,10,11] as $r)$s->setCellValue('Q'.$r,null);
 foreach([9=>'Q5:Q8',12=>'Q10:Q11',13=>'Q9,Q12'] as $r=>$range)$s->setCellValue('Q'.$r,'=IF(COUNT('.$range.')=0,"",SUM('.$range.'))');
 foreach(complaintInputRows() as $r){
  for($c=4;$c<=15;$c++)$s->setCellValue([$c,$r],null);
  $end=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($month+3);
  $s->setCellValue('B'.$r,'=SUM(D'.$r.':'.$end.$r.')');
 }
 if($year===2025){
  // Keep the established addresses for monthly notes and stored older templates.
  foreach([5,6,7,8,10,11] as $r)$s->getRowDimension($r)->setVisible(false);
  $s->getColumnDimension('Q')->setVisible(false);
  $s->getColumnDimension('A')->setWidth(30);$s->getColumnDimension('B')->setWidth(8);$s->getColumnDimension('C')->setWidth(3);
  foreach(range('D','P') as $col)$s->getColumnDimension($col)->setWidth(12);
  foreach([3,4,9,12,13] as $r)$s->getRowDimension($r)->setRowHeight(20);
  foreach([9,12] as $r){
   for($c=4;$c<=15;$c++)$s->setCellValue([$c,$r],null);
   $s->setCellValue('B'.$r,'=SUM(D'.$r.':'.$end.$r.')');
   $s->setCellValue('P'.$r,'=SUM(D'.$r.':O'.$r.')');
  }
  for($c=4;$c<=15;$c++){
   $col=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
   $s->setCellValue($col.'13','=SUM('.$col.'9,'.$col.'12)');
  }
  $s->setCellValue('B13','=SUM(B9,B12)')->setCellValue('P13','=SUM(P9,P12)');
 }
 for($r=35;$r<=59;$r++)if($r!==47)for($c=2;$c<=17;$c++)$s->setCellValue([$c,$r],null);
 return $book;
}
function complaintStoredRecord(mysqli $db,string $period): ?array {
 doiPeriod($period);$start=substr($period,0,4).'-01';
 try{$q=$db->prepare('SELECT report_period,base64 FROM `complaint` WHERE report_period>=? AND report_period<=? ORDER BY report_period DESC LIMIT 1');$q->bind_param('ss',$start,$period);$q->execute();$row=$q->get_result()->fetch_assoc();$q->close();return $row?:null;}
 catch(mysqli_sql_exception $e){if((int)$e->getCode()===1146)return null;throw $e;}
}
function complaintReadBook(string $bytes,string $period): \PhpOffice\PhpSpreadsheet\Spreadsheet {
 doiPeriod($period);if(strlen($bytes)>50*1024*1024)throw new InvalidArgumentException('File maksimal 50 MB.');
 $path=tempnam(sys_get_temp_dir(),'complaint-read-');
 try{file_put_contents($path,$bytes);$reader=\PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
  if(!($reader instanceof \PhpOffice\PhpSpreadsheet\Reader\Ods)&&!($reader instanceof \PhpOffice\PhpSpreadsheet\Reader\Xlsx))throw new InvalidArgumentException('Gunakan file ODS atau XLSX.');
  $b=$reader->load($path);$meta=$b->getSheetByName('_TEMPLATE');
  if(!$b->getSheetByName('complaint - Accident')||!$meta||$meta->getCell('A1')->getValue()!=='KONIMEX_COMPLAINT_V1'||$meta->getCell('A2')->getValue()!==$period){$b->disconnectWorksheets();throw new InvalidArgumentException('Gunakan template COMPLAINT sesuai periode upload.');}
  return $b;
 }finally{@unlink($path);}
}
function complaintCopyInputs(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $from,\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $to,?int $year=null,int $lastMonth=12): void {
 foreach(complaintInputRows($year) as $r)for($c=4;$c<=15;$c++){
  $cell=$from->getCell([$c,$r]);$value=$cell->getValue();
  if($year===2025&&in_array($r,[9,12],true))$value=$c>$lastMonth+3?null:($cell->isFormula()?$cell->getCalculatedValue():$value);
  $to->setCellValue([$c,$r],$value);
 }
 foreach([5,6,7,8,10,11] as $r)$to->setCellValue('Q'.$r,$from->getCell('Q'.$r)->getValue());
 foreach([35,48] as $first)for($r=$first;$r<$first+12;$r++)for($c=2;$c<=17;$c++)$to->setCellValue([$c,$r],$from->getCell([$c,$r])->getValue());
}
function complaintDetailText(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,int $row): string {
 $parts=[];
 for($col=2;$col<=17;$col++){
  $v=$sheet->getCell([$col,$row])->getValue();
  if($v instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText)$v=$v->getPlainText();
  $text=trim((string)($v??''));if($text!=='')$parts[]=$text;
 }
 return implode("\n",$parts);
}
function buildComplaintInput(string $period,?mysqli $db=null): \PhpOffice\PhpSpreadsheet\Spreadsheet {
 [$year,$month]=doiPeriod($period);$book=complaintPeriodBook($period);$s=$book->getSheet(0);
 if($db&&($record=complaintStoredRecord($db,$period))){$bytes=base64_decode($record['base64'],true);if($bytes===false)throw new RuntimeException('File COMPLAINT tersimpan tidak valid.');$stored=complaintReadBook($bytes,$record['report_period']);try{complaintCopyInputs($stored->getSheetByName('complaint - Accident'),$s,$year,(int)substr($record['report_period'],5,2));}finally{$stored->disconnectWorksheets();}}
 complaintComments($s);
 $s->getStyle('A1:Q59')->getProtection()->setLocked('protected');
 foreach(complaintInputRows($year) as $r)$s->getStyle([$month+3,$r])->getProtection()->setLocked('unprotected');
 if($month===1&&$year!==2025)foreach([5,6,7,8,10,11] as $r)$s->getStyle('Q'.$r)->getProtection()->setLocked('unprotected');
 // Give each month a distinct writing field; retain notes from older multi-column templates.
 foreach([35,48] as $first)for($r=$first;$r<$first+12;$r++){
  $text=complaintDetailText($s,$r);$range='B'.$r.':Q'.$r;
  $s->mergeCells($range);$s->setCellValueExplicit('B'.$r,$text,\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
  $s->getStyle('A'.$r.':Q'.$r)->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setARGB('FF808080');
  $s->getStyle($range)->getAlignment()->setWrapText(true)->setHorizontal('left')->setVertical('top');
  $active=in_array($r,complaintDetailRows($month),true);
  $s->getStyle($range)->getProtection()->setLocked($active?'unprotected':'protected');
  $s->getStyle($range)->getFill()->setFillType('solid')->getStartColor()->setARGB($active?'FFEAF3FA':'FFF2F2F2');
  if($active||$text!=='')$s->getRowDimension($r)->setRowHeight(60);
 }
 // Keep source coordinates stable for formulas and monthly comments.
 foreach([15,16,17,18,19,29] as $r)$s->getRowDimension($r)->setVisible(false);
 // Apply both writing fields together after all formatting and row visibility changes.
 foreach(complaintDetailRows($month) as $r)$s->getStyle('B'.$r.':Q'.$r)->getProtection()->setLocked('unprotected');
 $s->getProtection()->setPassword(rawTemplatePassword())->setSheet(true);
 $meta=$book->createSheet();$meta->setTitle('_TEMPLATE');$meta->fromArray([['KONIMEX_COMPLAINT_V1'],[$period]]);$meta->setSheetState('veryHidden');$book->setActiveSheetIndex(0);return $book;
}
/** Only accept this month's inputs; locked months, targets and formulas come from the server. */
function canonicalComplaintInput(string $bytes,string $period,?mysqli $db=null): \PhpOffice\PhpSpreadsheet\Spreadsheet {
 [$year, $month]=doiPeriod($period);$uploaded=complaintReadBook($bytes,$period);$base=buildComplaintInput($period,$db);
 try{$from=$uploaded->getSheetByName('complaint - Accident');$to=$base->getSheetByName('complaint - Accident');
  $addresses=[];foreach(complaintInputRows($year) as $r)$addresses[]=[$month+3,$r];if($month===1&&$year!==2025)foreach([5,6,7,8,10,11] as $r)$addresses[]=[17,$r];
  foreach($addresses as $address){$cell=$from->getCell($address);$v=$year===2025&&in_array($address[1],[9,12],true)&&$cell->isFormula()?$cell->getCalculatedValue():$cell->getValue();if($v!==null&&$v!==''&&(!is_numeric($v)||!is_finite((float)$v)||(float)$v<0||floor((float)$v)!=(float)$v))throw new InvalidArgumentException('Jumlah COMPLAINT/ACCIDENT harus berupa bilangan bulat nonnegatif.');$to->setCellValue($address,$v===null||$v===''?null:(float)$v);}
  foreach(complaintDetailRows($month) as $r){
   $detail=complaintDetailText($from,$r);
   if(mb_strlen($detail)>32000)throw new InvalidArgumentException('Rincian COMPLAINT terlalu panjang.');
   $to->setCellValueExplicit('B'.$r,$detail,\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
   for($c=3;$c<=17;$c++)$to->setCellValue([$c,$r],null);
  }
  complaintComments($to);
  return $base;
 }catch(Throwable $e){$base->disconnectWorksheets();throw $e;}finally{$uploaded->disconnectWorksheets();}
}
function complaintComments(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,?\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $detailsSheet=null,array $mapping=[9=>35,12=>48],int $lastMonth=12): void {
 // Rebuild generated monthly notes so cleared/edited details cannot leave stale comments.
 $comments=$sheet->getComments();
 foreach(array_keys($mapping) as $row)for($col=4;$col<=15;$col++)unset($comments[\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col).$row]);
 $sheet->setComments($comments);
 foreach($mapping as $target=>$first)for($month=1;$month<=$lastMonth;$month++){
  $detail=complaintDetailText($detailsSheet??$sheet,$first+$month-1);
  $address=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($month+3).$target;
  if($detail==='')continue;
  $comment=$sheet->getComment($address);$comment->setAuthor('CSPPM')->setVisible(false);$text=new \PhpOffice\PhpSpreadsheet\RichText\RichText();$text->createTextRun($detail);$comment->setText($text);$comment->setWidth('420pt')->setHeight('180pt');
 }
}
function complaintPriorYearReport(mysqli $db,string $period,\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void {
 [$year]=doiPeriod($period);
 $record=complaintStoredRecord($db,($year-1).'-12');if(!$record)return;
 $bytes=base64_decode($record['base64'],true);if($bytes===false)throw new RuntimeException('File COMPLAINT tahun sebelumnya tidak valid.');
 $book=complaintReadBook($bytes,$record['report_period']);
 try{
  $source=$book->getSheetByName('complaint - Accident');$lastMonth=(int)substr($record['report_period'],5,2);
  foreach([9=>17,12=>18,28=>29] as $sourceRow=>$targetRow)for($month=1;$month<=12;$month++){
   $cell=$source->getCell([$month+3,$sourceRow]);
   $value=$month>$lastMonth?null:($cell->isFormula()?$cell->getCalculatedValue():$cell->getValue());
   if($value!==null&&$value!==''&&(!is_numeric($value)||!is_finite((float)$value)))throw new RuntimeException('Jumlah COMPLAINT tahun sebelumnya tidak valid.');
   $sheet->setCellValue([$month+3,$targetRow],$value===null||$value===''?null:(float)$value);
  }
  complaintComments($sheet,$source,[17=>35,18=>48],$lastMonth);
 }finally{$book->disconnectWorksheets();}
}
function loadComplaintReport(mysqli $db,string $period): \PhpOffice\PhpSpreadsheet\Spreadsheet {
 $book=buildComplaintInput($period,$db);$sheet=$book->getSheetByName('complaint - Accident');foreach([15,16,17,18,19,29] as $r)$sheet->getRowDimension($r)->setVisible(true);complaintComments($sheet);
 complaintPriorYearReport($db,$period,$sheet);
 $book->removeSheetByIndex($book->getIndex($book->getSheetByName('_TEMPLATE')));$sheet->getProtection()->setSheet(false);$book->setActiveSheetIndex(0);return $book;
}
