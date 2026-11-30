<?php
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/doi_input.php';
function doiCheck($ok,$message){if(!$ok)throw new RuntimeException($message);}
foreach(['2026-09'=>['AUG 2026','SEP 2026'],'2027-01'=>['DEC 2026','JAN 2027']] as $period=>$headers){
 $b=buildDoiReport($period);$s=$b->getSheetByName('DOI');
 doiCheck($s->getCell('C1')->getValue()===$headers[0]&&$s->getCell('E1')->getValue()===$headers[1],'Period headers');
 foreach(['G4'=>'=E4/C4-1','I13'=>'=F13/C13-1','G25'=>'=F25/D25-1','H25'=>'=F25/E25-1'] as $cell=>$formula)doiCheck($s->getCell($cell)->getValue()===$formula,'Supplied growth formulas preserved');
 doiCheck($s->getCell('C25')->getValue()==='69 – 75','Supplied STD');
 doiCheck($s->getCell('A2')->getValue()===null&&$s->getCell('B2')->getValue()===null,'Remove tpj/tj text');
 foreach(['I1','K8','I22','K32'] as $cell)doiCheck($s->getStyle($cell)->getFill()->getFillType()==='none','Outside tables has no fill');
 foreach(['G4','H8','I13','K20','G25','H32'] as $address)doiCheck($s->getStyle($address)->getNumberFormat()->getFormatCode()==='0.00%','All DOI growth columns are percentages');
 foreach(['B4','H8','C13','K20','C25','H32'] as $address)foreach(['getTop','getBottom','getLeft','getRight'] as $edge)doiCheck($s->getStyle($address)->getBorders()->$edge()->getBorderStyle()==='thin','DOI body and outer borders');
 $raw=buildDoiInput($period);$input=$raw->getSheetByName('DOI INPUT');
 doiCheck($input->getCell('C1')->getValue()===$headers[1]&&$input->getCell('C10')->getValue()===$headers[1],'Raw only selected period');
 doiCheck($input->getCell('C4')->getValue()===null,'Empty initial input');
 $input->setCellValue('C4',15);$input->setCellValue('D4',120);$input->setCellValue('C13',4);$input->setCellValue('D13',5);$input->setCellValue('E13',9);$input->setCellValue('D25',50);$input->setCellValue('E25',60);$input->setCellValue('F25',70);
 $path=tempnam(sys_get_temp_dir(),'dummy-doi-');
 try{
  (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($raw))->save($path);$data=readDoiInput(file_get_contents($path),$period);
  doiCheck($data['rm'][4]===[15.0,120.0],'Raw numeric parsing');
  $previous=['rm'=>[4=>[10,100]],'fg'=>[13=>[2,3,5]]];$report=buildDoiReport($period,$data,$previous);$sheet=$report->getSheetByName('DOI');
  doiCheck(abs($sheet->getCell('G4')->getCalculatedValue()-.5)<.000001,'Month-over-month growth');
  doiCheck(abs($sheet->getCell('G25')->getCalculatedValue()-.4)<.000001,'FY comparison growth');
  doiCheck($sheet->getCell('F13')->getValue()===4.0,'FG data routing');
  $rejected=false;try{readDoiInput(file_get_contents($path),'2028-05');}catch(InvalidArgumentException $e){$rejected=true;}doiCheck($rejected,'Reject different-period upload');
  (new PhpOffice\PhpSpreadsheet\Writer\Ods($report))->save($path);$zip=new ZipArchive();doiCheck($zip->open($path)===true,'ODS readable');$xml=$zip->getFromName('content.xml');$zip->close();doiCheck(strpos($xml,'table:name="DOI"')!==false,'Sheet renamed DOI');
 }finally{@unlink($path);}
}
echo "PASS DOI source layout/formulas, per-period raw template, synthetic inputs, monthly/FY growth, wrong-period rejection and ODS export. No DB or original file modifications.\n";
