<?php
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../includes/upload_file_locks.php';
require __DIR__.'/../includes/mnj_input_template.php';
function actualCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
$book=buildMnjInputTemplate('2026-11');$sheet=$book->getSheetByName('MNJ');
$sheet->setCellValue('N5',500);$sheet->setCellValue('N6',600);
actualCheck(!uploadMnjHasActual($book,'2026-11'),'MNJ targets must not mark actual uploaded');
$sheet->setCellValue('M11',100);
actualCheck(!uploadMnjHasActual($book,'2026-11'),'MNJ October actual must not mark November');
$sheet->setCellValue('O11',100);
actualCheck(!uploadMnjHasActual($book,'2026-11'),'MNJ December actual must not mark November');
$sheet->setCellValue('N11',0);
actualCheck(uploadMnjHasActual($book,'2026-11'),'MNJ explicit zero is actual');
$book->disconnectWorksheets();
class ActualResult{function __construct(private array $rows){}function fetch_assoc(){return $this->rows[0]??null;}function fetch_all($mode=null){return $this->rows;}}
class ActualDb{public array $queries=[];function prepare($sql){$this->queries[]=$sql;return new ActualQuery($sql);}}
class ActualQuery{
 private array $rows=[];
 function __construct(private string $sql){}
 function bind_param($types,&...$values){}
 function execute(){
  if(str_contains($this->sql,'SELECT section,has_upload'))$this->rows=[['section'=>'IB','has_upload'=>1,'unlocked_by'=>null]];
  elseif(str_contains($this->sql,'information_schema'))$this->rows=array_map(fn($c)=>['COLUMN_NAME'=>$c],['report_period','month_number','actual_ib_fm','actual_ib_fd','actual_new_ib_fm','actual_new_ib_fd','actual_mcm']);
  elseif(str_contains($this->sql,'COUNT(*)'))$this->rows=[['total'=>0,'filename'=>null,'uploaded_at'=>null]];
 }
 function get_result(){return new ActualResult($this->rows);}function close(){}
}
$db=new ActualDb();uploadSeedLegacy($db,'IB','2026-11');
actualCheck((bool)array_filter($db->queries,fn($q)=>str_contains($q,'SET has_upload=0,locked=0')),'IB stale complete status must be reconciled');
[$sql,$types,$values]=uploadMetadataPredicate('IB','revenue_ibfm',[],'2026-11');
actualCheck($values===['2026-11',11]&&$types==='si','IB must select exact period and month');
foreach(['actual_ib_fm','actual_ib_fd','actual_new_ib_fm','actual_new_ib_fd','actual_mcm'] as $field)actualCheck(str_contains($sql,$field.' IS NOT NULL'),'IB actual evidence missing');
actualCheck(!str_contains($sql,'target_'),'IB targets must not establish upload status');
actualCheck(uploadEffectiveMetadata($db,'IB','2026-11')===null,'IB target-only data must not reappear through fallback');
$db=new ActualDb();uploadSeedLegacy($db,'MNJ','2026-11');
actualCheck((bool)array_filter($db->queries,fn($q)=>str_contains($q,'SET has_upload=0,locked=0')),'MNJ stale status must be reconciled');
echo "PASS MNJ targets, past/future actuals, explicit zero; IB exact month actual predicate, stale-status correction and fallback. Synthetic workbook and mocked SQL only.\n";
