<?php
require_once __DIR__.'/../includes/report_access.php';
enforceReportAccess('tm_bod_templates_api');
require_once __DIR__.'/../includes/tm_bod_visibility.php';
require_once __DIR__.'/../includes/tm_bod_template_history.php';
require_once __DIR__.'/../includes/database.php';require_once __DIR__.'/../includes/tm_bod_annual.php';require_once __DIR__.'/../includes/tm_bod_design.php';
header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');
$origin=$_SERVER['HTTP_ORIGIN']??'';if(in_array($origin,['null','http://127.0.0.1:8000','http://localhost:8000'],true)){header('Access-Control-Allow-Origin: '.$origin);header('Vary: Origin');header('Access-Control-Allow-Headers: Content-Type, Authorization');header('Access-Control-Allow-Methods: GET, POST, OPTIONS');}
$method=$_SERVER['REQUEST_METHOD']??'GET';if($method==='OPTIONS'){http_response_code(204);exit;}$conn=null;
try{
 if(!in_array($method,['GET','POST'],true)){http_response_code(405);throw new InvalidArgumentException('Metode tidak didukung.');}
 $data=$method==='POST'?json_decode(file_get_contents('php://input'),true,512,JSON_THROW_ON_ERROR):$_GET;
 $year=filter_var($data['year']??null,FILTER_VALIDATE_INT);if(!$year||$year<2026||$year>2100)throw new InvalidArgumentException('Tahun template harus 2026–2100.');
 $conn=openReportConnection();$conn->query("SET time_zone='+07:00'");ensureTmBodAnnual($conn);
 $action=$data['action']??'active';
 if($method==='GET'&&$action==='active'){$active=tmBodActiveTemplate($conn,$year);echo json_encode(['success'=>true,'readOnly'=>!tmBodFullView(),'data'=>tmBodVisibleTemplate($active),'backgrounds'=>tmBodBackgrounds($conn,$active,$year)]);exit;}
 if (reportRoleUser() !== 'admin 1' || !tmBodFullView()) { http_response_code(403); throw new InvalidArgumentException('Pengaturan template hanya tersedia untuk admin dengan akses lengkap.'); }
 requireTmBodAdmin($conn);
 if($method==='GET'&&$action==='history'){
  ensureTmBodDesign($conn);
  $q=$conn->prepare('SELECT version,activated_by,activated_at,JSON_UNQUOTE(JSON_EXTRACT(template_json,\'$.name\')) AS template_name,JSON_UNQUOTE(JSON_EXTRACT(template_json,\'$.design.uploadId\')) AS design_id,d.source_sha256 AS design_hash,d.original_name AS source_name FROM tm_bod_template_versions v LEFT JOIN tm_bod_design_uploads d ON d.id=JSON_UNQUOTE(JSON_EXTRACT(v.template_json,\'$.design.uploadId\')) WHERE v.report_year=? ORDER BY version DESC');$q->bind_param('i',$year);$q->execute();$rows=$q->get_result()->fetch_all(MYSQLI_ASSOC);$q->close();
  $rows=tmBodTemplateHistoryChoices($rows,$year);
  echo json_encode(['success'=>true,'data'=>$rows]);exit;
 }
 if($method==='GET'&&$action==='draft'){
  $q=$conn->prepare('SELECT draft_json,version FROM tm_bod_annual_templates WHERE report_year=?');$q->bind_param('i',$year);$q->execute();$row=$q->get_result()->fetch_assoc();$q->close();
  $from=(int)($data['from']??($year-1));$config=!empty($row['draft_json'])?json_decode($row['draft_json'],true):tmBodActiveTemplate($conn,$year);
  if(!$config){$config=tmBodActiveTemplate($conn,$from);if(!$config)throw new InvalidArgumentException('Template sumber '.$from.' belum aktif. Pilih tahun sumber lain.');}
  echo json_encode(['success'=>true,'data'=>$config,'version'=>(int)($row['version']??0)]);exit;
 }
 if($method!=='POST'||!in_array($action,['save','activate','apply','rename'],true))throw new InvalidArgumentException('Aksi template tidak valid.');
 $conn->begin_transaction();$conn->query('INSERT IGNORE INTO tm_bod_annual_templates (report_year) VALUES ('.(int)$year.')');
 $q=$conn->prepare('SELECT draft_json,version FROM tm_bod_annual_templates WHERE report_year=? FOR UPDATE');$q->bind_param('i',$year);$q->execute();$row=$q->get_result()->fetch_assoc();$q->close();
 if((int)($data['version']??-1)!==(int)$row['version']){http_response_code(409);throw new InvalidArgumentException('Template diubah dari sesi lain. Muat draf terbaru.');}
 if($action==='rename'){
  $selected=filter_var($data['historyVersion']??null,FILTER_VALIDATE_INT);$name=$data['name']??null;
  if($selected===false||$selected===null||$selected<=0)throw new InvalidArgumentException('Pilih versi history. Nama template bawaan tidak dapat diubah.');
  if(!is_string($name)||trim($name)===''||mb_strlen(trim($name))>100)throw new InvalidArgumentException('Isi nama template 1–100 karakter.');
  $name=trim($name);
  $q=$conn->prepare('SELECT template_json FROM tm_bod_template_versions WHERE report_year=? AND version=? FOR UPDATE');$q->bind_param('ii',$year,$selected);$q->execute();$found=$q->get_result()->fetch_assoc();$q->close();
  if(!$found)throw new InvalidArgumentException('Versi history untuk tahun ini tidak ditemukan.');
  $archived=json_decode($found['template_json'],true,512,JSON_THROW_ON_ERROR);
  if(!is_string($data['originalName']??null)||($archived['name']??'')!==$data['originalName']){http_response_code(409);throw new InvalidArgumentException('Nama versi diubah dari sesi lain. Muat history terbaru.');}
  $archived['name']=$name;$json=json_encode($archived,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
  $q=$conn->prepare('UPDATE tm_bod_template_versions SET template_json=? WHERE report_year=? AND version=?');$q->bind_param('sii',$json,$year,$selected);$q->execute();$q->close();
  $conn->commit();echo json_encode(['success'=>true,'version'=>(int)$row['version'],'name'=>$name]);exit;
 }
 if($action==='save'){
  $config=validateTmBodTemplate($data['config']??null);tmBodBackgrounds($conn,$config,$year);$json=json_encode($config,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
  $q=$conn->prepare("UPDATE tm_bod_annual_templates SET draft_json=?,version=version+1,updated_by='admin 1',updated_at=NOW() WHERE report_year=?");$q->bind_param('si',$json,$year);$q->execute();$q->close();$version=(int)$row['version']+1;
 }else{
  if($action==='apply'){
   $selected=filter_var($data['historyVersion']??null,FILTER_VALIDATE_INT);
   if($selected===false||$selected===null||$selected<0)throw new InvalidArgumentException('Pilih versi history yang valid.');
   if($selected===0&&$year===2026){$historical=file_get_contents(__DIR__.'/assets/tm-bod/template-2026.json');}
   else{$q=$conn->prepare('SELECT template_json FROM tm_bod_template_versions WHERE report_year=? AND version=?');$q->bind_param('ii',$year,$selected);$q->execute();$found=$q->get_result()->fetch_assoc();$q->close();$historical=$found['template_json']??null;}
   if(!$historical)throw new InvalidArgumentException('Versi history untuk tahun ini tidak ditemukan.');
   $config=validateTmBodTemplate(json_decode($historical,true,512,JSON_THROW_ON_ERROR),true);
  }else{
   if(!$row['draft_json'])throw new InvalidArgumentException('Simpan draf terlebih dahulu.');
   $config=validateTmBodTemplate(json_decode($row['draft_json'],true),true);
  }
  tmBodBackgrounds($conn,$config,$year);$json=json_encode($config,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);$version=(int)$row['version']+1;
  $q=$conn->prepare("INSERT INTO tm_bod_template_versions (report_year,version,template_json,activated_by) VALUES (?,?,?,'admin 1')");$q->bind_param('iis',$year,$version,$json);$q->execute();$q->close();
  if($action==='apply'){
   $q=$conn->prepare("UPDATE tm_bod_annual_templates SET active_json=?,draft_json=?,version=?,updated_by='admin 1',updated_at=NOW() WHERE report_year=?");$q->bind_param('ssii',$json,$json,$version,$year);
  }else{$q=$conn->prepare("UPDATE tm_bod_annual_templates SET active_json=?,version=?,updated_by='admin 1',updated_at=NOW() WHERE report_year=?");$q->bind_param('sii',$json,$version,$year);}
  $q->execute();$q->close();
 }
 $conn->commit();echo json_encode(['success'=>true,'version'=>$version]);
}catch(Throwable $e){if($conn){try{$conn->rollback();}catch(Throwable $ignored){}}error_log('TM BOD templates: '.$e->getMessage());if(http_response_code()<400)http_response_code($e instanceof InvalidArgumentException?400:500);echo json_encode(['success'=>false,'message'=>$e instanceof InvalidArgumentException?$e->getMessage():'Template gagal diproses. Periksa database dan log server.']);}finally{if($conn)$conn->close();}
