<?php
require_once __DIR__.'/portal_user_creation.php';
require_once __DIR__.'/account_password.php';
/** Account feature grants augment existing server-enforced data scopes. */
function portalUserNames(): array {return ['gb 1','gb 2','gb 3','gb 4','gb 5','gb 6','ethical','ib','pharma','hce','food','admin 1','admin 2','test 1','direksi'];}
function portalFeatureCatalog(): array {
 $reports=[
 'selling-out'=>['Revenue Konimex Selling Out (RP)','Revenue SO(RP).html',['unit_api','revenue_edp_mnj_api','revenue_so_api','revenue_so_targets_api']],
 'mcm'=>['MCM Konimex Sell In (RP)','MCM KX SI.html',['unit_api','revenue_edp_mnj_api','revenue_so_api','revenue_so_targets_api','biaya_api']],
 'selling-in'=>['Revenue Konimex Selling In (RP)','Revenue KX SI.html',['bod_kx_sell_in_api']],
 'ratio-biaya'=>['Ratio Biaya (Biaya vs Selling in)','Ratio Biaya.html',['bod_kx_sell_in_api','bod_mnj_api','ethical_api']],
 'ratio-rp'=>['RATIO SELL OUT VS SELL IN (RUPIAH)','Ratio Sell Out Sell In (Rupiah).html',['unit_api','revenue_edp_mnj_api','revenue_so_api','revenue_so_targets_api','bod_kx_sell_in_api']],
 'ratio-unit'=>['RATIO SELL OUT VS SELL IN (UNIT)','Ratio Sell Out Sell In (Unit).html',['unit_api','unit_sell_out_targets_api','bod_kx_sell_in_api']],
 'mtm-contribution'=>['MTM Contribution','MTM Contribution.html',['unit_api','revenue_edp_mnj_api','bod_kx_sell_in_api','bod_mnj_api']],
 'unit-in'=>['Revenue Konimex sell in (Unit)','Rev SI(UNIT).html',['unit_api','unit_sell_out_targets_api','bod_kx_sell_in_api']],
 'unit-out'=>['Revenue Konimex Sell Out (Unit)','Rev SO(UNIT).html',['unit_api','unit_sell_out_targets_api','ethical_api']],
 'achievement'=>['Achievement & Growth Sell Out & Sell In (RP & UNIT)','Achievement Growth.html',['unit_api','revenue_edp_mnj_api','revenue_so_api','revenue_so_targets_api','unit_sell_out_targets_api','bod_kx_sell_in_api']],
 'sales-mnj'=>['Sales MNJ','Sales MNJ.html',['mnj_api']],
 'compliance'=>['COMPLIANCE LEVEL','Compliance Level.html',['complaint_report_api']],
 'service-level'=>['Service Level','Service Level.html',['service_level_input_api']],
 'doi-rm'=>['DOI RM - PM','DOI RM PM.html',['doi_rm_chart_api','doi_report_api']],
 'doi-finished'=>['DOI Finished Good (KX & MNJ) Unit','DOI Finished Good.html',['doi_fg_chart_api','doi_report_api']],
 'doi-comparison'=>['DOI FG','DOI FG.html',['doi_comparison_chart_api','doi_report_api']],
 'branch-availability'=>['Branch Availability DOI Total','Branch Availability.html',['branch_availability_report_api']],
 'cost-saving'=>['Cost Saving','Cost Saving.html',['cost_saving_report_api']],
 'upb-konimex'=>['UPB Konimex (RP)','UPB Konimex.html',['upb_bj_report_api','upb_non_bj_report_api','bod_kx_sell_in_api']],
 'upb-mnj'=>['UPB MNJ (RP)','UPB MNJ.html',['upb_distr_report_api','data_pareto_upb_api']],
 'formulation'=>['On Time Formulation','On Time Formulation.html',['daftar_input_api','launch_input_api']],
 'near-ed'=>['NEAR ED','NEAR ED.html',['near_ed_input_api']],
 'human-resources'=>['Sumber Daya Manusia','Sumber Daya Manusia.html',['bod_jml_sdm_input_api','bod_bi_report_api','bod_mnj_api']],
 'department'=>['Ringkasan Bagian','Department.html',['ethical_api','revenue_ibfm_api']],
 'tm'=>['Tinjauan Manajemen BOD','TM BOD.html',['tm_bod_content_api','tm_bod_design_api','tm_bod_templates_api','tm_bod_analysis_api','tm_bod_director_notes_api']]
 ];$out=[];
 foreach($reports as $key=>[$title,$page,$apis])$out['dashboard:'.$key]=['group'=>'Dashboard','label'=>$title,'page'=>$page,'apis'=>$apis];
 foreach(['selling-out','mcm','ratio-rp','achievement'] as $id)$out['dashboard:'.$id]['apis']=array_values(array_unique(array_merge($out['dashboard:'.$id]['apis'],['ethical_api','revenue_ibfm_api','mtm_api','mtm_appendix_api','revenue_edp_mnj_target_api'])));
 $sections=['COST SAVING','IB','ETHICAL','MTM','MNJ','UNIT & Revenue','TARGET UNIT SELL OUT','REVENUE VERSI EDP MNJ Target','BIAYA','TARGET REVENUE','DAFTAR','LAUNCH','SERVICE LEVEL','BOD KX Sell In','BOD MNJ','BOD JML SDM','BOD BI.Opr & BOD BI.SDM','RATIO UPB','UPB BJ kx','UPB non BJ','UPB DISTR','DATA PARETO UPB','complaint - Accident','BRANCH AVAILABILITY','DOI','NEAR ED','TOP 10 NEAR ED','Revenue Konimex Selling Out'];
 foreach($sections as $section)$out['upload:'.$section]=['group'=>'Upload file','label'=>$section==='UNIT & Revenue'?'Realisasi selling out':($section==='TARGET REVENUE'?'TARGET REVENUE SELLING OUT':$section),'section'=>$section];
 foreach(['account:login'=>'Login','menu:upload'=>'Buka halaman Upload File','action:analysis'=>'Tulis dan ubah analisis','action:png'=>'Unduh grafik PNG','action:download'=>'Unduh laporan korporat','files:manage'=>'Kelola File','files:unlock'=>'Buka dan kunci file','settings:users'=>'Kelola User','settings:templates'=>'Ubah password sheet template','action:tm-transfer'=>'Kirim analisis ke TM BOD','action:tm-notes'=>'Catatan Direksi'] as $key=>$label)$out[$key]=['group'=>str_starts_with($key,'settings:')?'Pengaturan':'Fitur','label'=>$label];return $out;
}
function portalUserDefaults(string $user): array {
 $catalog=portalFeatureCatalog();$admin=in_array($user,['admin 1','admin 2','test 1'],true);$out=['account:login','action:png'];
 if($admin){$out=array_merge($out,array_filter(array_keys($catalog),static fn($key)=>str_starts_with($key,'dashboard:')&&$key!=='dashboard:department'),array_filter(array_keys($catalog),static fn($key)=>str_starts_with($key,'upload:')),['menu:upload','action:analysis','action:download']);}
 elseif($user==='direksi')$out=array_merge($out,['dashboard:tm','action:download','action:tm-notes']);
 elseif(in_array($user,['ethical','ib'],true))$out=array_merge($out,['dashboard:department','menu:upload','upload:'.strtoupper($user)]);
 elseif(in_array($user,['pharma','hce','food'],true)||preg_match('/^gb [1-6]$/D',$user))$out=array_merge($out,array_map(static fn($key)=>'dashboard:'.$key,['selling-out','mcm','selling-in','ratio-biaya','ratio-rp','ratio-unit','mtm-contribution','unit-in','unit-out','achievement']),array_map(static fn($s)=>'upload:'.$s,['UNIT & Revenue','BIAYA','TARGET REVENUE','TARGET UNIT SELL OUT','REVENUE VERSI EDP MNJ Target','BOD KX Sell In']),['menu:upload','action:analysis']);
 if(in_array($user,['pharma','hce','food'],true))$out[]='action:download';
 if($user==='admin 2')$out=array_merge($out,['files:manage','files:unlock','settings:users','settings:templates']);if($user==='admin 1')$out[]='action:tm-transfer';return array_values(array_unique($out));
}
function portalUserMaximum(string $user): array {return array_keys(portalFeatureCatalog());}
function portalDefaultUser(string $username): array {if(!in_array($username,portalUserNames(),true))throw new RuntimeException('Akun tidak tersedia.',401);return ['username'=>$username,'role'=>preg_match('/^(gb [1-6]|ethical|ib|hce|food)$/D',$username)?strtoupper($username):($username==='direksi'?'Direksi':($username==='pharma'?'Pharma':'Administrator')),'permissions'=>portalUserDefaults($username),'revision'=>0,'deleted_at'=>null];}
function portalUserQuery($db,string $sql,string $types='',array $values=[]) {$q=$db->prepare($sql);if($types!=='')$q->bind_param($types,...$values);$q->execute();return $q;}
function portalUsersSchema($db): void {$db->query(file_get_contents(__DIR__.'/../database/migrations/2026-12-02-portal-user-credentials.sql'));foreach(explode(';',file_get_contents(__DIR__.'/../database/migrations/2026-12-01-portal-users.sql')) as $sql)if(trim($sql)!=='')$db->query($sql);foreach(portalUserNames() as $name){$user=portalDefaultUser($name);$json=json_encode($user['permissions'],JSON_THROW_ON_ERROR);$q=portalUserQuery($db,'INSERT IGNORE INTO portal_users(username,role,permissions,revision,created_at,updated_at) VALUES (?,?,?,1,NOW(),NOW())','sss',[$name,$user['role'],$json]);$q->close();}}
/** One-time upgrade for existing division accounts; later permission revocations are preserved. */
function portalUpgradeDivisionDownload($db,string $username): void {
 if(!in_array($username,['pharma','hce','food'],true))return;
 $db->begin_transaction();
 try{
  $user=portalLoadUser($db,$username,true);
  if(!empty($user['deleted_at'])||!in_array('account:login',$user['permissions'],true)){$db->commit();return;}
  $q=portalUserQuery($db,"SELECT id FROM portal_user_events WHERE username=? AND action='division-download-v1' LIMIT 1",'s',[$username]);
  $done=$q->get_result()->fetch_assoc();$q->close();
  if(!$done){
   $grants=$user['permissions'];
   if(!in_array('action:download',$grants,true)){
    $grants[]='action:download';$json=json_encode($grants,JSON_THROW_ON_ERROR);
    $q=portalUserQuery($db,'UPDATE portal_users SET permissions=?,revision=revision+1 WHERE username=?','ss',[$json,$username]);$q->close();
   }
   $json=json_encode($grants,JSON_THROW_ON_ERROR);
   $q=portalUserQuery($db,"INSERT INTO portal_user_events(username,actor,action,permissions) VALUES (?,'system','division-download-v1',?)",'ss',[$username,$json]);$q->close();
  }
  $db->commit();
 }catch(Throwable $error){$db->rollback();throw $error;}
}
/** Optional upgrade must not prevent authentication using the stored account grants. */
function portalTryUpgradeDivisionDownload($db,string $username): bool {
 try{portalUpgradeDivisionDownload($db,$username);return true;}
 catch(Throwable $error){
  // Log only exception type/code; never credentials, SQL, hostnames or account data.
  error_log('Upload/login backend: stage division-download-upgrade '.get_class($error).' code '.(int)$error->getCode());
  return false;
 }
}
function portalLoadUser($db,string $username,bool $lock=false): array {
 try{$q=portalUserQuery($db,'SELECT username,role,permissions,revision,deleted_at FROM portal_users WHERE username=?'.($lock?' FOR UPDATE':''),'s',[$username]);$row=$q->get_result()->fetch_assoc();$q->close();}
 catch(mysqli_sql_exception $error){if((int)$error->getCode()!==1146||$lock)throw $error;return portalDefaultUser($username);}
 if(!$row)throw new RuntimeException('Akun tidak tersedia. Silakan login ulang.',401);$row['permissions']=json_decode($row['permissions'],true,512,JSON_THROW_ON_ERROR);if(!is_array($row['permissions'])||!array_is_list($row['permissions'])||array_filter($row['permissions'],static fn($v)=>!is_string($v)))throw new RuntimeException('Pengaturan akses akun tidak valid.');$row['permissions']=array_values(array_intersect($row['permissions'],portalUserMaximum($username)));$row['revision']=(int)$row['revision'];return $row;
}
function portalAssertActive(array $user): void {if(!empty($user['deleted_at'])||!in_array('account:login',$user['permissions'],true))throw new RuntimeException('Akun sudah dihapus atau akses login dinonaktifkan.',401);}
function reportPermission(string $permission): bool {return !isset($GLOBALS['reportUserPermissions'])||in_array($permission,$GLOBALS['reportUserPermissions'],true);}
function assertReportPermission(string $permission): void {if(!reportPermission($permission))throw new RuntimeException('Akses fitur ini tidak diberikan untuk akun Anda.',403);}
function portalPublicAccess(array $user): array {return ['tabs'=>$user['username']==='operation'?['UPB Konimex.html'=>['Rusak Produksi Non barang Jadi']]:[],'username'=>$user['username'],'role'=>$user['role'],'revision'=>$user['revision'],'permissions'=>$user['permissions'],'catalog'=>portalFeatureCatalog()];}
function portalAssertManager(string $actor): void {if(isset($GLOBALS['reportUserPermissions'])){if($actor!==($GLOBALS['reportAccessUser']??''))throw new RuntimeException('Sesi pengelola tidak sesuai.',403);assertReportPermission('settings:users');}elseif($actor!=='admin 2')throw new RuntimeException('Akses Kelola User tidak diberikan.',403);}
function portalValidateGrants(string $username,array $permissions): array {
 $maximum=portalUserMaximum($username);foreach($permissions as $key)if(!is_string($key)||!in_array($key,$maximum,true))throw new InvalidArgumentException('Fitur yang dipilih tidak sesuai lingkup akun ini.');$permissions=array_values(array_unique($permissions));sort($permissions);
 if($username==='admin 2'&&(!in_array('account:login',$permissions,true)||!in_array('settings:users',$permissions,true)))throw new InvalidArgumentException('Akses login dan Kelola User admin 2 harus tetap aktif.');return $permissions;
}
function portalSaveGrants($db,string $actor,string $username,array $permissions,int $revision): array {
 portalAssertManager($actor);$permissions=portalValidateGrants($username,$permissions);$db->begin_transaction();try{$user=portalLoadUser($db,$username,true);if($user['deleted_at'])throw new RuntimeException('User sudah dihapus.',409);if($user['revision']!==$revision)throw new RuntimeException('Akses user telah berubah. Muat ulang sebelum menyimpan.',409);$json=json_encode($permissions,JSON_THROW_ON_ERROR);$q=portalUserQuery($db,'UPDATE portal_users SET permissions=?,revision=revision+1 WHERE username=?','ss',[$json,$username]);$q->close();$q=portalUserQuery($db,"INSERT INTO portal_user_events(username,actor,action,permissions) VALUES (?,?,'save',?)",'sss',[$username,$actor,$json]);$q->close();$db->commit();$user['permissions']=$permissions;$user['revision']++;return $user;}catch(Throwable $e){$db->rollback();throw $e;}
}
function portalDeleteUser($db,string $actor,string $username,int $revision): void {
 portalAssertManager($actor);if($username===$actor||$username==='admin 2')throw new InvalidArgumentException('Akun pengelola ini tidak dapat dihapus.');$db->begin_transaction();try{$user=portalLoadUser($db,$username,true);if($user['revision']!==$revision||$user['deleted_at'])throw new RuntimeException('User telah berubah. Muat ulang daftar user.',409);$q=portalUserQuery($db,'UPDATE portal_users SET deleted_at=NOW(),revision=revision+1 WHERE username=?','s',[$username]);$q->close();foreach(['report_upload_sessions','tm_bod_transfer_sessions'] as $table){try{$q=portalUserQuery($db,'DELETE FROM '.$table.' WHERE username=?','s',[$username]);$q->close();}catch(mysqli_sql_exception $e){if((int)$e->getCode()!==1146)throw $e;}}$q=portalUserQuery($db,"INSERT INTO portal_user_events(username,actor,action) VALUES (?,?,'delete')",'ss',[$username,$actor]);$q->close();$db->commit();}catch(Throwable $e){$db->rollback();throw $e;}
}
function portalAssertEndpoint(string $endpoint,array $data,string $method): void {
 if(!isset($GLOBALS['reportUserPermissions']))return;
 if(($GLOBALS['reportAccessUser']??'')==='operation'){
  if($endpoint==='chart_data_status_api'&&($data['chart']??'')==='upb-konimex'&&strcasecmp(trim((string)($data['tab']??'')),'Rusak Produksi Non barang Jadi')!==0)throw new RuntimeException('Operation hanya dapat membuka tab Rusak Produksi Non Barang Jadi.',403);
  if($method==='GET'&&$endpoint==='upb_bj_report_api')throw new RuntimeException('Akses Barang Jadi tidak diberikan untuk Operation.',403);
  if(in_array($endpoint,['analysis_api','analysis_locks_api'],true)&&isset($data['tab'])&&strcasecmp(trim((string)$data['tab']),'Rusak Produksi Non barang Jadi')!==0)throw new RuntimeException('Tab analisis ini tidak diberikan untuk Operation.',403);
 }
 if($endpoint==='user_access_api'||($endpoint==='upload_files_api'&&($data['action']??'')==='logout'))return;
 if($endpoint==='users_api'){assertReportPermission('settings:users');return;}
 if($endpoint==='report_input_template'&&($data['mode']??'')==='raw_data'){assertReportPermission('files:manage');if(reportRestricted())throw new RuntimeException('Unduhan gabungan hanya tersedia untuk pengelola tanpa batasan GB.',403);return;}
 if($endpoint==='template_settings_api'){assertReportPermission('settings:templates');return;}
 if($endpoint==='upload_files_api'){assertReportPermission('files:manage');if($method==='POST')assertReportPermission('files:unlock');return;}
 $canon=static fn($s)=>$s==='REVENUE VERSI EDP MNJ'?'UNIT & Revenue':(preg_match('/^(NEAR ED|TOP 10 NEAR ED) TW [1-4]$/D',(string)$s,$m)?$m[1]:(string)$s);
 if(in_array($endpoint,['report_input_template','upload_precheck_api','upload_file_detection_api','upload'],true)){
  assertReportPermission('menu:upload');if($endpoint!=='upload_file_detection_api')assertReportPermission('upload:'.$canon($endpoint==='upload'?($data['divisi']??''):($data['section']??'')));return;
 }
 $uploadMap=['cost_saving_input_api'=>'COST SAVING','complaint_input_api'=>'complaint - Accident','branch_availability_input_api'=>'BRANCH AVAILABILITY','doi_input_api'=>'DOI','near_ed_input_api'=>'NEAR ED','daftar_input_api'=>'DAFTAR','launch_input_api'=>'LAUNCH','service_level_input_api'=>'SERVICE LEVEL','bod_jml_sdm_input_api'=>'BOD JML SDM','bod_bi_input_api'=>'BOD BI.Opr & BOD BI.SDM','bod_kx_sell_in_api'=>'BOD KX Sell In','bod_mnj_api'=>'BOD MNJ','biaya_api'=>'BIAYA','mnj_api'=>'MNJ','mtm_appendix_api'=>'MTM','upb_non_bj_input_api'=>'UPB non BJ','upb_bj_input_api'=>'UPB BJ kx','unit_sell_out_targets_api'=>'TARGET UNIT SELL OUT','revenue_so_targets_api'=>'TARGET REVENUE','revenue_edp_mnj_target_api'=>'REVENUE VERSI EDP MNJ Target'];
 if($method==='POST'&&(isset($uploadMap[$endpoint])||$endpoint==='upb_distr_input_api')){assertReportPermission('menu:upload');assertReportPermission('upload:'.($uploadMap[$endpoint]??$canon($data['section']??'')));return;}
 if(in_array($endpoint,['analysis_api','analysis_locks_api'],true)){
  if($method==='POST')assertReportPermission('action:analysis');foreach(portalFeatureCatalog() as $id=>$feature)if(str_starts_with($id,'dashboard:')&&isset($feature['page'])&&reportPermission($id)&&($method==='GET'||strcasecmp($feature['label'],(string)($data['report']??''))===0))return;
  throw new RuntimeException('Akses analisis laporan ini tidak diberikan.',403);
 }
 if($endpoint==='chart_data_status_api'){assertReportPermission('dashboard:'.($data['chart']??''));return;}
 if(in_array($endpoint,['revenue_kx_si_download','tm_bod_download'],true)){assertReportPermission('action:download');assertReportPermission($endpoint==='tm_bod_download'?'dashboard:tm':'dashboard:selling-in');return;}
 if($method==='POST'&&$endpoint==='tm_bod_director_notes_api'){assertReportPermission('action:tm-notes');return;}
 if($method==='POST'&&$endpoint==='tm_bod_analysis_api'){assertReportPermission('action:tm-transfer');return;}
 foreach(portalFeatureCatalog() as $id=>$feature)if(in_array($endpoint,$feature['apis']??[],true)&&reportPermission($id))return;
 if($endpoint==='upb_distr_input_api'&&reportPermission('menu:upload')&&(reportPermission('upload:UPB DISTR')||reportPermission('upload:DATA PARETO UPB')))return;
 if($method==='GET'&&reportPermission('action:download')&&in_array($endpoint,['complaint_report_api','near_ed_input_api','upb_distr_input_api','mtm_api','mtm_appendix_api','revenue_edp_mnj_target_api'],true))return;
 if(isset($uploadMap[$endpoint])&&reportPermission('menu:upload')&&reportPermission('upload:'.$uploadMap[$endpoint]))return;
 // Remaining existing admin-only endpoints retain their own guards, but require a related feature grant.
 if($method==='GET'&&reportPermission('action:download')&&in_array($endpoint,['complaint_report_api','complaint_input_api','doi_report_api','near_ed_input_api','mtm_appendix_api','upb_distr_input_api'],true))return;
 if($endpoint==='ethical_api'&&reportPermission('upload:ETHICAL'))return;
 if($endpoint==='revenue_ibfm_api'&&reportPermission('upload:IB'))return;
 throw new RuntimeException('Akses fitur ini tidak diberikan untuk akun Anda.',403);
}

function portalFilterResponse(string $endpoint,array $payload): array {
 if($endpoint!=='analysis_api'||!is_array($payload['data']??null))return $payload;$notes=[];
 foreach($payload['data'] as $key=>$items){$parts=explode('|',$key);$report=$parts[0];if(($GLOBALS['reportAccessUser']??'')==='operation'&&strcasecmp($report,'UPB Konimex (RP)')===0&&strcasecmp($parts[1]??'','Rusak Produksi Non barang Jadi')!==0)continue;foreach(portalFeatureCatalog() as $id=>$feature)if(str_starts_with($id,'dashboard:')&&strcasecmp($feature['label'],$report)===0&&reportPermission($id)){$notes[$key]=$items;break;}}
 $payload['data']=(object)$notes;return $payload;
}
