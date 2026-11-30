<?php
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/branch_availability.php';require __DIR__.'/../includes/upload_file_locks.php';
function branchCheck($ok,$message){if(!$ok)throw new RuntimeException($message);}
branchCheck(in_array('BRANCH AVAILABILITY',uploadFileCatalog(),true),'Upload catalog');
branchCheck(uploadEndpointScope('branch_availability_input_api',['period'=>'2026-09'])===['BRANCH AVAILABILITY','2026-09'],'Upload locks apply');
$raw=buildBranchAvailability('2026-09',[],[],true);$s=$raw->getSheetByName('BRANCH INPUT');
branchCheck($s->getCell('C2')->getValue()==='AUG 2026'&&$s->getCell('D2')->getValue()==='SEP 2026'&&$s->getCell('G2')->getValue()==='AUG 2026'&&$s->getCell('H2')->getValue()==='SEP 2026','Previous and selected months');
foreach(branchAvailabilityRows() as $r)foreach([3,7,11] as $c){$s->setCellValue([$c,$r],.5);$s->setCellValue([$c+1,$r],.6);$s->setCellValue([$c+2,$r],1.2);}
$path=tempnam(sys_get_temp_dir(),'dummy-branch-');
try{
 (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($raw))->save($path);$data=readBranchAvailability(file_get_contents($path),'2026-09');
 branchCheck(count(array_filter(array_keys($data),'is_int'))===16&&$data[4][0]===.6,'All groups and totals parse');
 $pasted=branchAvailabilityReportFromBytes(file_get_contents($path),'2026-09');$copy=$pasted->getSheetByName('BRANCH AVAILABILITY');
 branchCheck($pasted->getSheetNames()===['BRANCH AVAILABILITY'],'Only raw source table exported');
 branchCheck($copy->getCell('C4')->getValue()===.5&&$copy->getCell('D4')->getValue()===.6,'Both raw months pasted without substitution');
 foreach($s->getCoordinates() as $address){branchCheck($copy->getCell($address)->getValue()===$s->getCell($address)->getValue(),'Raw cell/formula preserved: '.$address);branchCheck($copy->getStyle($address)->getNumberFormat()->getFormatCode()===$s->getStyle($address)->getNumberFormat()->getFormatCode(),'Raw number format preserved: '.$address);}
 branchCheck($copy->getMergeCells()===$s->getMergeCells(),'Raw table merges preserved');

 $bad=false;try{readBranchAvailability(file_get_contents($path),'2026-10');}catch(InvalidArgumentException $e){$bad=true;}branchCheck($bad,'Wrong period rejected');
 branchCheck($data['_previous'][4][0]===.5,'Previous-month inputs retained separately');
 branchCheck($s->getStyle('F4')->getProtection()->getLocked()==='inherit','Growth cells remain protected by default');
 $previous=$data;unset($previous['_previous']);foreach($previous as &$row)foreach([0,2,4] as $i)$row[$i]=.5;unset($row);
 $report=buildBranchAvailability('2026-09',$data,$previous);$s=$report->getSheetByName('BRANCH AVAILABILITY');
 foreach(['F4','J11','N20'] as $cell)branchCheck(abs($s->getCell($cell)->getCalculatedValue()-.2)<.000001,'Growth formula');
 branchCheck($s->getCell('B3')->getValue()==='NON PARETO'&&$s->getCell('B12')->getValue()==='PARETO','Two sections');
 branchCheck($s->getStyle('N20')->getNumberFormat()->getFormatCode()==='0.00%','Growth percentage');
 $jan=buildBranchAvailability('2027-01');branchCheck($jan->getSheet(0)->getCell('C2')->getValue()==='DEC 2026','Previous year boundary');
 (new PhpOffice\PhpSpreadsheet\Writer\Ods($report))->save('/tmp/dummy-branch-availability.ods');
 $full=buildBranchAvailability('2026-09',[],[],true);$all=$full->getSheetByName('BRANCH INPUT');
 foreach(branchAvailabilityRows() as $r)foreach([3,4,5,7,8,9,11,12,13] as $c)$all->setCellValue([$c,$r],($r*100+$c)/10000);
 foreach(['Xlsx','Ods'] as $format){
  $writer='PhpOffice\\PhpSpreadsheet\\Writer\\'.$format;(new $writer($full))->save($path);
  $copy=branchAvailabilityReportFromBytes(file_get_contents($path),'2026-09')->getSheetByName('BRANCH AVAILABILITY');
  foreach(branchAvailabilityRows() as $r)foreach([3,4,5,7,8,9,11,12,13] as $c)branchCheck($copy->getCell([$c,$r])->getValue()===$all->getCell([$c,$r])->getValue(),'All 144 input cells preserved for '.$format);
 }
 $full=buildBranchAvailability('2026-09',[],[],true);$all=$full->getSheetByName('BRANCH INPUT');
 foreach(branchAvailabilityRows() as $r)foreach([3,4,5,7,8,9,11,12,13] as $c)$all->setCellValue([$c,$r],($r*100+$c)/10000);
 // Older/resaved templates may lack the hidden version flag while retaining the two-month headers.
 foreach([null,'1','2'] as $version){
  $full->getSheetByName('_TEMPLATE')->setCellValue('A3',$version);
  (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($full))->save($path);
  $parsed=readBranchAvailability(file_get_contents($path),'2026-09');
  branchCheck($parsed[4][0]===$all->getCell('D4')->getValue()&&$parsed[4][1]===$all->getCell('E4')->getValue(),'Visible current-month and Index mapping is authoritative');
  $copied=branchAvailabilityReportFromBytes(file_get_contents($path),'2026-09')->getSheetByName('BRANCH AVAILABILITY');
  foreach(branchAvailabilityRows() as $r)foreach([3,4,5,7,8,9,11,12,13] as $c)branchCheck($copied->getCell([$c,$r])->getValue()===$all->getCell([$c,$r])->getValue(),'Do not rebuild or truncate raw cells when version metadata is missing/stale');
 }
 foreach(branchAvailabilityRows() as $r)foreach([3,7,11] as $c){
  $all->setCellValue([$c,$r],.5);$all->setCellValue([$c+1,$r],'='.branchAddress($c,$r).'*1.2');
  $all->setCellValue([$c+2,$r],'=ROUND('.branchAddress($c+1,$r).'/'.branchAddress($c,$r).',2)');
 }
 (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($full))->save($path);$parsed=readBranchAvailability(file_get_contents($path),'2026-09');
 branchCheck(abs($parsed[4][0]-.6)<.000001&&abs($parsed[4][1]-1.2)<.000001,'Current-month and Index formulas read correctly');
 $formulaCopy=branchAvailabilityReportFromBytes(file_get_contents($path),'2026-09')->getSheetByName('BRANCH AVAILABILITY');
 branchCheck($formulaCopy->getCell('D4')->getValue()==='=C4*1.2'&&$formulaCopy->getCell('E4')->getValue()==='=ROUND(D4/C4,2)','Raw input formulas preserved');

 echo "PASS branch template per period, groups/totals, parsing, period rejection, growth, percent format, January and upload locks. Dummy data; no DB.\n";
}finally{@unlink($path);}
