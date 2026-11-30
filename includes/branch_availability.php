<?php
require_once __DIR__.'/doi_report.php';require_once __DIR__.'/template_password.php';
function branchAddress(int $col,int $row): string {return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col).$row;}
function branchAvailabilityRows(): array {return array_merge(range(4,11),range(13,20));}
function buildBranchAvailability(string $period,array $current=[],array $previous=[],bool $raw=false): \PhpOffice\PhpSpreadsheet\Spreadsheet {
 [$year,$month]=doiPeriod($period);$prevYear=$month===1?$year-1:$year;$prevMonth=$month===1?12:$month-1;
 $b=new \PhpOffice\PhpSpreadsheet\Spreadsheet();$s=$b->getActiveSheet();$s->setTitle($raw?'BRANCH INPUT':'BRANCH AVAILABILITY');$end='N';
 $s->setCellValue('B1','BRANCH AVAILABILITY DOI TOTAL (KX+MNJ)');$s->setCellValue('B2','Class / Sub LOB');
 foreach(['OK (Stand NP: 50%; P: 65%)','Kritis (Stand NP: 15%; P: 10%)','Over (Stand NP: 35%; P: 25%)'] as $kind=>$label){
  $start=3+$kind*4;$last=$start+3;$s->setCellValue([$start,1],$label)->mergeCells(branchAddress($start,1).':'.branchAddress($last,1));
  $labels=[doiMonthLabel($prevYear,$prevMonth),doiMonthLabel($year,$month),'Index','Growth MOM'];
  foreach($labels as $i=>$text)$s->setCellValue([$start+$i,2],$text);
 }
 $groups=['GB 1','GB 2','GB 3','GB 4','GB 5','GB 6','GB ET'];$s->setCellValue('B3','NON PARETO');$s->setCellValue('B12','PARETO');
 foreach($groups as $i=>$group){$s->setCellValue('B'.(4+$i),$group);$s->setCellValue('B'.(13+$i),$group);}$s->setCellValue('B11','Total Non Pareto');$s->setCellValue('B20','Total Pareto');
 foreach(branchAvailabilityRows() as $r)foreach(range(0,2) as $kind){
  $col=3+$kind*4;$new=$current[$r][$kind*2]??null;$index=$current[$r][$kind*2+1]??null;
  {$s->setCellValue([$col,$r],$previous[$r][$kind*2]??null);$s->setCellValue([$col+1,$r],$new);$s->setCellValue([$col+2,$r],$index);$old=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col).$r;$now=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col+1).$r;$s->setCellValue([$col+3,$r],'='.$now.'/'.$old.'-1');}
  if($raw)$s->getStyle(branchAddress($col,$r).':'.branchAddress($col+2,$r))->getProtection()->setLocked('unprotected');
  $s->getStyle(branchAddress($col,$r).':'.branchAddress($col+1,$r))->getNumberFormat()->setFormatCode('0.00%');
  $s->getStyle(branchAddress($col+2,$r))->getNumberFormat()->setFormatCode('0.00');
  $s->getStyle(branchAddress($col+3,$r))->getNumberFormat()->setFormatCode('0.00%');
 }
 $s->getStyle('A1:'.$end.'20')->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setARGB('FF000000');
 $s->getStyle('A1:'.$end.'2')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF99CCEE');$s->getStyle('A1:'.$end.'2')->getFont()->setBold(true);$s->getStyle('A1:'.$end.'2')->getAlignment()->setHorizontal('center')->setVertical('center')->setWrapText(true);
 foreach([3,11,12,20] as $r)$s->getStyle('B'.$r.':'.$end.$r)->getFont()->setBold(true);
 $s->getColumnDimension('A')->setWidth(4);$s->getColumnDimension('B')->setWidth(43);for($c=3;$c<=14;$c++)$s->getColumnDimension(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c))->setWidth(17);$s->getDefaultRowDimension()->setRowHeight(22);$s->getRowDimension(1)->setRowHeight(32);$s->getRowDimension(2)->setRowHeight(28);$s->freezePane('C3');
 if($raw){$s->getProtection()->setPassword(rawTemplatePassword())->setSheet(true);$meta=$b->createSheet();$meta->setTitle('_TEMPLATE');$meta->fromArray([['KONIMEX_BRANCH_AVAILABILITY_V1'],[$period],['2']]);$meta->setSheetState('veryHidden');}
 $b->setActiveSheetIndex(0);return $b;
}
/** Determine layout from visible month/Index headers, not a hidden version flag alone. */
function branchAvailabilityHasTwoMonths(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet,string $period): bool {
 [$year,$month]=doiPeriod($period);$label=doiMonthLabel($year,$month);
 $text=static function($col)use($sheet){return strtoupper(preg_replace('/\s+/u',' ',ltrim(trim((string)$sheet->getCell([$col,2])->getValue()),"'")));};
 $two=true;foreach([4,8,12] as $col)if($text($col)!==$label||$text($col+1)!=='INDEX')$two=false;
 if($two)return true;
 $legacy=true;foreach([3,5,7] as $col)if($text($col)!==$label||$text($col+1)!=='INDEX')$legacy=false;
 if($legacy)return false;
 throw new InvalidArgumentException('Kolom bulan dan Index BRANCH AVAILABILITY tidak dikenali. Pertahankan judul kolom template agar semua isian terbaca.');
}
function readBranchAvailability(string $bytes,string $period): array {
 doiPeriod($period);if(strlen($bytes)>50*1024*1024)throw new InvalidArgumentException('File maksimal 50 MB.');$path=tempnam(sys_get_temp_dir(),'branch-input-');
 try{file_put_contents($path,$bytes);$b=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);$s=$b->getSheetByName('BRANCH INPUT');$meta=$b->getSheetByName('_TEMPLATE');
  if(!$s||!$meta||$meta->getCell('A1')->getValue()!=='KONIMEX_BRANCH_AVAILABILITY_V1')throw new InvalidArgumentException('Gunakan template BRANCH AVAILABILITY.');
  if($meta->getCell('A2')->getValue()!==$period)throw new InvalidArgumentException('Periode template BRANCH AVAILABILITY berbeda dari periode upload.');
  $twoMonths=branchAvailabilityHasTwoMonths($s,$period);$data=[];
  $number=static function($col,$row)use($s){$v=$s->getCell([$col,$row])->getCalculatedValue();if($v==='')$v=null;if($v!==null&&(!is_numeric($v)||!is_finite((float)$v)))throw new InvalidArgumentException('Nilai BRANCH AVAILABILITY tidak valid pada baris '.$row.'.');return $v===null?null:(float)$v;};
  foreach(branchAvailabilityRows() as $r)for($i=0;$i<6;$i++){$col=$twoMonths?4+intdiv($i,2)*4+$i%2:3+$i;$data[$r][$i]=$number($col,$r);}
  if($twoMonths)foreach(branchAvailabilityRows() as $r)for($kind=0;$kind<3;$kind++)$data['_previous'][$r][$kind*2]=$number(3+$kind*4,$r);
  return $data;
 }finally{if(isset($b))$b->disconnectWorksheets();@unlink($path);}
}
function findBranchAvailability(mysqli $db,string $period): array {
 doiPeriod($period);try{$q=$db->prepare('SELECT base64 FROM `branch availability` WHERE report_period=?');$q->bind_param('s',$period);$q->execute();$row=$q->get_result()->fetch_assoc();$q->close();if(!$row)return [];$bytes=base64_decode($row['base64'],true);if($bytes===false)throw new RuntimeException('File BRANCH AVAILABILITY tersimpan tidak valid.');return readBranchAvailability($bytes,$period);}catch(mysqli_sql_exception $e){if((int)$e->getCode()===1146)return [];throw $e;}
}
/** The two-month raw sheet is the report source: preserve its cells, formulas and styles. */
function branchAvailabilityReportFromBytes(string $bytes,string $period): \PhpOffice\PhpSpreadsheet\Spreadsheet {
 $data=readBranchAvailability($bytes,$period);$path=tempnam(sys_get_temp_dir(),'branch-report-');
 try{
  file_put_contents($path,$bytes);$book=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);
  if(!branchAvailabilityHasTwoMonths($book->getSheetByName('BRANCH INPUT'),$period)){$book->disconnectWorksheets();return buildBranchAvailability($period,$data,$data['_previous']??[]);}
  $sheet=$book->getSheetByName('BRANCH INPUT');
  for($i=$book->getSheetCount()-1;$i>=0;$i--)if($book->getSheet($i)!==$sheet)$book->removeSheetByIndex($i);
  foreach(branchAvailabilityRows() as $row)foreach(['E','I','M'] as $column)$sheet->getStyle($column.$row)->getNumberFormat()->setFormatCode('0.00');
  $sheet->setTitle('BRANCH AVAILABILITY');$book->setActiveSheetIndex(0);return $book;
 }finally{@unlink($path);}
}
/** Current table first; retain read-only compatibility with uploads saved before its rename. */
function branchAvailabilityRecord(mysqli $db,string $period): ?array {
 doiPeriod($period);
 foreach(['branch availability','branch_availability_input'] as $table){
  try{$q=$db->prepare('SELECT report_period,filename,base64 FROM `'.$table.'` WHERE report_period=?');$q->bind_param('s',$period);$q->execute();$row=$q->get_result()->fetch_assoc();$q->close();}
  catch(mysqli_sql_exception $e){if((int)$e->getCode()!==1146)throw $e;$row=null;}
  if($row)return $row;
 }
 // Use the latest earlier upload across both table names; current table wins ties.
 $latest=null;
 foreach(['branch availability','branch_availability_input'] as $table){
  try{$q=$db->prepare('SELECT report_period,filename,base64 FROM `'.$table.'` WHERE report_period<? ORDER BY report_period DESC LIMIT 1');$q->bind_param('s',$period);$q->execute();$row=$q->get_result()->fetch_assoc();$q->close();}
  catch(mysqli_sql_exception $e){if((int)$e->getCode()!==1146)throw $e;$row=null;}
  if($row&&(!$latest||$row['report_period']>$latest['report_period']))$latest=$row;
 }
 return $latest;
}
function loadBranchAvailability(mysqli $db,string $period,?array &$source=null): \PhpOffice\PhpSpreadsheet\Spreadsheet {
 $row=branchAvailabilityRecord($db,$period);
 $source=['has_upload'=>$row!==null,'period'=>$row['report_period']??$period,'requested_period'=>$period,'is_fallback'=>$row!==null&&$row['report_period']!==$period];
 if(!$row)return buildBranchAvailability($period);
 $bytes=base64_decode($row['base64'],true);if($bytes===false)throw new RuntimeException('File BRANCH AVAILABILITY tersimpan tidak valid.');
 return branchAvailabilityReportFromBytes($bytes,$row['report_period']);
}
