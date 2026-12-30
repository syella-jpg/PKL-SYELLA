<?php
// In-memory snapshots and generated workbooks only. No connection, API or user data.
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../includes/unit_revenue_template_history.php';
require __DIR__.'/../includes/raw_actual_period.php';
function restoreCheck($ok,$message){if(!$ok)throw new RuntimeException($message);}
class RestoreResult extends mysqli_result {
 function __construct(private array $rows){}
 function fetch_all(int $mode=MYSQLI_NUM):array{return $this->rows;}
 function fetch_assoc():array|null{return $this->rows[0]??null;}
}
class RestoreStatement extends mysqli_stmt {
 private array $params=[];
 function __construct(private $db,private string $sql){}
 function bind_param(string $types,&...$values):bool{$this->params=&$values;return true;}
 function execute(?array $params=null):bool{return true;}
 function close():true{return true;}
 function get_result():mysqli_result|false {
  $sql=$this->sql;
  if(str_starts_with($sql,'SELECT report_period FROM unit_revenue_input_snapshots'))$rows=array_map(fn($p)=>['report_period'=>$p],array_keys($this->db->snapshots));
  elseif(str_starts_with($sql,'SELECT DISTINCT report_period'))$rows=[];
  elseif(str_starts_with($sql,'SELECT payload FROM unit_revenue_input_snapshots'))$rows=isset($this->db->snapshots[$this->params[0]])?[['payload'=>$this->db->snapshots[$this->params[0]]]]:[];
  else throw new RuntimeException('Unexpected history read: '.$sql);
  return new RestoreResult($rows);
 }
}
class RestoreDatabase extends mysqli {
 public array $snapshots=[];
 function __construct(){}
 function prepare(string $sql):mysqli_stmt|false{return new RestoreStatement($this,$sql);}
}
restoreCheck(selectUnitRevenueHistoryPeriod('2026-01',['2026-11'])===null,'No later legacy data seeds an empty January');
restoreCheck(selectUnitRevenueHistoryPeriod('2026-01',['2026-01','2026-11'])==='2026-01','Exact January upload restores');
restoreCheck(selectUnitRevenueHistorySource('2026-01',['2026-01'],['2026-11'])['snapshot'],'Lossless January snapshot beats unrelated later legacy upload');
restoreCheck(selectUnitRevenueHistoryPeriod('2027-01',['2026-01'])===null,'Years isolated');
// Exercise the actual endpoint dispatch condition without calling the endpoint/API.
$endpoint=file_get_contents(__DIR__.'/../dashboard/report_input_template.php');
restoreCheck((bool)preg_match('/\$rebuildFromHistory = ([^;]+);/',$endpoint,$dispatch),'Download dispatch found');
foreach(['UNIT & Revenue','REVENUE VERSI EDP MNJ'] as $section)foreach(['2026-01','2026-02'] as $period){
 $rebuildFromHistory=eval('return '.$dispatch[1].';');
 restoreCheck($rebuildFromHistory,'Upload-page download must enter history builder: '.$section.' '.$period);
}
$initial=buildSellingOutMonthlyTemplate('2026-01',[],null,2);
$j=$initial->getSheetByName('JANUARI');$t=$initial->getSheetByName('TARGET');
foreach(['001','0001','Dummy existing','A',10,100] as $c=>$value)$j->setCellValue([$c+1,7],$value);
// User legitimately leaves the optional TARGET product codes empty.
$t->setCellValue('C8','Dummy existing');$t->setCellValue('D8','A');
for($m=0;$m<12;$m++){$t->setCellValue([5+$m*2,8],20+$m);$t->setCellValue([6+$m*2,8],200+$m);}
$records=parseUnitRevenueInputTemplate($initial,'2026-01');$initial->disconnectWorksheets();
$db=new RestoreDatabase();$db->snapshots['2026-01']=gzencode(json_encode($records,JSON_THROW_ON_ERROR));
$actualIndex=null;foreach($records as $index=>$record)if(($record['qty'][0]??null)!==null){$actualIndex=$index;break;}
if($actualIndex===null)throw new RuntimeException('Synthetic January actual row was not parsed.');
$targetIndex=null;foreach($records as $index=>$record)if(($record['target_qty'][0]??null)!==null){$targetIndex=$index;break;}
if($targetIndex===null)throw new RuntimeException('Synthetic January target row was not parsed.');
$staleFebruary=$records;$staleFebruary[$actualIndex]['qty'][0]=999.0;$staleFebruary[$actualIndex]['rev'][0]=9999.0;$staleFebruary[$actualIndex]['qty'][1]=20.0;$staleFebruary[$actualIndex]['rev'][1]=200.0;$staleFebruary[$targetIndex]['target_qty'][0]=999.0;$staleFebruary[$targetIndex]['target_rev'][0]=9999.0;
$db->snapshots['2026-02']=gzencode(json_encode($staleFebruary,JSON_THROW_ON_ERROR));
foreach(['2026-01','2026-02'] as $period){
 $history=loadUnitRevenueTemplateHistory($db,$period);
 restoreCheck($history['source_period']===$period,'Latest eligible snapshot selected for '.$period);
 if($period==='2026-01')restoreCheck($history['records']==$records,'Stored January snapshot restored exactly');
 if($period==='2026-02')restoreCheck($history['records'][$actualIndex]['qty'][0]==10&&$history['records'][$actualIndex]['rev'][0]==100&&$history['records'][$actualIndex]['qty'][1]==20&&$history['records'][$actualIndex]['rev'][1]==200,'Corrected January actual overrides stale carried values in February snapshot');
 $book=buildUnitRevenueTemplateWithHistory($period,$history);$jan=$book->getSheetByName('JANUARI');$target=$book->getSheetByName('TARGET');
 restoreCheck($jan->getCell('E7')->getValue()===10.0&&$jan->getCell('F7')->getValue()===100.0,'January actual retained in '.$period);
 if($period==='2026-02')restoreCheck($book->getSheetByName('FEBRUARI')->getCell('E7')->getValue()===20.0&&$book->getSheetByName('FEBRUARI')->getCell('F7')->getValue()===200.0,'February uses its own exact-period snapshot');
 $layout=locateSellingOutMonthlyTables($target,true)['1'];$names=[];
 for($r=$layout['first'];$r<=$layout['last'];$r++){if(trim((string)$target->getCell([3,$r])->getValue())!=='')$names[]=$target->getCell([3,$r])->getValue();}
 restoreCheck($names===['Dummy existing'],'No duplicate blank-target row after download');
 restoreCheck($target->getCell('E8')->getValue()===20.0&&$target->getCell('F8')->getValue()===200.0,'January target retained');
 restoreCheck($target->getCell('G8')->getValue()===21.0&&$target->getCell('H8')->getValue()===201.0,'February annual target retained');
 restoreCheck($target->getFreezePane()==='A8','Locked header freeze preserved');
 if($period==='2026-01')restoreCheck($book->getSheetByName('FEBRUARI')->getCell('E7')->getValue()===null,'Empty February not populated from January-only upload');
 foreach(locateSellingOutMonthlyTables($target,true) as $index=>$table)restoreCheck($table['start']===array_search((string)$index,['1','2','3','4','5','6','ET'],true)*29+1,'TARGET column positions unchanged');
 $after=parseUnitRevenueInputTemplate($book,$period);
 assertRawTargetPeriod('2026-02',sellingOutTargetPeriodValues($records),sellingOutTargetPeriodValues($after));
 assertRawActualPeriod('2026-02',unitRevenueActualPeriodValues($records),unitRevenueActualPeriodValues($after));
 $book->disconnectWorksheets();
}
echo "PASS January upload/download restores saved actuals and annual target; February carries January; blank target codes do not duplicate rows; columns, freeze, period locks and year isolation preserved. In-memory only.\n";
