<?php
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/complaint_input.php';
function priorComplaintCheck($ok,$message){if(!$ok)throw new RuntimeException($message);}
class PriorComplaintDb extends mysqli {
 public function __construct(public array $records){}
 public function prepare(string $sql):mysqli_stmt|false{if(!str_starts_with($sql,'SELECT '))throw new RuntimeException('Read-only dummy');return new PriorComplaintStmt($this->records);}
}
class PriorComplaintStmt extends mysqli_stmt {
 private $start,$end;public function __construct(private array $records){}
 public function bind_param(string $types,&...$args):bool{$this->start=&$args[0];$this->end=&$args[1];return true;}
 public function execute(?array $params=null):bool{return true;}
 public function get_result():mysqli_result|false{$rows=array_filter($this->records,fn($r)=>$r['report_period']>=$this->start&&$r['report_period']<=$this->end);usort($rows,fn($a,$b)=>strcmp($b['report_period'],$a['report_period']));return new PriorComplaintResult($rows[0]??null);}
 public function close():true{return true;}
}
class PriorComplaintResult extends mysqli_result {public function __construct(private ?array $record){}public function fetch_assoc():array|null|false{return $this->record;}}
function priorComplaintRecord($book,$period):array {
 $path=tempnam('/tmp','dummy-complaint-history-');try{(new PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path);return ['report_period'=>$period,'base64'=>base64_encode(file_get_contents($path))];}finally{@unlink($path);}
}
$prior=buildComplaintInput('2025-12');$p=$prior->getSheet(0);
foreach(['D9'=>2,'D12'=>3,'M9'=>4,'M12'=>5,'N9'=>6,'N12'=>7,'O9'=>8,'O12'=>9,'M28'=>2] as $cell=>$value)$p->setCellValue($cell,$value);
$p->setCellValue('B44','Dummy Farmasi 2025 October')->setCellValue('B57','Dummy Food 2025 October');
$priorRecord=priorComplaintRecord($prior,'2025-12');
$current=buildComplaintInput('2026-10');$c=$current->getSheet(0);$c->setCellValue('M5',10)->setCellValue('M10',20)->setCellValue('M28',3)->setCellValue('B44','Dummy Farmasi 2026 October');
$currentRecord=priorComplaintRecord($current,'2026-10');$db=new PriorComplaintDb([$priorRecord,$currentRecord]);
$report=loadComplaintReport($db,'2026-10');$s=$report->getSheet(0);
priorComplaintCheck($s->getCell('A15')->getValue()==='COMPLAINT 2025'&&$s->getRowDimension(17)->getVisible(),'2025 comparison table visible');
foreach(['D17'=>2,'D18'=>3,'M17'=>4,'M18'=>5,'N17'=>6,'N18'=>7,'O17'=>8,'O18'=>9,'M29'=>2] as $cell=>$expected)priorComplaintCheck($s->getCell($cell)->getValue()==$expected,'Prior year monthly value '.$cell);
foreach(['B17'=>6,'B18'=>8,'B19'=>14,'P17'=>20,'P18'=>24,'P19'=>44] as $cell=>$expected)priorComplaintCheck($s->getCell($cell)->getCalculatedValue()==$expected,'Prior YTD/full-year '.$cell);
priorComplaintCheck($s->getCell('M9')->getCalculatedValue()==10&&$s->getCell('M12')->getCalculatedValue()==20&&$s->getCell('M28')->getValue()==3,'Current year data preserved');
priorComplaintCheck($s->getComment('M17')->getText()->getPlainText()==='Dummy Farmasi 2025 October'&&$s->getComment('M18')->getText()->getPlainText()==='Dummy Food 2025 October','Historical group comments');
priorComplaintCheck($s->getComment('M9')->getText()->getPlainText()==='Dummy Farmasi 2026 October','Current comment preserved');
(new PhpOffice\PhpSpreadsheet\Writer\Ods($report))->save('/tmp/dummy-complaint-prior-year.ods');
$again=PhpOffice\PhpSpreadsheet\IOFactory::load('/tmp/dummy-complaint-prior-year.ods')->getSheet(0);priorComplaintCheck($again->getCell('P19')->getCalculatedValue()==44&&$again->getComment('M18')->getText()->getPlainText()==='Dummy Food 2025 October','ODS values/comments retained');
$onlyPrior=loadComplaintReport(new PriorComplaintDb([$priorRecord]),'2026-10')->getSheet(0);priorComplaintCheck($onlyPrior->getCell('B19')->getCalculatedValue()==14,'Prior year available even without current-year upload');
// Latest earlier-year upload may be later than the selected comparison month.
$jan=loadComplaintReport($db,'2026-01')->getSheet(0);priorComplaintCheck($jan->getCell('B19')->getCalculatedValue()==5&&$jan->getCell('P19')->getCalculatedValue()==44,'January YTD and full-year comparison remain distinct');
$withoutPrior=loadComplaintReport(new PriorComplaintDb([$currentRecord]),'2026-10')->getSheet(0);priorComplaintCheck($withoutPrior->getCell('M17')->getValue()===null,'Missing prior data stays empty');
echo "PASS complaint prior-year uploads populate comparison months, YTD/full-year totals, comments and accident; current-year data retained. ODS roundtrip; mock DB only.\n";
