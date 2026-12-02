<?php
/** Full-year GB inputs use separate metric codes; monthly revenue readers ignore them. */
function mtmGbColumns(int $year): array {return $year===2025?['GBFY'=>['B'=>'IDR','C'=>'QTY','D'=>'BUDGET']]:['GBYTD'=>['B'=>'EXCL','C'=>'QTY','D'=>'INCL','E'=>'BUDGET']];}
function drawMtmGbTable(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $s,int $year,string $period,int $offset=0,bool $fy=false): void {
 $c=static fn($n)=>\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($n+$offset);
 $month=['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'][(int)substr($period,5,2)-1];$ytd='YTD '.$month.' '.substr((string)$year,-2);
 $last=$fy?5:6;$budget=$fy?4:5;$headers=$fy?[1=>'Y'.$year,2=>'FY '.$year,4=>'Budget Spending']:[1=>'Y'.$year,2=>$ytd."\n(Excl. Festive)",4=>$ytd."\n(INC. FESTIVE)",5=>'Budget Spending'];
 foreach($headers as $col=>$v)$s->setCellValue($c($col).'28',$v);
 foreach(($fy?[1=>'MTM',2=>'IDR (000)',3=>'QTY',4=>'IDR (000)',5=>'%']:[1=>'MTM',2=>'IDR (000)',3=>'QTY',4=>'IDR (000)',5=>'IDR (000)',6=>'%']) as $col=>$v)$s->setCellValue($c($col).'29',$v);
 for($r=30;$r<=35;$r++){$s->setCellValue($c(1).$r,'GB '.($r-29));$s->setCellValue($c($last).$r,'='.$c($budget).$r.'/'.$c(2).$r);}
 $s->setCellValue($c(1).'36','Grand Total');for($col=2;$col<$last;$col++)$s->setCellValue($c($col).'36','=SUM('.$c($col).'30:'.$c($col).'35)');$s->setCellValue($c($last).'36','='.$c($budget).'36/'.$c(2).'36');
 $range=$c(1).'28:'.$c($last).'36';$s->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setARGB('FFE1E5EB');$s->getStyle($range)->getAlignment()->setWrapText(true)->setVertical('center');
 $s->getStyle($c(1).'28:'.$c($last).'29')->getFill()->setFillType('solid')->getStartColor()->setARGB('FF29354A');$s->getStyle($c(1).'28:'.$c($last).'29')->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
 $s->getStyle($c(2).'30:'.$c($last-1).'35')->getFill()->setFillType('solid')->getStartColor()->setARGB('FFFFF8DD');$s->getStyle($c(2).'30:'.$c($last-1).'36')->getNumberFormat()->setFormatCode('#,##0;[Red](#,##0);0');$s->getStyle($c($last).'30:'.$c($last).'36')->getNumberFormat()->setFormatCode('0.00%');$s->getStyle($c(1).'36:'.$c($last).'36')->getFont()->setBold(true);for($r=28;$r<=36;$r++)$s->getRowDimension($r)->setRowHeight($r===28?48:30);
}
function appendMtmGbFullYear(\PhpOffice\PhpSpreadsheet\Spreadsheet $book,string $period): void {
 $s=$book->getSheetByName('MTM');$year=(int)substr($period,0,4);drawMtmGbTable($s,$year,$period,0,$year===2025);$s->getPageSetup()->setPrintArea('A1:N36')->setFitToHeight(0);
}
function readMtmGbFullYear(\PhpOffice\PhpSpreadsheet\Spreadsheet $book,string $period): array {
 $s=$book->getSheetByName('MTM');if(!$s||!preg_match('/^Y20\d{2}$/D',(string)$s->getCell('A28')->getValue()))return [];
 $year=(int)substr($period,0,4);if($s->getCell('A28')->getValue()!=='Y'.$year||($year===2025&&$s->getCell('B28')->getValue()!=='FY '.$year))throw new InvalidArgumentException('Tahun tabel MTM tidak sesuai. Unduh ulang template periode yang dipilih.');
 $out=[];for($gb=1;$gb<=6;$gb++){$r=$gb+29;if($s->getCell('A'.$r)->getValue()!=='GB '.$gb)throw new InvalidArgumentException('Label GB pada tabel MTM berubah.');foreach(mtmGbColumns($year) as $prefix=>$columns)foreach($columns as $col=>$type){$v=$s->getCell($col.$r)->getCalculatedValue();if($v===null||$v==='')$v=null;elseif(!is_numeric($v)||!is_finite((float)$v)||abs((float)$v)>=1e17)throw new InvalidArgumentException('Isi angka yang valid pada '.$col.$r.' tabel MTM.');else $v=(float)$v;$out[]=['metric_code'=>$prefix.'_'.$gb,'value_type'=>$type,'month_number'=>0,'amount'=>$v];}}
 return $out;
}
function fillMtmGbFullYear(\PhpOffice\PhpSpreadsheet\Spreadsheet $book,array $rows): void {
 $s=$book->getSheetByName('MTM');if(!$s||!preg_match('/^Y(20\d{2})$/D',(string)$s->getCell('A28')->getValue(),$year))return;
 foreach($rows as $r){if(!preg_match('/^(GBFY|GBYTD)_([1-6])$/D',$r['metric_code']??'',$m))continue;$columns=mtmGbColumns((int)$year[1])[$m[1]]??[];$col=array_search($r['value_type'],$columns,true);if($col!==false&&$r['amount']!==null)$s->setCellValue($col.((int)$m[2]+29),(float)$r['amount']);}
}
/** Comparison tables belong only to the report; each side reads its own year's store. */
function fillMtmReportGbTables(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $s,string $period,array $previous,array $current): void {
 $year=(int)substr($period,0,4);drawMtmGbTable($s,$year-1,$period,0,true);drawMtmGbTable($s,$year,$period,6,$year===2025);
 foreach([[$previous,0,true],[$current,6,$year===2025]] as [$rows,$offset,$fy])foreach($rows as $r){if(!preg_match('/^(GBFY|GBYTD)_([1-6])$/D',$r['metric_code']??'',$m)||$r['amount']===null)continue;
  $map=$fy?['IDR'=>2,'EXCL'=>2,'QTY'=>3,'BUDGET'=>4]:['EXCL'=>2,'QTY'=>3,'INCL'=>4,'BUDGET'=>5];$col=$map[$r['value_type']]??null;if($col!==null)$s->setCellValue([ $offset+$col,29+(int)$m[2]],(float)$r['amount']);
 }
}
function assertMtmGbJanuary(string $period,array $before,array $after): void {
 if(substr($period,5,2)==='01')return;
 $values=static function($rows){$out=[];foreach($rows as $r)if(preg_match('/^(GBFY|GBYTD)_[1-6]$/D',$r['metric_code']??''))$out[$r['metric_code'].':'.$r['value_type']]=$r['amount'];return $out;};$old=$values($before);$new=$values($after);
 foreach(array_unique(array_merge(array_keys($old),array_keys($new))) as $key){$a=$old[$key]??null;$b=$new[$key]??null;if(($a===null)!==($b===null)||($a!==null&&abs((float)$a-(float)$b)>0.000001))throw new InvalidArgumentException('UPLOAD DITOLAK! Tabel FY dan YTD MTM hanya dapat diubah pada periode Januari. Unduh template periode Januari untuk mengubah data.');}
}
function loadMtmGbFullYear(mysqli $db,string $period): array {
 require_once __DIR__.'/mtm_store.php';
 return mtmStoreRows($db,substr($period,0,4).'-01',$period);
}
