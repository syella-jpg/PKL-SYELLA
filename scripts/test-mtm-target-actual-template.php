<?php
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../includes/report_input_templates.php';
require __DIR__.'/../includes/mtm_template_history.php';
require __DIR__.'/../includes/mtm_workbook.php';
require __DIR__.'/../includes/raw_template_protection.php';
function mtCheck($v,$message){if(!$v)throw new RuntimeException($message);}
$period='2026-11';$book=buildReportInputTemplate('MTM',$period);$sheet=$book->getSheetByName('MTM');
foreach([6=>'TARGET',7=>'AKTUAL',9=>'TARGET',10=>'AKTUAL',12=>'TARGET',13=>'AKTUAL'] as $row=>$label)mtCheck($sheet->getCell('B'.$row)->getValue()===$label,'Two-row metric layout');
foreach($sheet->getCellCollection()->getCoordinates() as $address){$v=$sheet->getCell($address)->getValue();if(is_string($v))mtCheck(!str_contains($v,'TARGET ROLLING')&&!str_contains($v,'TARGET AWAL'),'Old headings removed');}
try{parseMtmWorkbook($book);throw new RuntimeException('Empty workbook accepted');}catch(InvalidArgumentException $expected){}
$history=[];foreach(['EXISTING','NEW_PRODUCT'] as $i=>$metric)foreach(['TARGET','ROLLING','ACTUAL'] as $j=>$type)for($m=1;$m<=12;$m++)$history[]=['report_period'=>'2026-10','metric_code'=>$metric,'value_type'=>$type,'month_number'=>$m,'amount'=>$type==='ROLLING'?9999:($type==='ACTUAL'&&$m===12?null:(($i+1)*100+$j*10+$m))];
fillMtmTemplateHistory($book,$period,$history);$book->getCalculationEngine()->clearCalculationCache();
mtCheck($sheet->getCell('C9')->getValue()===101.0,'Initial target preserved');mtCheck($sheet->getCell('C12')->getValue()===201.0,'New product target preserved');mtCheck($sheet->getCell('C10')->getValue()===121.0,'Actual retained');mtCheck($sheet->getCell('C6')->getCalculatedValue()===302.0,'Revenue target sum');mtCheck($sheet->getCell('C7')->getCalculatedValue()===342.0,'Revenue actual sum');mtCheck($sheet->getCell('N13')->getValue()===null,'Blank preserved');
$data=parseMtmWorkbook($book);foreach($data as $types)mtCheck(array_keys($types)===['TARGET','ACTUAL'],'Only two input types');
assertMtmRollingPeriod($period,$history,$data,true);
$legacy=new \PhpOffice\PhpSpreadsheet\Spreadsheet();$old=$legacy->getActiveSheet();$old->setCellValue('A4','INCREASE REVENUE');$old->fromArray([['Indikator','Jenis','JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES']],null,'A5');foreach([6=>'Revenue (Rp)',10=>'Revenue Existing (Rp)',14=>'Revenue New Product (Rp)'] as $r=>$label){$old->setCellValue('A'.$r,$label);foreach(['TARGET AWAL','TARGET ROLLING','AKTUAL'] as $i=>$type){$old->setCellValue('B'.($r+$i),$type);$old->setCellValue('C'.($r+$i),$r+$i);}}
$parsed=parseMtmWorkbook($legacy);mtCheck($parsed['EXISTING']['ROLLING'][1]===11.0&&$parsed['EXISTING']['ACTUAL'][1]===12.0,'Legacy three-row upload remains supported');
foreach(['01','06','11','12'] as $month){$b=buildReportInputTemplate('MTM','2026-'.$month);protectRawTemplate($b,'2026-'.$month,'MTM');$s=$b->getSheetByName('MTM');foreach(range(1,12) as $m){$col=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($m+2);foreach([9,12] as $r)mtCheck($s->getStyle($col.$r)->getProtection()->getLocked()===($month==='01'?'unprotected':'protected'),'Target lock');foreach([10,13] as $r)mtCheck($s->getStyle($col.$r)->getProtection()->getLocked()===($m>=(int)$month?'unprotected':'protected'),'Actual lock');foreach([6,7] as $r)mtCheck($s->getStyle($col.$r)->getProtection()->getLocked()==='protected','Derived Revenue protected');}mtCheck($s->getCell('A28')->getValue()==='Y2026','GB table stays in place');$b->disconnectWorksheets();}
foreach(['Xlsx','Ods'] as $format){$p=tempnam('/tmp','mtm-two-row-');try{$w=\PhpOffice\PhpSpreadsheet\IOFactory::createWriter($book,$format);$w->save($p);$loaded=\PhpOffice\PhpSpreadsheet\IOFactory::load($p);validateReportInputTemplate($loaded,'MTM',$period);mtCheck(parseMtmWorkbook($loaded)===$data,$format.' upload roundtrip');$loaded->disconnectWorksheets();}finally{unlink($p);}}
echo "PASS TARGET/AKTUAL MTM layout, history values, automatic sums, empty rejection, legacy uploads, selected-period protection, GB positions and XLSX/ODS roundtrip. Synthetic data only.\n";
