<?php
require __DIR__.'/../includes/upload_file_locks.php';
class PeriodResult{function __construct(private $rows){}function fetch_assoc(){return $this->rows[0]??null;}function fetch_all($mode=null){return $this->rows;}}
class PeriodDb{public $source='2026-10';public $queries=[];function prepare($sql){$this->queries[]=$sql;return new PeriodQuery($this,$sql);}}
class PeriodQuery{private $rows=[];function __construct(private $db,private $sql){}function bind_param($types,&...$values){}function execute(){if(str_contains($this->sql,'information_schema'))$this->rows=[['COLUMN_NAME'=>'report_period'],['COLUMN_NAME'=>'updated_at']];elseif(str_contains($this->sql,'SELECT report_period,'))$this->rows=[['report_period'=>$this->db->source,'uploaded_at'=>null,'filename'=>null]];}function get_result(){return new PeriodResult($this->rows);}function close(){}}
function periodCheck($ok){if(!$ok)throw new RuntimeException('Period status assertion failed');}
$db=new PeriodDb();
foreach(uploadFileCatalog() as $section){
    [$where,$order,$types,$params]=uploadEffectivePeriodSql($section,'2026-11');
    if(uploadIsAnnual($section)){
        periodCheck($params===['2026-01','2026-12']);
    }else{
        periodCheck($where==='report_period=?'&&$params===['2026-11']);
        foreach(['2026-10','2026-12','2025-11'] as $source){
            $db->source=$source;$row=uploadEffectiveMetadata($db,$section,'2026-11');
            periodCheck($row===null||$row['has_upload']===0);
        }
        $db->source='2026-11';$row=uploadEffectiveMetadata($db,$section,'2026-11');
        periodCheck($row===null||$row['has_upload']===($section==='MTM'?0:1));
    }
}
$predicate=uploadMetadataPredicate('BIAYA · GB 2','biaya',['report_year','gb'],'2026-11');
periodCheck(str_contains($predicate[0],"jenis='actual'")&&str_contains($predicate[0],'`nov` IS NOT NULL')&&$predicate[2]===['2026']);
echo "PASS all catalog sections: monthly status rejects earlier/future/other-year sources; exact month accepted; annual targets retain full-year scope; scoped BIAYA requires matching upload month. Mock metadata only.\n";
