<?php
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/complaint_input.php';
function complaintAssert($condition,$message){if(!$condition)throw new RuntimeException($message);}
class ComplaintDummyDb extends mysqli {
 public function __construct(public array $record){}
 public function prepare(string $query):mysqli_stmt|false {if(!str_starts_with($query,'SELECT '))throw new RuntimeException('No writes allowed');return new ComplaintDummyStatement($this->record);}
}
class ComplaintDummyStatement extends mysqli_stmt {
 private $start,$end;public function __construct(private array $record){}
 public function bind_param(string $types,&...$args):bool{$this->start=&$args[0];$this->end=&$args[1];return true;}
 public function execute(?array $params=null):bool{return true;}
 public function get_result():mysqli_result|false{return new ComplaintDummyResult($this->record['report_period']>=$this->start&&$this->record['report_period']<=$this->end?$this->record:null);}
 public function close():true{return true;}
}
class ComplaintDummyResult extends mysqli_result {public function __construct(private ?array $record){}public function fetch_assoc():array|null|false{return $this->record;}}
$book=buildComplaintInput('2026-10');$s=$book->getSheet(0);
foreach([5,6,7,8,9,10,11,12,13] as $r)complaintAssert(in_array($s->getCell('Q'.$r)->getCalculatedValue(),[null,''],true),'Default targets including totals are blank');
complaintAssert($s->getCell('B1')->getValue()==='OCT','Period header');
foreach([15,16,17,18,19,29] as $r)complaintAssert(!$s->getRowDimension($r)->getVisible(),'Previous-year rows hidden in raw template');
complaintAssert($s->getRowDimension(28)->getVisible(),'Selected-year accident row visible');
complaintAssert($s->getStyle('M5')->getProtection()->getLocked()==='unprotected','Selected month editable');
complaintAssert(in_array('B44:Q44',$s->getMergeCells(),true)&&in_array('B57:Q57',$s->getMergeCells(),true),'Wide current-month writing fields for both groups');
complaintAssert($s->getStyle('B44')->getProtection()->getLocked()==='unprotected'&&$s->getStyle('B57')->getProtection()->getLocked()==='unprotected','Current-month details unlocked for both groups');
complaintAssert($s->getStyle('B43')->getProtection()->getLocked()==='protected'&&$s->getStyle('B56')->getProtection()->getLocked()==='protected','Previous-month details remain locked for both groups');
complaintAssert($s->getStyle('L5')->getProtection()->getLocked()==='protected','Previous month locked');
$s->setCellValue('M5',2)->setCellValue('M10',3)->setCellValue('M28',1);
$s->setCellValue('B44',"Dummy farmasi\nBaris kedua & <catatan>")->setCellValue('C44','Tambahan dummy');$s->setCellValue('B57','Dummy food');
// Attempts to modify locked months, targets and formulas are ignored on the server.
$s->setCellValue('L5',999)->setCellValue('Q5',999)->setCellValue('M9',999);
$path=tempnam('/tmp','dummy-complaint-');
try{
 (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path);
 $canonical=canonicalComplaintInput(file_get_contents($path),'2026-10');$cs=$canonical->getSheet(0);
 complaintAssert($cs->getCell('M5')->getValue()===2.0&&$cs->getCell('M10')->getValue()===3.0,'Selected month counts accepted');
 complaintAssert($cs->getCell('L5')->getValue()===null&&$cs->getCell('Q5')->getValue()!==999,'Locked edits ignored');
 complaintAssert($cs->getCell('M9')->getCalculatedValue()==2,'Summary formula canonical');
 complaintComments($cs);
 complaintAssert($cs->getComment('M9')->getText()->getPlainText()==="Dummy farmasi\nBaris kedua & <catatan>\nTambahan dummy",'Farmasi comment at October');
 complaintAssert($cs->getComment('M12')->getText()->getPlainText()==='Dummy food','Food comment at October');
 complaintAssert(!isset($cs->getComments()['L9']),'Empty details skipped');
 complaintComments($cs);complaintAssert(substr_count($cs->getComment('M12')->getText()->getPlainText(),'Dummy food')===1,'Comment generation idempotent');
 $snapshot=tempnam('/tmp','dummy-complaint-store-');
 try{(new PhpOffice\PhpSpreadsheet\Writer\Xlsx($canonical))->save($snapshot);$db=new ComplaintDummyDb(['report_period'=>'2026-10','base64'=>base64_encode(file_get_contents($snapshot))]);
  $rawNext=buildComplaintInput('2026-11',$db);complaintAssert($rawNext->getSheet(0)->getComment('M12')->getText()->getPlainText()==='Dummy food','Previous-month FOOD comment also present in next raw template');
  $nov=loadComplaintReport($db,'2026-11');$ns=$nov->getSheet(0);
  foreach([15,16,17,18,19,29] as $r)complaintAssert($ns->getRowDimension($r)->getVisible(),'Previous-year comparison remains visible in report');
  complaintAssert($ns->getCell('B1')->getValue()==='NOV'&&(float)$ns->getCell('M5')->getValue()===2.0&&$ns->getCell('N5')->getValue()===null,'History retained, new month empty');
  complaintAssert($ns->getComment('M12')->getText()->getPlainText()==='Dummy food'&&!isset($ns->getComments()['N12']),'History comments retain correct month');
  $jan=loadComplaintReport($db,'2027-01');complaintAssert($jan->getSheet(0)->getCell('M5')->getValue()===null,'Never copy history across years');
 }finally{@unlink($snapshot);}
 $canonical->removeSheetByIndex(1);$cs->getProtection()->setSheet(false);
 (new PhpOffice\PhpSpreadsheet\Writer\Ods($canonical))->save('/tmp/dummy-complaint-report.ods');
 $again=PhpOffice\PhpSpreadsheet\IOFactory::load('/tmp/dummy-complaint-report.ods');
 complaintAssert($again->getSheet(0)->getComment('M9')->getText()->getPlainText()==="Dummy farmasi\nBaris kedua & <catatan>\nTambahan dummy",'Comments survive ODS');
 // Regression: upload January FOOD details, then download February's raw template.
 $janRaw=buildComplaintInput('2026-01');$janRaw->getSheet(0)->setCellValue('B48','Dummy FOOD Januari');
 (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($janRaw))->save($path);
 $janSaved=canonicalComplaintInput(file_get_contents($path),'2026-01');
 (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($janSaved))->save($path);
 $janDb=new ComplaintDummyDb(['report_period'=>'2026-01','base64'=>base64_encode(file_get_contents($path))]);
 $febRaw=buildComplaintInput('2026-02',$janDb);
 complaintAssert($febRaw->getSheet(0)->getComment('D12')->getText()->getPlainText()==='Dummy FOOD Januari','January FOOD comment retained on February raw download');
 complaintAssert(!isset($febRaw->getSheet(0)->getComments()['E12']),'No empty February comment');
 (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($febRaw))->save($path);
 $febAgain=PhpOffice\PhpSpreadsheet\IOFactory::load($path);
 complaintAssert($febAgain->getSheet(0)->getComment('D12')->getText()->getPlainText()==='Dummy FOOD Januari','January comment survives raw XLSX download');
 $febRaw->getSheet(0)->setCellValue('B49','Dummy FOOD Februari');
 (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($febRaw))->save($path);
 $febSaved=canonicalComplaintInput(file_get_contents($path),'2026-02',$janDb);
 complaintAssert($febSaved->getSheet(0)->getComment('D12')->getText()->getPlainText()==='Dummy FOOD Januari'&&$febSaved->getSheet(0)->getComment('E12')->getText()->getPlainText()==='Dummy FOOD Februari','February upload keeps January and adds February comment');
 $bad=false;try{canonicalComplaintInput(file_get_contents($path),'2026-09');}catch(InvalidArgumentException $e){$bad=true;}complaintAssert($bad,'Mismatched period rejected');
 $newYear=buildComplaintInput('2027-01');complaintAssert($newYear->getSheet(0)->getCell('A3')->getValue()==='COMPLAINT 2027'&&$newYear->getSheet(0)->getCell('A15')->getValue()==='COMPLAINT 2026','Years follow period');
 complaintAssert($newYear->getSheet(0)->getStyle('Q5')->getProtection()->getLocked()==='unprotected','January target editable');
 echo "PASS dummy COMPLAINT: period, protected inputs, canonical totals, monthly Farmasi/Food comments, empty skipped, ODS roundtrip, year boundary. No database.\n";
}finally{@unlink($path);}
