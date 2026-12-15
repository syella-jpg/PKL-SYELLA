<?php
// Synthetic 12-month upload/download sequence; no API or database.
require __DIR__.'/test-raw-native-period.php';
require __DIR__.'/../includes/bod_mnj_input_template.php';
$months=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
$previous=null;$snapshots=[];
foreach(range(1,12) as $month){
 $rows=[];
 foreach(['SALES'=>'SALES MNJ TH 2025','PROMOSI'=>'BIAYA PROMOSI MNJ TH 2025'] as $section=>$heading){
  // Move rows between snapshots: history must follow table + GB, not row numbers.
  foreach(range(1,$month) as $_)$rows[]=[];
  $rows[]=['',$heading];$rows[]=array_merge(['','','S/D '.$months[$month-1]],$months);
  foreach(['GB 1','GB 2','GB 3','GB 4','TOT FARMASI','GB 5','GB 6','ETHICAL','TOTAL SALES LOKAL','EXPORT (IDR)','GRAND TOTAL'] as $index=>$label){
   $values=array_fill(0,12,null);
   for($m=1;$m<=$month;$m++){
    $base=($section==='SALES'?100:200)+$index*10;
    // Older months in an editing download are monthly; only the current input is cumulative.
    $values[$m-1]=$m===$month?array_sum(array_map(static fn($v)=>$base+$v,range(1,$m))):$base+$m;
   }
   $rows[]=array_merge(['',$label,0],$values);
  }
 }
 $period=sprintf('2025-%02d',$month);
 $input=buildBodMnjInputTemplateOds($period,dummyOds(['BOD MNJ'=>$rows]));
 $snapshots[]=['report_period'=>$period,'payload'=>json_encode(['base64'=>base64_encode($input)])];
 $output=buildBodMnjRawDataOds($period,$input,$previous,$month-1);
 $table=upbBjTables(rawPeriodDocument($output))['BOD MNJ'];$cells=bodMnjInputCells($table);$keys=bodMnjDetailRowKeys($table);
 foreach($keys as $r=>$key){
  [$section,$label]=explode('|',$key);$index=['GB 1'=>0,'GB 2'=>1,'GB 3'=>2,'GB 4'=>3,'GB 5'=>5,'GB 6'=>6,'ETHICAL'=>7,'EXPORT'=>9][$label];
  verifyNative($cells[$r][16]->getAttributeNS(UPB_T,'formula')==='of:=SUM([.D'.$r.':.O'.$r.'])','Annual actual uses a January-December range');
  for($m=1;$m<=$month;$m++)verifyNative((float)$cells[$r][$m+3]->getAttributeNS(UPB_O,'value')===(float)(($section==='SALES'?100:200)+$index*10+$m),'Monthly detail preserved: '.$period.' '.$key.' month '.$m.' value='.$cells[$r][$m+3]->getAttributeNS(UPB_O,'value'));
 }
 $section='';$parts=[];
 foreach($cells as $r=>$row){
  $label=trim($row[2]->textContent??'');
  if(strpos($label,'SALES MNJ TH')!==false||strpos($label,'BIAYA PROMOSI MNJ TH')!==false){$parts=[];continue;}
  if(preg_match('/^GB ([1-6])$/',$label,$match))$parts['GB'.$match[1]]=$r;
  elseif($label==='ETHICAL')$parts['ETHICAL']=$r;
  elseif($label==='EXPORT (IDR)')$parts['EXPORT']=$r;
  $source=null;$key=null;
  if($label==='TOT FARMASI'){$source=['GB1','GB2','GB3','GB4'];$key='FARMASI';}
  elseif($label==='TOTAL SALES LOKAL'){$source=['FARMASI','GB5','GB6','ETHICAL'];$key='SALES';}
  elseif($label==='GRAND TOTAL'){$source=['SALES','EXPORT'];$key='GRAND';}
  if(!$source)continue;
  foreach(range(3,17) as $c){$sum=0;foreach($source as $name)$sum+=(float)($cells[$parts[$name]][$c]??null)?->getAttributeNS(UPB_O,'value');
   verifyNative((float)$cells[$r][$c]->getAttributeNS(UPB_O,'value')===$sum,'Subtotal amount correct '.$period.' '.$label);
   verifyNative(str_starts_with($cells[$r][$c]->getAttributeNS(UPB_T,'formula'),'of:=SUM('),'Subtotal retains ordinary SUM formula');
   if($c!==16)verifyNative(strpos($cells[$r][$c]->getAttributeNS(UPB_T,'formula'),':.')!==false,'Consecutive subtotal uses a range');
  }
  $parts[$key]=$r;
 }
 $previous=$output;
}
$path=tempnam(sys_get_temp_dir(),'mnj-subtotals-');
try{
 file_put_contents($path,$previous);$book=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);$sheet=$book->getSheetByName('BOD MNJ');
 foreach($cells as $r=>$row)if(in_array(trim($row[2]->textContent??''),['TOT FARMASI','TOTAL SALES LOKAL','GRAND TOTAL'],true)){
  $cell=$sheet->getCell('O'.$r);
  verifyNative($cell->isFormula(),'Subtotal formula retained after ODS reopen');
  verifyNative(abs((float)$cell->getCalculatedValue()-(float)$row[15]->getAttributeNS(UPB_O,'value'))<0.000001,'Subtotal formula recalculates correctly after reopen');
 }
 $book->disconnectWorksheets();
}finally{unlink($path);}
echo "PASS Jan-Dec 2025 sales/promotion cumulative inputs to monthly output, moved rows, preserved history, and requested live subtotal formulas.\n";

// Exercise the actual loader with an in-memory query adapter, not a live database.
class BodMnjSyntheticHistoryStore {
 public $rows;public $readCount=0;public $schemaCount=0;function __construct($rows){$this->rows=$rows;}
 function query($sql){$this->schemaCount++;return true;} // Schema calls are inert in this adapter.
 function prepare($sql){$this->readCount++;return new BodMnjSyntheticHistoryStatement($this,$sql);}
}
class BodMnjSyntheticHistoryStatement {
 private $store;private $sql;private $args=[];
 function __construct($store,$sql){$this->store=$store;$this->sql=$sql;}
 function bind_param($types,&...$args){$this->args=&$args;}
 function execute(){return true;}function close(){}
 function get_result(){
  $args=$this->args;$rows=array_values(array_filter($this->store->rows,static fn($r)=>$r['report_period']>=$args[0]&&$r['report_period']<=$args[1]));
  usort($rows,fn($a,$b)=>strpos($this->sql,'DESC')!==false?strcmp($b['report_period'],$a['report_period']):strcmp($a['report_period'],$b['report_period']));
  return new BodMnjSyntheticHistoryResult($rows);
 }
}
class BodMnjSyntheticHistoryResult {
 private $rows;function __construct($rows){$this->rows=$rows;}
 function fetch_all($mode){return $this->rows;}function fetch_assoc(){return $this->rows[0]??null;}
}
foreach(['2025-03','2025-04'] as $period){
 $store=new BodMnjSyntheticHistoryStore($snapshots);
 $output=loadBodMnjMonthlyDownloadOds($store,$period);
 verifyNative($store->readCount===1&&$store->schemaCount===0,'Monthly loader reuses the source read once, with no redundant schema/record query');
 $table=upbBjTables(rawPeriodDocument($output))['BOD MNJ'];$cells=bodMnjInputCells($table);
 foreach(bodMnjDetailRowKeys($table) as $r=>$key)if($key==='SALES|GB 1'){
  for($m=1;$m<=(int)substr($period,5,2);$m++)verifyNative((float)$cells[$r][$m+3]->getAttributeNS(UPB_O,'value')===(float)(100+$m),'Full loader preserves SALES detail for '.$period.' month '.$m);
 }
}
echo "PASS actual March/April download loader with synthetic saved snapshots. No live connection.\n";
