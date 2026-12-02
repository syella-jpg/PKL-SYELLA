<?php
require_once __DIR__.'/upb_bj_template_history.php';
/** Presence only: explicit numeric inputs (including zero) in all three detail sections. */
function upbNonBjCoveredMonths(string $bytes): array {
 $path=tempnam(sys_get_temp_dir(),'nonbj-coverage-');$zip=new ZipArchive();$opened=false;
 try{file_put_contents($path,$bytes);if($zip->open($path)!==true)throw new RuntimeException('File UPB non BJ tidak dapat dibaca.');$opened=true;$doc=upbBjXml($zip->getFromName('content.xml'));$found=[];$section=0;
 foreach(upbBjTables($doc) as $table){if(strtoupper($table->getAttributeNS(UPB_T,'name'))==='PETUNJUK')continue;$active=false;foreach(upbBjCells($table) as $row){$label=strtoupper(trim(preg_replace('/\s+/',' ',$row[1]->textContent??'')));if($label==='BAGIAN'){$active=true;$section++;continue;}if($label==='TOTAL'){$active=false;continue;}if(!$active||$section>3)continue;for($m=1;$m<=12;$m++){$cell=$row[$m+3]??null;if($cell&&!$cell->hasAttributeNS(UPB_T,'formula')&&$cell->hasAttributeNS(UPB_O,'value')&&is_numeric($cell->getAttributeNS(UPB_O,'value')))$found[$m][$section]=true;}}}
 $months=[];foreach($found as $m=>$sections)if(count($sections)===3)$months[]=(int)$m;sort($months);return $months;
 }finally{if($opened)$zip->close();@unlink($path);}
}
function ensureUpbNonBjCoverageSchema($db): void {$db->query('CREATE TABLE IF NOT EXISTS upb_non_bj_month_coverage (report_period CHAR(7) NOT NULL,data_period CHAR(7) NOT NULL,has_data TINYINT NOT NULL,PRIMARY KEY(report_period,data_period)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');}
function saveUpbNonBjCoverage($db,string $period,string $bytes): void {
 if(!preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D',$period))throw new InvalidArgumentException('Periode UPB non BJ tidak valid.');$months=upbNonBjCoveredMonths($bytes);ensureUpbNonBjCoverageSchema($db);
 $q=$db->prepare('INSERT INTO upb_non_bj_month_coverage(report_period,data_period,has_data) VALUES (?,?,?) ON DUPLICATE KEY UPDATE has_data=VALUES(has_data)');for($m=1;$m<=12;$m++){$dataPeriod=substr($period,0,4).'-'.str_pad((string)$m,2,'0',STR_PAD_LEFT);$has=in_array($m,$months,true)?1:0;$q->bind_param('ssi',$period,$dataPeriod,$has);$q->execute();}$q->close();
}
/** Backfill only snapshots without a complete metadata index; no report values are returned. */
function ensureUpbNonBjCoverage($db,string $period): void {
 if(!preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D',$period))throw new InvalidArgumentException('Periode UPB non BJ tidak valid.');
 ensureUpbNonBjCoverageSchema($db);$first=substr($period,0,4).'-01';
 try{$q=$db->prepare('SELECT s.report_period,s.base64 FROM `upb non bj` s LEFT JOIN (SELECT report_period,COUNT(*) AS n FROM upb_non_bj_month_coverage GROUP BY report_period) c ON c.report_period=s.report_period WHERE s.report_period BETWEEN ? AND ? AND COALESCE(c.n,0)<12');$q->bind_param('ss',$first,$period);$q->execute();$rows=$q->get_result()->fetch_all(MYSQLI_ASSOC);$q->close();foreach($rows as $row)saveUpbNonBjCoverage($db,$row['report_period'],base64_decode($row['base64'],true));}catch(mysqli_sql_exception $e){if((int)$e->getCode()===1146)return;throw $e;}
}
