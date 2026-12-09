<?php
require __DIR__.'/test-raw-native-period.php';require __DIR__.'/../includes/bod_mnj_input_template.php';require_once __DIR__.'/../includes/bod_mnj_workbook.php';
class BodSyncDb{
 public array $rows=[];public int $errno=0;
 function query($sql){return true;} // No real SQL engine: schema statements are inert.
 function prepare($sql){return new BodSyncQuery($this,$sql);}
}
class BodSyncQuery{
 private array $args=[];
 function __construct(private BodSyncDb $db,private string $sql){}
 function bind_param($types,&...$args){$this->args=$args;}function execute(){return true;}function close(){}
 function get_result(){
  $rows=array_values(array_filter($this->db->rows,fn($row)=>$row['report_period']>=$this->args[0]&&$row['report_period']<=$this->args[1]));
  usort($rows,fn($a,$b)=>strcmp($a['report_period'],$b['report_period']));
  if(str_contains($this->sql,'DESC')){$rows=array_reverse($rows);$rows=array_slice($rows,0,1);}
  return new BodSyncResult($rows);
 }
}
class BodSyncResult{function __construct(private array $rows){}function fetch_all($mode){return $this->rows;}function fetch_assoc(){return $this->rows[0]??null;}}
$db=new BodSyncDb();$months=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
foreach(['2027-09'=>[2,4,6,8,10,12,13,14,33],'2027-10'=>[2,4,6,8,10,12,13,14,19,40]] as $period=>$values){
 $rows=[['','SALES MNJ TH 2027'],array_merge(['','PARAMETER','S/D BULAN'],$months),array_merge(['','GB 1',0],$values)];
 $db->rows[]=['report_period'=>$period,'payload'=>json_encode(['base64'=>base64_encode(dummyOds(['BOD MNJ'=>$rows])),'formulas'=>[]])];
}
$raw=loadBodMnjMonthlyDownloadOds($db,'2027-10');$cells=bodMnjInputCells(upbBjTables(rawPeriodDocument($raw))['BOD MNJ']);
$book=readBodMnjWorkbook(2027,'2027-10',$db);$sheet=getBodMnjSheet($book);populateBodMnjYtd($sheet,'2027-10');
foreach(range(4,13) as $c){$address=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c).'3';verifyNative(abs((float)$sheet->getCell($address)->getCalculatedValue()-(float)$cells[3][$c]->getAttributeNS(UPB_O,'value'))<.000001,'Report matches raw download at '.$address);}
verifyNative((float)$sheet->getCell('L3')->getCalculatedValue()===19.0,'September stays19 in report');verifyNative((float)$sheet->getCell('M3')->getCalculatedValue()===7.0,'October monthly7 in report');verifyNative((float)$sheet->getCell('C3')->getCalculatedValue()===40.0,'Report YTD40');$book->disconnectWorksheets();
echo "PASS synthetic raw download and server report share identical Jan-Oct numbers, September19, October7, YTD40. Mock DB only.\n";
