<?php
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/cost_saving_input.php';
function costAssert($ok,$message){if(!$ok)throw new RuntimeException($message);}
class CostDummyDb extends mysqli {
 public array $rows=[];public function __construct(){}
 public function prepare(string $sql):mysqli_stmt|false{costAssert(str_starts_with($sql,'SELECT ')&&str_contains($sql,'report_period<=?'),'Read-only latest earlier query');return new CostDummyStatement($this->rows);}
}
class CostDummyStatement extends mysqli_stmt {
 private $period;public function __construct(private array $rows){}
 public function bind_param(string $types,&...$vars):bool{$this->period=&$vars[0];return true;}
 public function execute(?array $params=null):bool{return true;}
 public function get_result():mysqli_result|false{$rows=array_filter($this->rows,fn($r)=>$r['report_period']<=$this->period);krsort($rows);return new CostDummyResult($rows?reset($rows):null);}
 public function close():true{return true;}
}
class CostDummyResult extends mysqli_result {public function __construct(private ?array $row){}public function fetch_assoc():array|null|false{return $this->row;}}
$path=tempnam('/tmp','dummy-cost-');
try{
 $raw=buildCostSaving('2026-01',[3=>[100,50],4=>[200,100]],true);$s=$raw->getSheet(0);
 costAssert($s->getStyle('B3')->getProtection()->getLocked()==='unprotected','Inputs editable');costAssert($s->getStyle('D3')->getProtection()->getLocked()!=='unprotected','Formulas locked');
 (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($raw))->save($path);$bytes=file_get_contents($path);$data=readCostSaving($bytes,'2026-01');costAssert($data[3]===[100.0,50.0],'Round trip numeric inputs');
 try{readCostSaving($bytes,'2026-02');throw new RuntimeException('Wrong period accepted');}catch(InvalidArgumentException $expected){}
 $s->setCellValue('D3','=999');(new PhpOffice\PhpSpreadsheet\Writer\Xlsx($raw))->save($path);$canonical=buildCostSaving('2026-01',readCostSaving(file_get_contents($path),'2026-01'));costAssert($canonical->getSheet(0)->getCell('D3')->getCalculatedValue()===.5,'Canonical formulas ignore edits');
 $db=new CostDummyDb();$db->rows=['2026-01'=>['report_period'=>'2026-01','filename'=>'dummy.xlsx','base64'=>base64_encode($bytes)]];
 $report=loadCostSavingReport($db,'2026-03',$source);costAssert($source['period']==='2026-01'&&$source['is_fallback'],'March uses January');costAssert($report->getSheet(0)->getCell('A1')->getValue()==='COST SAVING YTD JAN 2026','Source caption');
 costAssert($report->getSheet(0)->getCell('C10')->getCalculatedValue()==150,'Actual total');costAssert(abs($report->getSheet(0)->getCell('E3')->getCalculatedValue()-1/3)<1e-8,'Contribution formula');
 (new PhpOffice\PhpSpreadsheet\Writer\Ods($report))->save('/tmp/dummy-cost-source.ods');
 loadCostSavingReport($db,'2025-12',$missing);costAssert(!$missing['has_upload'],'Future uploads excluded');loadCostSavingReport($db,'2026-01',$exact);costAssert(!$exact['is_fallback'],'Exact upload wins');
 $empty=buildCostSaving('2026-03',[],true);(new PhpOffice\PhpSpreadsheet\Writer\Xlsx($empty))->save($path);try{readCostSaving(file_get_contents($path),'2026-03');throw new RuntimeException('Empty upload accepted');}catch(InvalidArgumentException $expected){}
 echo "PASS COST SAVING: dummy template, input protection, canonical formulas, totals, percentages, exact/fallback/future periods and blank uploads; no live DB.\n";
}finally{@unlink($path);}
