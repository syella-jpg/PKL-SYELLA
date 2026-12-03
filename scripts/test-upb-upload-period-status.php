<?php
require __DIR__.'/../includes/upload_file_locks.php';
class PeriodResult{function __construct(private $rows){}function fetch_assoc(){return $this->rows[0]??null;}function fetch_all($mode=null){return $this->rows;}}
class PeriodDb{public $source='2026-10';public $queries=[];function prepare($sql){$this->queries[]=$sql;return new PeriodQuery($this,$sql);}}
class PeriodQuery{private $rows=[];function __construct(private $db,private $sql){}function bind_param($types,&...$values){}function execute(){if(str_contains($this->sql,'information_schema'))$this->rows=[['COLUMN_NAME'=>'report_period'],['COLUMN_NAME'=>'updated_at']];elseif(str_contains($this->sql,'FROM `upb non bj`'))$this->rows=[['report_period'=>$this->db->source,'uploaded_at'=>null,'filename'=>null]];}function get_result(){return new PeriodResult($this->rows);}function close(){}}
function periodCheck($ok){if(!$ok)throw new RuntimeException('Period status assertion failed');}
$db=new PeriodDb();$row=uploadEffectiveMetadata($db,'UPB non BJ','2026-11');periodCheck($row['has_upload']===0&&$row['source_period']==='2026-10');$db->source='2026-11';periodCheck(uploadEffectiveMetadata($db,'UPB non BJ','2026-11')['has_upload']===1);
[$where,$order,$types,$params]=uploadEffectivePeriodSql('UPB non BJ','2026-11');periodCheck($params===['2026-01','2026-11']);
echo "PASS UPB non BJ: prior-month source does not mark November uploaded; exact November source does; future months excluded. Mock metadata only.\n";
