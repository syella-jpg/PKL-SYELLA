<?php
/** Fresh MTM store: deliberately never imports legacy MTM tables. */
function ensureMtmStore(mysqli $db): void {
 $db->query("CREATE TABLE IF NOT EXISTS `MTM` (report_period CHAR(7) NOT NULL PRIMARY KEY,filename VARCHAR(255) NULL,base64 LONGTEXT NULL,payload LONGTEXT NULL,appendix_name VARCHAR(255) NULL,appendix_base64 LONGTEXT NULL,appendix_sha256 CHAR(64) NULL,updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
function mtmStoreRows($db,string $first,string $last,bool $latest=true): array {
 try{$q=$db->prepare('SELECT report_period,payload FROM `MTM` WHERE report_period BETWEEN ? AND ? AND payload IS NOT NULL ORDER BY report_period DESC'.($latest?' LIMIT 1':''));$q->bind_param('ss',$first,$last);$q->execute();$snapshots=$q->get_result()->fetch_all(MYSQLI_ASSOC);$q->close();$rows=[];
 foreach($snapshots as $snapshot){$payload=json_decode($snapshot['payload'],true,512,JSON_THROW_ON_ERROR);foreach($payload['rows']??[] as $row){$row['report_period']=$snapshot['report_period'];$rows[]=$row;}}return $rows;
 }catch(mysqli_sql_exception $e){if((int)$e->getCode()===1146)return [];throw $e;}
}
function mtmFlatten(array $data,array $gb): array {
 $rows=[];foreach($data as $metric=>$types)foreach($types as $type=>$values)foreach($values as $m=>$v)$rows[]=['metric_code'=>$metric,'value_type'=>$type,'month_number'=>(int)$m,'amount'=>$v];return array_merge($rows,$gb);
}
function saveMtmFile(mysqli $db,string $period,string $name,string $bytes,array $rows): void {
 $payload=json_encode(['version'=>1,'rows'=>$rows],JSON_THROW_ON_ERROR);$base64=base64_encode($bytes);$q=$db->prepare('INSERT INTO `MTM` (report_period,filename,base64,payload) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE filename=VALUES(filename),base64=VALUES(base64),payload=VALUES(payload)');$q->bind_param('ssss',$period,$name,$base64,$payload);$q->execute();$q->close();
}
