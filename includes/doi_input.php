<?php
require_once __DIR__.'/doi_report.php';require_once __DIR__.'/template_password.php';
function buildDoiInput(string $period): \PhpOffice\PhpSpreadsheet\Spreadsheet {
 [$year,$month]=doiPeriod($period);$b=new \PhpOffice\PhpSpreadsheet\Spreadsheet();$s=$b->getActiveSheet();$s->setTitle('DOI INPUT');
 $groups=['GB 1','GB 2','GB 3','GB 4','ETHICAL','GB 5','GB 6','TOTAL'];
 foreach([[1,2,3,4,8,['Bahan Baku Farmasi','Bahan Kemasan Farmasi','Bahan Baku Food','Bahan Kemasan Food','TOTAL'],['UNIT','IDR'],'DOI RM – PM KONIMEX'],[10,11,12,13,20,$groups,['DOI MNJ','DOI KX','DOI TOTAL'],'DOI FINISHED GOOD (KX & MNJ – UNIT)'],[22,23,24,25,32,$groups,['STD '.$year,'FY '.($year-1),doiMonthLabel($year-1,$month),doiMonthLabel($year,$month)],'DOI FG']] as [$head,$sub,$caption,$first,$last,$labels,$metrics,$title]){
  $end=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($metrics)+2);
  $s->setCellValue('B'.$head,'BAGIAN')->mergeCells('B'.$head.':B'.$sub);$s->setCellValue('C'.$head,doiMonthLabel($year,$month))->mergeCells('C'.$head.':'.$end.$head);
  foreach($metrics as $i=>$label)$s->setCellValue([$i+3,$sub],$label);
  $s->setCellValue('B'.$caption,$title);foreach($labels as $i=>$label)$s->setCellValue('B'.($first+$i),$label);
  $s->getStyle('A'.$head.':'.$end.$last)->getBorders()->getAllBorders()->setBorderStyle('thin');
  $s->getStyle('A'.$head.':'.$end.$sub)->getFill()->setFillType('solid')->getStartColor()->setARGB('FF99CCEE');$s->getStyle('A'.$head.':'.$end.$sub)->getFont()->setBold(true);
  $s->getStyle('A'.$head.':'.$end.$sub)->getAlignment()->setHorizontal('center')->setVertical('center')->setWrapText(true);
  $s->getStyle('C'.$first.':'.$end.$last)->getProtection()->setLocked('unprotected');$s->getStyle('C'.$first.':'.$end.$last)->getFill()->setFillType('solid')->getStartColor()->setARGB('FFF0F5F8');
 }
 for($r=25;$r<=32;$r++)$s->setCellValue('C'.$r,'69 – 75');
 $s->getColumnDimension('A')->setWidth(4);$s->getColumnDimension('B')->setWidth(43);foreach(range('C','F') as $c)$s->getColumnDimension($c)->setWidth(20);$s->getDefaultRowDimension()->setRowHeight(24);$s->setShowGridlines(false);$s->freezePane('C4');
 $s->getProtection()->setPassword(rawTemplatePassword())->setSheet(true);
 $meta=$b->createSheet();$meta->setTitle('_TEMPLATE');$meta->fromArray([['KONIMEX_DOI_V1'],[$period]]);$meta->setSheetState('veryHidden');$b->setActiveSheetIndex(0);return $b;
}
function readDoiInput(string $bytes,string $period): array {
 doiPeriod($period);if(strlen($bytes)>50*1024*1024)throw new InvalidArgumentException('File maksimal 50 MB.');$path=tempnam(sys_get_temp_dir(),'doi-input-');
 try{file_put_contents($path,$bytes);$b=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);$s=$b->getSheetByName('DOI INPUT');$meta=$b->getSheetByName('_TEMPLATE');
  if(!$s||!$meta||$meta->getCell('A1')->getValue()!=='KONIMEX_DOI_V1')throw new InvalidArgumentException('Gunakan template raw data DOI.');
  if($meta->getCell('A2')->getValue()!==$period)throw new InvalidArgumentException('Periode template DOI berbeda dari periode upload. Unduh template periode yang sesuai.');
  $out=[];foreach(['rm'=>[4,8,2],'fg'=>[13,20,3],'comparison'=>[25,32,4]] as $kind=>[$first,$last,$count])for($r=$first;$r<=$last;$r++)for($i=0;$i<$count;$i++){
   $cell=$s->getCell([$i+3,$r]);$value=$cell->getCalculatedValue();if($value==='')$value=null;
   if($kind==='comparison'&&$i===0){if($value!==null&&!is_scalar($value))throw new InvalidArgumentException('STD DOI tidak valid.');}
   elseif($value!==null&&(!is_numeric($value)||!is_finite((float)$value)))throw new InvalidArgumentException('Angka DOI tidak valid pada baris '.$r.'.');
   elseif($value!==null)$value=(float)$value;
   $out[$kind][$r][$i]=$value;
  }return $out;
 }finally{if(isset($b))$b->disconnectWorksheets();@unlink($path);}
}
function findDoiInput(mysqli $db,string $period): array {
 doiPeriod($period);try{$q=$db->prepare('SELECT base64 FROM `DOI` WHERE report_period=?');$q->bind_param('s',$period);$q->execute();$row=$q->get_result()->fetch_assoc();$q->close();if(!$row)return [];$bytes=base64_decode($row['base64'],true);if($bytes===false)throw new RuntimeException('File DOI tersimpan tidak valid.');return readDoiInput($bytes,$period);}
 catch(mysqli_sql_exception $e){if((int)$e->getCode()===1146)return [];throw $e;}
}
function loadDoiReport(mysqli $db,string $period): \PhpOffice\PhpSpreadsheet\Spreadsheet {
 [$y,$m]=doiPeriod($period);$previous=sprintf('%04d-%02d',$m===1?$y-1:$y,$m===1?12:$m-1);return buildDoiReport($period,findDoiInput($db,$period),findDoiInput($db,$previous));
}
