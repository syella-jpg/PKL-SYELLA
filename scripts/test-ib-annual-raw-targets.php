<?php
require __DIR__.'/../includes/ib_template_history.php';
class IbTargetDummyDb extends mysqli {public function __construct(){}public function prepare(string $sql):mysqli_stmt|false{return new IbTargetDummyStatement($sql);}}
class IbTargetDummyStatement extends mysqli_stmt {
 public function __construct(private string $sql){}public function bind_param(string $types,&...$vars):bool{return true;}public function execute(?array $params=null):bool{return true;}public function close():true{return true;}
 public function get_result():mysqli_result|false{
  $rows=[];
  if(str_contains($this->sql,'value_type="TARGET"')){
   foreach(range(1,12)as $m)foreach([['revenue_exist_cum','IB_FM'],['revenue_exist_cum','IB_FD'],['revenue_new_cum','IB_FM'],['revenue_new_cum','IB_FD'],['mcm_cum','GROUP']]as [$metric,$unit])$rows[]=['report_period'=>'2026-10','month_number'=>$m,'metric_code'=>$metric,'business_unit'=>$unit,'value_type'=>'TARGET','amount'=>$m*100];
  }elseif(str_contains($this->sql,'FROM revenue_ibfm')&&!str_contains($this->sql,'target_mcm IS NOT NULL')){
   foreach(range(1,9) as $m){$r=['report_period'=>'2026-09','month_number'=>$m];foreach(['target_ib_fm','actual_ib_fm','target_ib_fd','actual_ib_fd','target_new_ib_fm','actual_new_ib_fm','target_new_ib_fd','actual_new_ib_fd','target_mcm','actual_mcm']as $key)$r[$key]=100;$rows[]=$r;}
  }
  return new IbTargetDummyResult($rows);
 }
}
class IbTargetDummyResult extends mysqli_result {public function __construct(private array $rows){}public function fetch_all(int $mode=MYSQLI_NUM):array{return $this->rows;}}
$rows=loadIbPeriodHistory(new IbTargetDummyDb(),'2026-09',true);if(count($rows)!==12)throw new RuntimeException('Missing annual rows');foreach($rows as $r){foreach(['target_ib_fm','target_ib_fd','target_new_ib_fm','target_new_ib_fd','target_mcm']as $key)if($r[$key]!==100.0&&$r[$key]!==100)throw new RuntimeException('Missing target '.$key);if($r['month_number']>9&&$r['actual_ib_fm']!==null)throw new RuntimeException('Future actual leak');}
echo "PASS IB raw cumulative annual targets: January–December complete from later same-year target plan, existing targets retained, actuals stop at September. Mock DB only.\n";
