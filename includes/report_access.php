<?php
require_once __DIR__.'/portal_users.php';
/** Shared, server-enforced Pharma scope. No workbook or database contents logged. */
function reportRoleUser(): string {return strtolower(trim($GLOBALS['reportAccessUser']??''));}
function reportDepartmentUser(string $user): bool {return (bool)preg_match('/^(?:gb [1-6]|ethical|ib)$/D',strtolower(trim($user)));}
function reportRestricted(): bool {return reportIsPharma()||in_array(reportRoleUser(),['ethical','ib'],true);}
function reportIsPharma(): bool {return in_array(reportRoleUser(),['pharma','hce','food'],true)||(bool)preg_match('/^gb [1-6]$/D',reportRoleUser());}
function reportInputGbs(): array {return preg_match('/^gb ([1-6])$/D',reportRoleUser(),$m)?[(int)$m[1]]:(['pharma'=>[1,4],'hce'=>[2,3],'food'=>[5,6]][reportRoleUser()]??range(1,6));}
function reportGbGroups(): array {return array_map(static fn($n)=>'gb'.$n,reportInputGbs());}
function reportGbSql(string $field='gb',bool $labels=false): string {return ' AND '.$field.' IN ('.($labels?implode(',',array_map(static fn($n)=>"'".$n."','GB ".$n."'",reportInputGbs())):implode(',',reportInputGbs())).')';}
function reportLoginValid($user,$password): bool {return is_string($user)&&is_string($password)&&(in_array($user,['hce','food'],true)?hash_equals(strtoupper($user),$password):(reportDepartmentUser($user)?hash_equals('test',$password):(in_array($user,['admin 1','admin 2','test 1','direksi','pharma'],true)&&hash_equals($user,$password))));}
function reportAllowedTabs(): array {if(reportRoleUser()==='hce')return ['HCE','GB 2','GB 3'];if(reportRoleUser()==='food')return ['FOOD','BISKUIT','CANDY','GB 5','GB 6'];if(reportRoleUser()==='ethical')return ['ETHICAL'];if(reportRoleUser()==='ib')return ['INTERNATIONAL BUSINESS','IB','EBITDA IB'];$gb=reportInputGbs()[0];return in_array($gb,[1,4],true)?['PHARMA','FARMASI']:(in_array($gb,[2,3],true)?['HCE']:['FOOD','BISKUIT','CANDY']);}
function reportRoleUploads(): array {if(isset($GLOBALS['reportUserPermissions'])){if(!reportPermission('menu:upload'))return [];$out=[];foreach(portalFeatureCatalog() as $key=>$feature)if(isset($feature['section'])&&reportPermission($key))$out[]=$feature['section'];if(in_array('UNIT & Revenue',$out,true))$out[]='REVENUE VERSI EDP MNJ';return $out;}$base= in_array(reportRoleUser(),['ethical','ib'],true)?[strtoupper(reportRoleUser())]:reportPharmaUploads();return array_values(array_filter($base,static fn($s)=>reportPermission('menu:upload')&&reportPermission('upload:'.($s==='REVENUE VERSI EDP MNJ'?'UNIT & Revenue':$s))));}
function reportPharmaReports(): array {return [
 'Revenue Konimex Selling Out (RP)','MCM Konimex Sell In (RP)','Revenue Konimex Selling In (RP)','Ratio Biaya (Biaya vs Selling in)',
 'RATIO SELL OUT VS SELL IN (RUPIAH)','RATIO SELL OUT VS SELL IN (UNIT)','MTM Contribution','Revenue Konimex sell in (Unit)',
 'Revenue Konimex Sell Out (UNIT)','Achievement & Growth Sell Out & Sell In (RP & UNIT)'];}
function reportPharmaTab(string $report,string $tab): bool {if(isset($GLOBALS['reportUserPermissions'])&&!in_array(strtoupper($report),array_map('strtoupper',reportPharmaReports()),true)){foreach(portalFeatureCatalog() as $id=>$feature)if(str_starts_with($id,'dashboard:')&&strcasecmp($feature['label'],$report)===0&&reportPermission($id))return true;return false;}return in_array(strtoupper($report),array_map('strtoupper',reportPharmaReports()),true)&&in_array(strtoupper(trim($tab)),reportAllowedTabs(),true);}
function reportPharmaUploads(): array {return ['UNIT & Revenue','REVENUE VERSI EDP MNJ','BIAYA','TARGET REVENUE','TARGET UNIT SELL OUT','REVENUE VERSI EDP MNJ Target','BOD KX Sell In'];}
function reportGb($value): ?int {
 $value=strtoupper(trim((string)$value));
 if(preg_match('/^(?:GB\s*)?([1-6])$/D',$value,$m)||preg_match('/^(?:EXISTING|NEW|GB|EXIST GB |NP GB |CATEGORY|NONTARGET)([1-6])(?:[ABCD])?$/D',$value,$m))return (int)$m[1];
 return null;
}
function reportPharmaRows(array $rows,string $field,bool $reject=false): array {
 $allowed=[];foreach($rows as $row){$gb=reportGb($row[$field]??'');if(in_array($gb,reportInputGbs(),true))$allowed[]=$row;elseif($reject)throw new InvalidArgumentException('File memuat data di luar GB yang diizinkan untuk akun ini.');}
 return $allowed;
}
function reportPharmaFilter(string $endpoint,array $payload): array {
 if(($payload['success']??true)===false||$endpoint==='chart_data_status_api')return $payload;
 if(!in_array($endpoint,['analysis_api','biaya_api','revenue_so_targets_api','unit_sell_out_targets_api','revenue_edp_mnj_target_api','bod_kx_sell_in_api','unit_api','revenue_so_api','revenue_edp_mnj_api'],true))return $payload;
 if($endpoint==='analysis_api'){
  $notes=[];foreach($payload['data']??[] as $key=>$items){$parts=explode('|',$key);if(count($parts)===3&&reportPharmaTab($parts[0],$parts[1]))$notes[$key]=$items;}$payload['data']=(object)$notes;return $payload;
 }
 if(!in_array($endpoint,['biaya_api','revenue_so_targets_api','unit_api','revenue_so_api','revenue_edp_mnj_api','revenue_edp_mnj_target_api','unit_sell_out_targets_api','bod_kx_sell_in_api'],true))return $payload;
 if($endpoint==='biaya_api'){
  foreach(['target','actual'] as $kind)if(isset($payload['data'][$kind]))$payload['data'][$kind]=array_intersect_key($payload['data'][$kind],array_flip(array_merge(array_map(static fn($n)=>'existing'.$n,reportInputGbs()),array_map(static fn($n)=>'new'.$n,reportInputGbs()))));return $payload;
 }
 if($endpoint==='revenue_so_targets_api'){
  if(isset($payload['data']['rows']))$payload['data']['rows']=reportPharmaRows($payload['data']['rows'],'code');return $payload;
 }
 $field=in_array($endpoint,['unit_sell_out_targets_api','revenue_edp_mnj_target_api','bod_kx_sell_in_api'],true)?'product':'gb';
 foreach(['data','targets'] as $key)if(isset($payload[$key])&&is_array($payload[$key])&&array_is_list($payload[$key]))$payload[$key]=reportPharmaRows($payload[$key],$field);
 if(isset($payload['total'],$payload['data'])&&is_array($payload['data']))$payload['total']=count($payload['data']);return $payload;
}
function assertReportRoleEndpoint(string $endpoint,array $data,string $method): void {
 if(in_array(reportRoleUser(),['pharma','hce','food'],true)&&!in_array($endpoint,['user_access_api','users_api','chart_data_status_api','upload','upload_precheck_api','report_input_template','upload_file_detection_api','upload_files_api','unit_api','revenue_so_api','revenue_edp_mnj_api','revenue_so_targets_api','revenue_edp_mnj_target_api','unit_sell_out_targets_api','biaya_api','bod_kx_sell_in_api','bod_mnj_api','analysis_api','analysis_locks_api'],true))throw new RuntimeException('Endpoint di luar lingkup divisi akun ini.',403);
 if(in_array($endpoint,['user_access_api','users_api'],true)){if($endpoint==='users_api')portalAssertManager(reportRoleUser());return;}
 if(in_array(reportRoleUser(),['pharma','hce','food'],true)){
  if($endpoint==='chart_data_status_api'&&!in_array(strtoupper(trim((string)($data['tab']??''))),reportAllowedTabs(),true))throw new RuntimeException('Tab di luar lingkup divisi akun ini.',403);
  if(in_array($endpoint,['upload','upload_precheck_api','report_input_template'],true)&&!in_array($data[$endpoint==='upload'?'divisi':'section']??'',reportPharmaUploads(),true))throw new RuntimeException('Bagian di luar lingkup divisi akun ini.',403);
 }
 if(isset($GLOBALS['reportUserPermissions'])){
  if(reportIsPharma()&&$method==='GET'&&in_array($endpoint,['upload','bod_kx_sell_in_api'],true)&&($data['download']??false))throw new RuntimeException('Unduhan sumber lengkap tidak tersedia untuk lingkup GB.',403);
  if($endpoint==='revenue_kx_si_download'&&reportIsPharma())throw new RuntimeException('Gunakan unduhan laporan khusus divisi dari dashboard.',403);
  if($endpoint==='report_input_template'&&$method!=='GET')throw new RuntimeException('Template hanya dapat diunduh melalui GET.',403);
  if(in_array($endpoint,['analysis_api','analysis_locks_api'],true)&&$method==='POST'&&reportIsPharma()&&in_array(strtoupper((string)($data['report']??'')),array_map('strtoupper',reportPharmaReports()),true)&&!reportPharmaTab((string)($data['report']??''),(string)($data['tab']??'')))throw new RuntimeException('Analisis hanya untuk bagian akun ini.',403);
  return;
 }
 if(!reportRestricted())return;
  if($endpoint==='upload_files_api'&&($data['action']??'')==='logout')return;
  if($endpoint==='upload'&&$method==='POST'&&!in_array($data['divisi']??'',reportRoleUploads(),true))throw new RuntimeException('Bagian upload tidak diizinkan untuk akun ini.',403);
  if(reportIsPharma()&&$endpoint==='bod_mnj_api'&&$method==='GET')return;
  $allowed=['chart_data_status_api','upload','upload_precheck_api','report_input_template','upload_file_detection_api','unit_api','revenue_so_api','revenue_edp_mnj_api','revenue_so_targets_api','revenue_edp_mnj_target_api','unit_sell_out_targets_api','biaya_api','bod_kx_sell_in_api','analysis_api','analysis_locks_api'];
  if(in_array(reportRoleUser(),['ethical','ib'],true))$allowed=['upload','upload_precheck_api','report_input_template','upload_file_detection_api',reportRoleUser()==='ethical'?'ethical_api':'revenue_ibfm_api'];
  if(!in_array($endpoint,$allowed,true))throw new RuntimeException('Akun ini tidak mempunyai akses ke bagian ini.',403);
  if(in_array($endpoint,['analysis_api','analysis_locks_api'],true)&&$method==='POST'&&!reportPharmaTab((string)($data['report']??''),(string)($data['tab']??'')))throw new RuntimeException('Analisis hanya tersedia untuk bagian akun ini.',403);
  if($endpoint==='report_input_template'&&$method!=='GET')throw new RuntimeException('Template hanya dapat diunduh melalui GET.',403);
  if($endpoint==='upload_precheck_api'&&!in_array($data['section']??'',reportRoleUploads(),true))throw new RuntimeException('Pemeriksaan file ini tidak diizinkan untuk akun ini.',403);
  if($endpoint==='report_input_template'&&!in_array($data['section']??'',reportRoleUploads(),true))throw new RuntimeException('Template ini tidak diizinkan untuk akun ini.',403);
  if($method==='GET'&&in_array($endpoint,['upload','bod_kx_sell_in_api'],true)&&($data['download']??false))throw new RuntimeException('Unduhan lengkap tidak tersedia untuk pharma.',403);
  if($endpoint==='chart_data_status_api'&&!in_array(strtoupper(trim((string)($data['tab']??''))),reportAllowedTabs(),true))throw new RuntimeException('Tab status data tidak diizinkan untuk akun ini.',403);
}
function enforceReportAccess(string $endpoint): void {
 $origin=$_SERVER['HTTP_ORIGIN']??'';if(in_array($origin,['null','http://localhost:8000','http://127.0.0.1:8000'],true)){header('Access-Control-Allow-Origin: '.$origin);header('Vary: Origin');header('Access-Control-Allow-Headers: Content-Type, Authorization');header('Access-Control-Allow-Methods: GET, POST, OPTIONS');}
 if(($_SERVER['REQUEST_METHOD']??'GET')==='OPTIONS'){if(in_array($origin,['null','http://localhost:8000','http://127.0.0.1:8000'],true))header('Access-Control-Max-Age: 86400');http_response_code(204);exit;}
 if(isset($GLOBALS['reportAccessUser']))return;
 $json=str_contains(strtolower($_SERVER['CONTENT_TYPE']??''),'application/json')?json_decode(file_get_contents('php://input'),true):[];
 $data=array_merge($_GET,is_array($json)?$json:[],$_POST);
 if(in_array($endpoint,['upload_files_api','tm_bod_analysis_api'],true)&&($data['action']??'')==='login')return;
 try{
  require_once __DIR__.'/database.php';require_once __DIR__.'/upload_file_locks.php';
  $auth=$_SERVER['HTTP_AUTHORIZATION']??'';$token=preg_match('/^Bearer ([a-f0-9]{64})$/D',$auth,$m)?$m[1]:(string)($data['upload_token']??$_COOKIE['konimex_report_session']??'');
  if($token==='')throw new RuntimeException('Silakan login untuk mengakses laporan.',401);
  $authStarted=hrtime(true);
  $db=openReportConnection();$authenticated=false;try{
   try{$user=uploadSessionUser($db,$token);}catch(Throwable $error){
    if(!str_starts_with($endpoint,'tm_bod_'))throw $error;
    $hash=hash('sha256',$token);$q=$db->prepare('SELECT username FROM tm_bod_transfer_sessions WHERE token_hash=? AND expires_at>NOW()');$q->bind_param('s',$hash);$q->execute();$record=$q->get_result()->fetch_assoc();$q->close();if(!$record)throw $error;$user=$record['username'];
   }
   $account=portalLoadUser($db,$user);portalAssertActive($account);
   $authenticated=true;
  }finally{
   if($authenticated)$GLOBALS['reportAuthenticatedConnection']=$db;
   else $db->close();
  }
  header('Server-Timing: auth;dur='.round((hrtime(true)-$authStarted)/1000000,2),false);
  $GLOBALS['reportAccessUser']=$user;$GLOBALS['reportUserPermissions']=$account['permissions'];$GLOBALS['reportUserAccess']=portalPublicAccess($account);portalAssertEndpoint($endpoint,$data,$_SERVER['REQUEST_METHOD']??'GET');
  if($endpoint==='analysis_api')ob_start(static function($body)use($endpoint){$payload=json_decode($body,true);return is_array($payload)?json_encode(portalFilterResponse($endpoint,$payload),JSON_UNESCAPED_UNICODE):$body;});
  if(!reportRestricted())return;
  assertReportRoleEndpoint($endpoint,$data,$_SERVER['REQUEST_METHOD']??'GET');
  if($endpoint!=='report_input_template'&&(!in_array(reportRoleUser(),['ethical','ib'],true)||$endpoint==='analysis_api'))ob_start(static function($body)use($endpoint){$payload=json_decode($body,true);return is_array($payload)?json_encode(reportPharmaFilter($endpoint,$payload),JSON_UNESCAPED_UNICODE):$body;});
 }catch(Throwable $e){http_response_code(in_array((int)$e->getCode(),[401,403],true)?(int)$e->getCode():401);header('Content-Type: application/json; charset=utf-8');echo json_encode(['success'=>false,'message'=>in_array((int)$e->getCode(),[401,403],true)?$e->getMessage():'Sesi tidak dapat diperiksa. Silakan login ulang.']);exit;}
}
