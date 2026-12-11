<?php
// Pure functions and in-memory query doubles. No database/API/credential access.
require __DIR__.'/../includes/selling_out_combined_targets.php';
function targetCheck($ok,$message){if(!$ok)throw new RuntimeException($message);}
class SellingOutFakeResult {
 public function __construct(private array $rows){}
 public function fetch_all($mode){return $this->rows;}
}
class SellingOutFakeStatement {
 private array $params=[];
 public function __construct(private $db,private string $sql){}
 public function bind_param($types,&...$values){$this->params=&$values;}
 public function execute(){return true;}
 public function close(){}
 public function get_result(){
  if(str_contains($this->sql,'unit_revenue_input_snapshots')){$rows=array_values(array_filter($this->db->snapshots,fn($r)=>$r['report_period']>=$this->params[0]&&$r['report_period']<=$this->params[1]));usort($rows,fn($a,$b)=>($b['updated_at']<=>$a['updated_at'])?:strcmp($b['report_period'],$a['report_period']));}
  elseif(str_contains($this->sql,'FROM target_revenue'))$rows=$this->db->revenue;
  elseif(str_contains($this->sql,'target unit sell out'))$rows=$this->db->units;
  elseif(str_contains($this->sql,'ethical HNA dan UNIT'))$rows=$this->db->ethical;
  else throw new RuntimeException('Unexpected query: '.$this->sql);
  return new SellingOutFakeResult($rows);
 }
}
class SellingOutFakeDatabase {
 public array $snapshots=[],$revenue=[],$units=[],$ethical=[];
 public function prepare($sql){targetCheck(str_starts_with($sql,'SELECT '),'Only read queries');return new SellingOutFakeStatement($this,$sql);}
 public function snapshot($period,$records){$this->snapshots[]=['report_period'=>$period,'updated_at'=>count($this->snapshots)+1,'payload'=>gzencode(json_encode($records,JSON_THROW_ON_ERROR))];}
}
function targetFixture($gb,$value){return ['gb'=>(string)$gb,'product_code'=>'001','principal_product_code'=>'0001','product_name'=>'Dummy plan','kategori'=>'A','qty'=>array_fill(0,12,1.0),'rev'=>array_fill(0,12,10.0),'target_qty'=>array_fill(0,12,$value),'target_rev'=>array_fill(0,12,$value*10),'target_schema'=>'SELLING_OUT_V3'];}
$db=new SellingOutFakeDatabase();$db->snapshot('2026-01',[targetFixture('1',10),targetFixture('2',20)]);$db->snapshot('2026-02',[targetFixture('1',11)]);$db->snapshot('2026-03',[['gb'=>'1','qty'=>[999],'rev'=>[999]]]);$db->snapshot('2027-01',[targetFixture('1',999)]);
$targets=loadSellingOutCombinedTargets($db,2026);$totals=sellingOutCombinedTargetTotals($targets);
targetCheck($totals[1]['qty']['total'][0]===11.0&&$totals[2]['qty']['total'][0]===20.0,'Latest combined snapshot per GB, V2 and other year cannot overwrite');
$db->snapshot('2026-04',[['__kind'=>'selling_out_target_group','gb'=>'1','target_schema'=>'SELLING_OUT_V3']]);$totals=sellingOutCombinedTargetTotals(loadSellingOutCombinedTargets($db,2026));targetCheck($totals[1]['qty']['total'][0]===null,'Explicitly emptied group does not revive old annual targets');
$db->snapshot('2026-01',[targetFixture('1',12)]);$totals=sellingOutCombinedTargetTotals(loadSellingOutCombinedTargets($db,2026));targetCheck($totals[1]['qty']['total'][0]===12.0,'January correction supersedes copied targets in later periods');
$db2=new SellingOutFakeDatabase();$months=['januari','februari','maret','april','mei','juni','juli','agustus','september','oktober','november','desember'];
foreach(['Kategori A'=>100,'Kategori B'=>200,'Kategori C'=>300,'Kategori D'=>40,'Existing'=>600,'New Product'=>40,'Non Target'=>99] as $label=>$value)$db2->revenue[]=['product'=>'2026 | GB 1 | '.$label]+array_fill_keys($months,$value);
$db2->units=[['product'=>'gb1','kind'=>'existing','month'=>1,'units'=>60],['product'=>'ethical','kind'=>'new','month'=>1,'units'=>2],['product'=>'ib','kind'=>'new','month'=>1,'units'=>999]];
$db2->ethical=[['kind'=>'existing','month'=>1,'unit_target'=>60,'hna_target'=>70],['kind'=>'new','month'=>1,'unit_target'=>2,'hna_target'=>8]];
$legacy=loadSellingOutTargetBaseline($db2,2026);$totals=sellingOutCombinedTargetTotals($legacy);
targetCheck($totals[1]['rev']['existing'][0]===600.0&&$totals[1]['rev']['new'][0]===40.0,'Legacy category totals do not double-count existing/new summaries');
targetCheck($totals[1]['rev']['nonTarget'][0]===99.0&&$totals[1]['rev']['total'][0]===640.0,'Legacy non-target stays outside Existing/NP total');
targetCheck($totals[1]['qty']['existing'][0]===60.0&&$totals['ET']['qty']['new'][0]===2.0,'Legacy unit target and Ethical preserved, IB excluded');
targetCheck($totals['ET']['rev']['existing'][0]===70.0&&$totals['ET']['rev']['new'][0]===8.0,'Legacy Ethical HNA plans retained');
$db2->snapshot('2026-02',[targetFixture('1',1)]);$totals=sellingOutCombinedTargetTotals(loadSellingOutTargetBaseline($db2,2026));targetCheck($totals[1]['rev']['total'][0]===10.0&&$totals['ET']['rev']['existing'][0]===70.0,'Combined source supersedes only its own groups');
$codes=overlaySellingOutRevenueMonthlyCodes(['existing1'=>[999],'existing3'=>[77]],[targetFixture('1',2)]);targetCheck($codes['existing1'][0]===20.0&&$codes['gb1'][0]===20.0&&$codes['existing3']===[77],'Server report target codes use combined source and retain other groups');
$cleared=mergeSellingOutTargetHistory([targetFixture('1',5)],[['__kind'=>'selling_out_target_group','gb'=>'1','target_schema'=>'SELLING_OUT_V3']]);targetCheck($cleared[0]['target_qty'][0]===null&&$cleared[0]['qty'][0]===1.0,'Removed annual target cleared from old actual history');
$merged=mergeSellingOutTargetHistory([targetFixture('1',5)],[targetFixture('1',9)]);targetCheck(count($merged)===1&&$merged[0]['target_qty'][0]===9&&$merged[0]['qty'][0]===1.0,'Merging annual targets retains actuals without duplicates');
// ETHICAL master wins over stale V3 copies; non-Ethical plans and actuals remain intact.
$sync=new SellingOutFakeDatabase();$oldEthical=targetFixture('ET',999);$oldGb=targetFixture('2',5);
$sync->snapshot('2026-04',[$oldEthical,$oldGb]);
$sync->ethical=[
 ['kind'=>'existing','month'=>1,'unit_target'=>10,'hna_target'=>1000],
 ['kind'=>'new','month'=>1,'unit_target'=>2,'hna_target'=>300],
 ['kind'=>'existing','month'=>2,'unit_target'=>0,'hna_target'=>0],
 ['kind'=>'new','month'=>2,'unit_target'=>null,'hna_target'=>null]
];
$authoritative=loadSellingOutTargetBaseline($sync,2026);$totals=sellingOutCombinedTargetTotals($authoritative);
targetCheck($totals['ET']['qty']['existing'][0]===10.0&&$totals['ET']['rev']['new'][0]===300.0,'ETHICAL UNIT/HNA replace copied V3 target');
targetCheck($totals['ET']['qty']['existing'][1]===0.0&&$totals['ET']['qty']['new'][1]===null,'Source zero and blank preserved');
targetCheck($totals[2]['qty']['total'][0]===5.0,'Other GB target unchanged');
$incoming=applySellingOutEthicalMasterTargets([$oldEthical,$oldGb],$authoritative);
targetCheck($incoming[0]['qty']===$oldEthical['qty']&&$incoming[0]['rev']===$oldEthical['rev'],'Ethical Selling Out actuals unchanged');
require_once __DIR__.'/../includes/raw_actual_period.php';
assertRawTargetPeriod('2026-04',sellingOutTargetPeriodValues($authoritative),sellingOutTargetPeriodValues($incoming));
$sync->ethical[0]['unit_target']=12;$sync->ethical[0]['hna_target']=1200;
$updated=loadSellingOutCombinedTargets($sync,2026);$totals=sellingOutCombinedTargetTotals($updated);
targetCheck($totals['ET']['qty']['existing'][0]===12.0&&$totals['ET']['rev']['existing'][0]===1200.0,'Next read reflects new ETHICAL upload without Selling Out reupload');
$unit=overlaySellingOutUnitTargets([],$updated,2026);$revenue=overlaySellingOutRevenueTargets([],$updated);
$ethical=overlaySellingOutEthicalTargets([['year'=>2026,'actual'=>[77]]],$updated,2026);
targetCheck($ethical[0]['hnaExisting'][0]===1200.0&&$ethical[0]['actual']===[77],'Report ETHICAL HNA agrees and actual preserved');
$unitMatch=array_values(array_filter($unit,fn($r)=>$r['product']==='ethical'&&$r['kind']==='existing'&&$r['month']===1));
$revMatch=array_values(array_filter($revenue,fn($r)=>$r['code']==='ethicalExisting'));
targetCheck($unitMatch[0]['units']===12.0&&$revMatch[0]['months'][0]===1200.0,'UNIT and REVENUE report targets synchronized');
require_once __DIR__.'/../vendor/autoload.php';
$book=buildSellingOutMonthlyTemplate('2026-04',$updated,null,1);
$layout=locateSellingOutMonthlyTables($book->getSheetByName('TARGET'),true)['ET'];$sheet=$book->getSheetByName('TARGET');
$matched=false;
for($r=$layout['first'];$r<=$layout['last'];$r++)if($sheet->getCell([$layout['start']+2,$r])->getValue()==='TARGET ETHICAL — EXISTING'){
 targetCheck($sheet->getCell([$layout['start']+4,$r])->getValue()===12.0&&$sheet->getCell([$layout['start']+5,$r])->getValue()===1200.0,'Downloaded TARGET cells contain source UNIT/HNA');$matched=true;
}
targetCheck($matched,'Source target visible in TARGET Ethical block');
$book->disconnectWorksheets();
$sync->ethical=[];targetCheck(sellingOutCombinedTargetTotals(loadSellingOutCombinedTargets($sync,2026))['ET']['qty']['existing'][0]===999.0,'Without ETHICAL source retain V3 fallback');
echo "PASS ETHICAL master sync: stale combined copies replaced, source changes/zero/blanks, actual and other GB isolation, locked-month validation, downloaded TARGET and report parity. Fake queries only.\n";
echo "PASS combined Selling Out target history: year/GB isolation, explicit clears, V2 compatibility, legacy target migration, no duplicate subtotals and Ethical HNA. Fake queries only.\n";

// A GB's first combined upload must save its target without hiding other GB legacy actuals.
class SellingOutSnapshotResult extends mysqli_result {
 public function __construct(private array $rows){}
 public function fetch_all(int $mode=MYSQLI_NUM):array{return $this->rows;}
 public function fetch_assoc():array|null{return $this->rows[0]??null;}
}
class SellingOutSnapshotStatement extends mysqli_stmt {
 private array $values=[];
 public function __construct(private $db,private string $sql){}
 public function bind_param(string $types,&...$vars):bool{$this->values=&$vars;return true;}
 public function execute(?array $params=null):bool{if(str_starts_with($this->sql,'INSERT INTO unit_revenue_input_snapshots'))$this->db->written=json_decode(gzdecode($this->values[1]),true,512,JSON_THROW_ON_ERROR);return true;}
 public function get_result():mysqli_result|false{
  $rows=[];
  if(str_starts_with($this->sql,'SELECT report_period,payload'))$rows=[['report_period'=>'2026-04','payload'=>gzencode(json_encode([targetFixture('2',9)]))]];
  elseif(str_starts_with($this->sql,'SELECT DISTINCT report_period'))$rows=[['report_period'=>'2026-10']];
  elseif(str_starts_with($this->sql,'SELECT * FROM'))$rows=[['gb'=>'2','product_code'=>'OLD2','principal_product_code'=>'02','product_name'=>'Dummy legacy GB2','kategori'=>'A','unit_jan'=>7,'rev_jan'=>123]];
  return new SellingOutSnapshotResult($rows);
 }
 public function close():true{return true;}
}
class SellingOutSnapshotDatabase extends mysqli {
 public array $written=[];
 public function __construct(){}
 public function prepare(string $sql):mysqli_stmt|false{targetCheck(str_starts_with($sql,'SELECT ')||str_starts_with($sql,'INSERT INTO unit_revenue_input_snapshots'),'Expected snapshot-only write');return new SellingOutSnapshotStatement($this,$sql);}
}
$store=new SellingOutSnapshotDatabase();$GLOBALS['reportAccessUser']='gb 1';
saveUnitRevenueTemplateSnapshot($store,'2026-10',[targetFixture('1',3),['__kind'=>'selling_out_target_group','gb'=>'1','target_schema'=>'SELLING_OUT_V3']]);
$GLOBALS['reportAccessUser']='';
$first=array_values(array_filter($store->written,static fn($r)=>($r['product_code']??'')==='001'&&$r['gb']==='1'));
$other=array_values(array_filter($store->written,static fn($r)=>($r['product_code']??'')==='OLD2'));
targetCheck($first[0]['target_qty'][0]===3,'First scoped combined plan saved');
targetCheck((float)$other[0]['qty'][0]===7.0&&(float)$other[0]['rev'][0]===123.0,'Other GB legacy actuals preserved in first snapshot');
$totals=sellingOutCombinedTargetTotals($store->written);targetCheck($totals[2]['qty']['existing'][0]===9.0,'Other GB latest annual target preserved');
echo "PASS first scoped V3 snapshot saves combined target and retains other GB legacy actuals/annual plans. In-memory connection only.\n";
