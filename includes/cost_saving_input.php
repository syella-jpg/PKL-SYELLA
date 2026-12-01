<?php
require_once __DIR__.'/doi_report.php';
require_once __DIR__.'/template_password.php';
function buildCostSaving(string $period,array $data=[],bool $raw=false): \PhpOffice\PhpSpreadsheet\Spreadsheet {
 [$year,$month]=doiPeriod($period);
 $book=new \PhpOffice\PhpSpreadsheet\Spreadsheet();$s=$book->getActiveSheet();$s->setTitle('COST SAVING');
 $s->setCellValue('A1','COST SAVING YTD '.doiMonthLabel($year,$month))->mergeCells('A1:E1');
 $s->getStyle('A1')->getFont()->setBold(true)->getColor()->setARGB('FFC00000');
 $s->fromArray([['DIVISI','TARGET','REAL','% ACH','% Cont']],null,'A2');
 foreach(['PURCHASING','FINANCE','HRO','OPERATION','QUALITY','R & D','CSPBD'] as $i=>$label){
  $r=$i+3;$s->setCellValue('A'.$r,$label);$s->setCellValue('B'.$r,$data[$r][0]??null);$s->setCellValue('C'.$r,$data[$r][1]??null);
  $s->setCellValue('D'.$r,'=IFERROR(C'.$r.'/B'.$r.',"")');$s->setCellValue('E'.$r,'=IFERROR(C'.$r.'/C$10,"")');
 }
 $s->setCellValue('A10','TOTAL');$s->setCellValue('B10','=SUM(B3:B9)');$s->setCellValue('C10','=SUM(C3:C9)');$s->setCellValue('D10','=IFERROR(C10/B10,"")');$s->setCellValue('E10','=SUM(E3:E9)');
 $s->getStyle('A2:E10')->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setARGB('FF000000');
 $s->getStyle('A2:E2')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF87CEFA');
 $s->getStyle('A2:E2')->getFont()->setBold(true);$s->getStyle('A2:E2')->getAlignment()->setHorizontal('center');$s->getStyle('A10:E10')->getFont()->setBold(true);
 $s->getStyle('D3:E10')->getNumberFormat()->setFormatCode('0.00%');$s->getStyle('B3:C10')->getNumberFormat()->setFormatCode('#,##0');
 $s->getColumnDimension('A')->setWidth(32);foreach(['B','C','D','E'] as $c)$s->getColumnDimension($c)->setWidth(23);$s->getDefaultRowDimension()->setRowHeight(23);$s->freezePane('B3');
 if($raw){$s->getStyle('B3:C9')->getProtection()->setLocked('unprotected');$s->getProtection()->setPassword(rawTemplatePassword())->setSheet(true);$meta=$book->createSheet();$meta->setTitle('_TEMPLATE');$meta->fromArray([['KONIMEX_COST_SAVING_V1'],[$period]]);$meta->setSheetState('veryHidden');}
 $book->setActiveSheetIndex(0);return $book;
}
function readCostSaving(string $bytes,string $period): array {
 doiPeriod($period);if(strlen($bytes)>50*1024*1024)throw new InvalidArgumentException('File maksimal 50 MB.');$path=tempnam(sys_get_temp_dir(),'cost-input-');
 try{file_put_contents($path,$bytes);$book=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);$s=$book->getSheetByName('COST SAVING');$meta=$book->getSheetByName('_TEMPLATE');
  if(!$s||!$meta||$meta->getCell('A1')->getValue()!=='KONIMEX_COST_SAVING_V1')throw new InvalidArgumentException('Gunakan template COST SAVING.');
  if($meta->getCell('A2')->getValue()!==$period)throw new InvalidArgumentException('Periode template COST SAVING berbeda dari periode upload.');
  $data=[];$filled=false;for($r=3;$r<=9;$r++)foreach(['B','C'] as $i=>$col){$cell=$s->getCell($col.$r);$v=$cell->getValue();if($v==='')$v=null;
   if($v!==null&&($cell->getDataType()==='f'||!is_numeric($v)||!is_finite((float)$v)))throw new InvalidArgumentException('Isi TARGET dan REAL dengan angka pada '.$col.$r.'.');
   $data[$r][$i]=$v===null?null:(float)$v;if($v!==null)$filled=true;
  }
  if(!$filled)throw new InvalidArgumentException('Isi minimal satu angka TARGET atau REAL COST SAVING sebelum upload.');return $data;
 }finally{if(isset($book))$book->disconnectWorksheets();@unlink($path);}
}
/** Read only the latest upload at or before the selected period, never a future upload. */
function costSavingRecord(mysqli $db,string $period): ?array {
 doiPeriod($period);try{$q=$db->prepare('SELECT report_period,filename,base64 FROM `cost saving` WHERE report_period<=? ORDER BY report_period DESC LIMIT 1');$q->bind_param('s',$period);$q->execute();try{return $q->get_result()->fetch_assoc()?:null;}finally{$q->close();}}
 catch(mysqli_sql_exception $e){if((int)$e->getCode()===1146)return null;throw $e;}
}
function loadCostSavingReport(mysqli $db,string $period,?array &$source=null): \PhpOffice\PhpSpreadsheet\Spreadsheet {
 $row=costSavingRecord($db,$period);$actual=$row['report_period']??$period;$source=['has_upload'=>$row!==null,'period'=>$actual,'requested_period'=>$period,'is_fallback'=>$row!==null&&$actual!==$period];
 if(!$row)return buildCostSaving($period);$bytes=base64_decode($row['base64'],true);if($bytes===false)throw new RuntimeException('File COST SAVING tersimpan tidak valid.');return buildCostSaving($actual,readCostSaving($bytes,$actual));
}
