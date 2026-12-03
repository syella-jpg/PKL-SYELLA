<?php
require __DIR__.'/../includes/upload_file_locks.php';
class CoverageResult{function __construct(private array $rows){}function fetch_assoc(){return $this->rows[0]??null;}function fetch_all($mode=null){return $this->rows;}}
class CoverageDb{public array $covered=[1,2,3,4,5,6];public ?float $actual=0.0;function prepare($sql){return new CoverageQuery($this,$sql);}}
class CoverageQuery{
 private array $values=[],$rows=[];function __construct(private $db,private $sql){}function bind_param($types,&...$values){$this->values=$values;}function close(){}function get_result(){return new CoverageResult($this->rows);}
 function execute(){
  if(str_contains($this->sql,'information_schema.COLUMNS')){$table=$this->values[0];$columns=$table==='biaya_uploads'?['report_year','report_period']:['report_year','gb'];$this->rows=array_map(fn($col)=>['COLUMN_NAME'=>$col],$columns);}
  elseif(str_contains($this->sql,'COUNT(*)')){if(!str_contains($this->sql,"jenis='actual'")||!str_contains($this->sql,'`oct` IS NOT NULL'))throw new RuntimeException('BIAYA must check selected-month actual rows');preg_match("/gb IN \('([1-6])'/",$this->sql,$m);$this->rows=[['total'=>($this->db->actual!==null&&in_array((int)($m[1]??0),$this->db->covered,true))?1:0,'filename'=>null,'uploaded_at'=>null]];}
  elseif(str_contains($this->sql,'FROM report_upload_files'))$this->rows=[['filename'=>'all-gb.xlsx','uploaded_at'=>'2026-12-03 09:00:00','uploaded_by'=>'admin 2']];
 }
}
function check($ok){if(!$ok)throw new RuntimeException('Shared coverage assertion failed');}
$db=new CoverageDb();foreach(range(1,6)as $gb){$row=uploadLegacyMetadata($db,'BIAYA · GB '.$gb,'2026-10');check($row!==null&&$row['uploaded_by']==='admin 2'&&$row['filename']==='all-gb.xlsx');}
$db->covered=[1];check(uploadLegacyMetadata($db,'BIAYA · GB 1','2026-10')!==null);check(uploadLegacyMetadata($db,'BIAYA · GB 2','2026-10')===null);
echo "PASS shared file covers all six GBs with shared provenance; partial source does not mark other GBs. Mock metadata only.\n";

$db->actual=null;check(uploadLegacyMetadata($db,'BIAYA · GB 1','2026-10')===null);
$db->actual=0.0;check(uploadLegacyMetadata($db,'BIAYA · GB 1','2026-10')!==null);
echo "PASS BIAYA target-only/empty actual is missing; actual zero is uploaded. Mock metadata only.\n";
