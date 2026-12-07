<?php
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../includes/mnj_input_template.php';
require __DIR__.'/../includes/raw_native_period.php';
function mnjCheck($ok,$message){if(!$ok)throw new RuntimeException($message);}
function mnjReject($fn){try{$fn();}catch(InvalidArgumentException $e){return;}throw new RuntimeException('Locked changes accepted');}
$b=buildMnjInputTemplate('2026-11');$s=$b->getSheetByName('MNJ');
foreach([13=>[5,9],14=>[6,10],15=>[7,11]] as $cost=>[$dcm,$rev]){$s->setCellValue('N'.$dcm,100);$s->setCellValue('N'.$rev,70);mnjCheck($s->getCell('N'.$cost)->getCalculatedValue()==-30,'Revenue minus DCM');$s->setCellValue('O'.$dcm,70);$s->setCellValue('O'.$rev,100);mnjCheck($s->getCell('O'.$cost)->getCalculatedValue()==30,'Revenue minus DCM positive cost');}
mnjCheck($s->getCell('D15')->getCalculatedValue()==='','Blank actual remains blank');
protectRawTemplate($b,'2026-11','MNJ');
foreach(['N6','N10','O6','O10','N7','N11'] as $a)mnjCheck($s->getStyle($a)->getProtection()->getLocked()==='unprotected',$a.' editable');
foreach(['M6','M10','M7','N5','N9','N13','N14','N15','C6','P6'] as $a)mnjCheck($s->getStyle($a)->getProtection()->getLocked()==='protected',$a.' protected');
$old=base64_decode(encodeMnjInput($b));$s->setCellValue('N6',120);$new=base64_decode(encodeMnjInput($b));assertRawNativePeriod('2026-11',$old,$new);
$s->setCellValue('M6',5);mnjReject(fn()=>assertRawNativePeriod('2026-11',$old,base64_decode(encodeMnjInput($b))));$s->setCellValue('M6',null);
$s->setCellValue('N5',130);mnjReject(fn()=>assertRawNativePeriod('2026-11',$old,base64_decode(encodeMnjInput($b))));$s->setCellValue('N5',100);
$s->setCellValue('N15',999);$normalized=readMnjInput(encodeMnjInput($b),'2026-11');mnjCheck($normalized->getSheetByName('MNJ')->getCell('N15')->isFormula(),'Derived cost restored on upload');mnjCheck($normalized->getSheetByName('MNJ')->getCell('N15')->getCalculatedValue()==-30,'Derived actual cost recomputed');
$jan=buildMnjInputTemplate('2027-01');protectRawTemplate($jan,'2027-01','MNJ');mnjCheck($jan->getSheetByName('MNJ')->getStyle('D5')->getProtection()->getLocked()==='unprotected','January targets editable');mnjCheck($jan->getSheetByName('MNJ')->getStyle('D13')->getProtection()->getLocked()==='protected','January derived cost protected');
echo "PASS MNJ rolling current/future edits, locked past/initial targets, calculated costs, signed/blank values and upload normalization. Synthetic data only.\n";
