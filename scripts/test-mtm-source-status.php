<?php
require __DIR__.'/../includes/chart_data_status.php';require __DIR__.'/../includes/upload_file_locks.php';require __DIR__.'/../includes/mtm_store.php';
if(!defined('MYSQLI_ASSOC'))define('MYSQLI_ASSOC',1);
function mtmCheck($ok,$why){if(!$ok)throw new RuntimeException($why);}
class MtmFreshDb {
 public array $queries=[];public array $snapshots=[];
 public function prepare($sql){$this->queries[]=$sql;mtmCheck(!str_contains($sql,'mtm_monthly_values')&&!str_contains($sql,'mtm_appendix_uploads'),'Never reads backups');return new class($this,$sql){public function __construct(private $db,private $sql){}public function bind_param($types,&...$args){}public function execute(){}public function close(){}public function get_result(){
 $rows=str_contains($this->sql,'information_schema')?array_map(fn($c)=>['COLUMN_NAME'=>$c],['report_period','filename','base64','payload']):(str_contains($this->sql,'SELECT report_period,payload')?$this->db->snapshots:[]);
 return new class($rows){public function __construct(private $rows){}public function fetch_all($mode){return $this->rows;}public function fetch_assoc(){return $this->rows[0]??null;}};
 }};}
}
$db=new MtmFreshDb();$spec=chartStatusCatalog()['mtm'];mtmCheck($spec['tables']===['MTM'],'Only new table');$available=chartStatusAvailable($db,$spec,'2026');$state=chartStatusDescribe($spec,'2026-11',$available);mtmCheck($state['state']==='missing'&&$state['source_period']===null,'Empty new store has no inherited source month');mtmCheck(mtmStoreRows($db,'2026-01','2026-11')===[],'Fresh history empty');
$records=mtmFlatten(['EXISTING'=>['ACTUAL'=>[1=>0,2=>123],'TARGET'=>[1=>500]]],[['metric_code'=>'GBFY_1','value_type'=>'IDR','month_number'=>0,'amount'=>1000]]);
$db->snapshots=[['report_period'=>'2026-02','payload'=>json_encode(['version'=>1,'rows'=>$records])]];$rows=mtmStoreRows($db,'2026-01','2026-02');mtmCheck(count($rows)===4&&$rows[0]['amount']===0&&$rows[3]['amount']===1000&&$rows[0]['report_period']==='2026-02','Monthly/GB values and zero survive payload history');
mtmCheck(str_contains(uploadMtmDataPredicate(),'base64 IS NOT NULL'),'Appendix alone not financial upload');
echo "PASS fresh MTM only, empty source/history, no backup reads, monthly/GB payload and explicit zero preserved. Mock DB only.\n";
