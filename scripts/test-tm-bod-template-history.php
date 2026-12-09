<?php
// Exercise endpoint orchestration with an in-memory SQL mock; no database or HTTP calls.
if(($argv[1]??'')!=='child'){
 foreach(['history','apply','conflict','missing','forbidden','rename','rename-missing','rename-stale','rename-invalid','rename-builtin'] as $case){
  $out=[];$code=0;exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(__FILE__).' child '.escapeshellarg($case).' 2>/dev/null',$out,$code);
  $result=json_decode(implode("\n",$out),true);if(!$result||$result['success']!==in_array($case,['history','apply','rename'],true))throw new RuntimeException('Failed '.$case);
  if($case==='history'&&($result['data'][0]['version']!==3||$result['data'][0]['template_name']!=='Template Dummy'))throw new RuntimeException('Missing history');
  if($case==='rename'&&($result['version']!==7||$result['name']!=='Template Baru'))throw new RuntimeException('Rename version/name incorrect');
  if($case==='apply'&&$result['version']!==8)throw new RuntimeException('Version not advanced');
 }
 echo "PASS template history list/apply, archived version preserved, atomic activation and draft synchronization, stale version/missing history/admin guards. In-memory SQL mock only.\n";exit;
}
require_once __DIR__.'/../includes/tm_bod_template_history.php';
$case=$argv[2];$writes=[];$config=['slides'=>[['id'=>'synthetic','title'=>'Dummy','subtitle'=>'','enabled'=>true]],'routes'=>[]];
class HistoryResult{public $row;function __construct($row){$this->row=$row;}function fetch_assoc(){return $this->row;}function fetch_all($mode){return [$this->row];}}
class HistoryStatement{
 public $sql;public $bindings=[];function __construct($sql){$this->sql=$sql;}function bind_param($types,&...$args){$this->bindings=$args;}function close(){}
 function execute(){global $writes,$config;$writes[]=$this->sql;if(str_starts_with($this->sql,'UPDATE tm_bod_template_versions')){$renamed=json_decode($this->bindings[0],true);if($renamed['name']!=='Template Baru')throw new RuntimeException('Name not updated');unset($renamed['name']);if($renamed!==$config)throw new RuntimeException('Archived design changed');}}
 function get_result(){global $case,$config;
  if(str_contains($this->sql,'SELECT version,activated_by'))return new HistoryResult(['version'=>3,'activated_by'=>'admin 1','activated_at'=>'2026-01-01 10:00:00','template_name'=>'Template Dummy']);
  if(str_contains($this->sql,'SELECT draft_json,version'))return new HistoryResult(['version'=>7,'draft_json'=>json_encode($config)]);
  if(str_contains($this->sql,'SELECT template_json'))return new HistoryResult(in_array($case,['missing','rename-missing'],true)?null:['template_json'=>json_encode($config)]);
  throw new RuntimeException('Unexpected SQL');
 }
}
class HistoryDb{
 function query($s){}function prepare($s){return new HistoryStatement($s);}function begin_transaction(){}function rollback(){}function close(){}
 function commit(){global $writes,$case;if(str_starts_with($case,'rename')){if(count(array_filter($writes,fn($s)=>str_starts_with($s,'UPDATE ')))!==1||!array_filter($writes,fn($s)=>str_starts_with($s,'UPDATE tm_bod_template_versions')))throw new RuntimeException('Rename touched other records');return;}if(count(array_filter($writes,fn($s)=>str_contains($s,'INSERT INTO tm_bod_template_versions')))!==1)throw new RuntimeException('Archive missing');if(!array_filter($writes,fn($s)=>str_contains($s,'SET active_json=?,draft_json=?,version=?')))throw new RuntimeException('Active/draft mismatch');}
}
function enforceReportAccess($s){}function reportRoleUser(){global $case;return $case==='forbidden'?'viewer':'admin 1';}function tmBodFullView(){return true;}function requireTmBodAdmin($c){}function openReportConnection(){return new HistoryDb;}function ensureTmBodAnnual($c){}function ensureTmBodDesign($c){}function validateTmBodTemplate($c,$activate=false){if(!$activate||$c['slides'][0]['title']!=='Dummy')throw new RuntimeException('Validation bypassed');return $c;}function tmBodBackgrounds($c,$config,$year){return [];}
$_SERVER['REQUEST_METHOD']=$case==='history'?'GET':'POST';
$fixture=['year'=>2027,'action'=>$case==='history'?'history':'apply','version'=>$case==='conflict'?6:7,'historyVersion'=>3];
if(str_starts_with($case,'rename')){$fixture['action']='rename';$fixture['name']=$case==='rename-invalid'?'':'  Template Baru  ';$fixture['originalName']=$case==='rename-stale'?'Other name':'';if($case==='rename-builtin')$fixture['historyVersion']=0;}
if(!defined('MYSQLI_ASSOC'))define('MYSQLI_ASSOC',1);
$source=file_get_contents(__DIR__.'/../dashboard/tm_bod_templates_api.php');$source=preg_replace('/require_once\s+[^;]+;/','',$source);$source=preg_replace('/\$data=\$method[^;]+;/', '\$data=$GLOBALS["fixture"];',$source);
eval('?>'.$source);
