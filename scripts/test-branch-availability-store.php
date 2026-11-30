<?php
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/branch_availability.php';
class BranchStoreDummyDb extends mysqli {
 public array $tables=[],$queries=[];public function __construct(){}
 public function prepare(string $sql):mysqli_stmt|false{
  if(!str_starts_with($sql,'SELECT '))throw new RuntimeException('Unexpected mutation');$this->queries[]=$sql;
  preg_match('/FROM `([^`]+)`/',$sql,$m);if(!array_key_exists($m[1],$this->tables))throw new mysqli_sql_exception('Missing dummy table',1146);
  return new BranchStoreDummyStatement($this->tables[$m[1]],str_contains($sql,'report_period<?'));
 }
}
class BranchStoreDummyStatement extends mysqli_stmt {
 private $period;public function __construct(private array $rows,private bool $earlier=false){}
 public function bind_param(string $types,&...$vars):bool{$this->period=&$vars[0];return true;}
 public function execute(?array $params=null):bool{return true;}
 public function get_result():mysqli_result|false{if(!$this->earlier)return new BranchStoreDummyResult($this->rows[$this->period]??null);$rows=array_filter($this->rows,fn($r)=>$r['report_period']<$this->period);krsort($rows);return new BranchStoreDummyResult($rows?reset($rows):null);}
 public function close():true{return true;}
}
class BranchStoreDummyResult extends mysqli_result {public function __construct(private ?array $row){}public function fetch_assoc():array|null|false{return $this->row;}}
function branchStoreAssert($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$raw=buildBranchAvailability('2026-10',[],[],true);$s=$raw->getSheetByName('BRANCH INPUT');foreach(branchAvailabilityRows() as $r)foreach([3,7,11] as $c){$s->setCellValue([$c,$r],.5);$s->setCellValue([$c+1,$r],.73);$s->setCellValue([$c+2,$r],1.46);}
$path=tempnam('/tmp','dummy-branch-store-');
try{
 (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($raw))->save($path);$record=['report_period'=>'2026-10','filename'=>'dummy.xlsx','base64'=>base64_encode(file_get_contents($path))];
 $db=new BranchStoreDummyDb();$db->tables=['branch availability'=>[],'branch_availability_input'=>['2026-10'=>$record]];
 $report=loadBranchAvailability($db,'2026-10',$source);branchStoreAssert($source['has_upload']===true,'Legacy upload not found after table rename');
 branchStoreAssert($report->getSheet(0)->getCell('D4')->getValue()===.73&&$report->getSheet(0)->getCell('E4')->getValue()===1.46,'Legacy current month/index lost');
 $s->setCellValue('D4',.85);(new PhpOffice\PhpSpreadsheet\Writer\Xlsx($raw))->save($path);$new=$record;$new['base64']=base64_encode(file_get_contents($path));$db->tables['branch availability']['2026-10']=$new;
 branchStoreAssert(loadBranchAvailability($db,'2026-10')->getSheet(0)->getCell('D4')->getValue()===.85,'Current table must win');
 loadBranchAvailability($db,'2026-09',$missing);branchStoreAssert($missing['has_upload']===false&&$missing['period']==='2026-09','Wrong period must not reuse October data');
 $fallback=loadBranchAvailability($db,'2026-11',$info);branchStoreAssert($info['period']==='2026-10'&&$info['is_fallback']&&$info['requested_period']==='2026-11','Latest earlier upload metadata');branchStoreAssert($fallback->getSheet(0)->getCell('D2')->getValue()==='OCT 2026'&&$fallback->getSheet(0)->getCell('D4')->getValue()===.85,'Fallback keeps original headers and values');
 unset($db->tables['branch availability']);branchStoreAssert(loadBranchAvailability($db,'2026-10')->getSheet(0)->getCell('D4')->getValue()===.73,'Missing new table must retain legacy read compatibility');
 echo "PASS mocked DB: current/legacy table names, current table precedence, exact-period isolation and explicit missing-source metadata. SELECT only; no live database.\n";
}finally{@unlink($path);}
