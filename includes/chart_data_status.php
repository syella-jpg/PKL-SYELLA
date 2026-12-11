<?php
/** Read-only source availability. Combined Selling Out targets share the saved input snapshot. */
function chartStatusCatalog(): array {
 return [
  'unit'=>['label'=>'UNIT & Revenue','tables'=>['unit_revenue_input_snapshots','UNIT','revenue_edp_mnj'],'policy'=>'latest'],
  'target'=>['label'=>'TARGET SELLING OUT','tables'=>['target_revenue'],'annual'=>true,'selling_out_metric'=>'rev'],
  'unit_target'=>['label'=>'TARGET SELLING OUT','tables'=>['target unit sell out'],'annual'=>true,'selling_out_metric'=>'qty'],
  'ethical'=>['label'=>'ETHICAL','tables'=>['template ethical','ETHICAL'],'policy'=>'latest'],
  'ib'=>['label'=>'IB','tables'=>['revenue_ibfm'],'policy'=>'before_or_after'],
  'mtm'=>['label'=>'MTM','tables'=>['MTM'],'policy'=>'before'],
  'biaya'=>['label'=>'BIAYA','tables'=>['biaya_uploads'],'policy'=>'latest'],
  'bod_mnj'=>['label'=>'BOD MNJ','tables'=>['BOD MNJ','bod_mnj_files'],'policy'=>'latest'],
  'bod_kx'=>['label'=>'BOD KX Sell In','tables'=>['bod_kx_sell_in_monthly'],'policy'=>'exact'],
  'bod_kx_target'=>['label'=>'TARGET BOD KX Sell In','tables'=>['BOD KX SELL IN target'],'annual'=>true],
  'mnj'=>['label'=>'MNJ','tables'=>['mnj_input_files'],'policy'=>'latest'],
  'cost'=>['label'=>'COST SAVING','tables'=>['cost saving'],'policy'=>'before','cross_year'=>true],
  'branch'=>['label'=>'BRANCH AVAILABILITY','tables'=>['branch availability','branch_availability_input'],'policy'=>'before','cross_year'=>true],
  'doi'=>['label'=>'DOI','tables'=>['DOI'],'policy'=>'exact'],
  'service'=>['label'=>'SERVICE LEVEL','tables'=>['service_level_input'],'policy'=>'before_or_after'],
  'upb_bj'=>['label'=>'UPB BJ kx','tables'=>['upb bj kx','upb_bj_input_files'],'policy'=>'latest'],
  'upb_non'=>['label'=>'UPB non BJ','tables'=>['upb_non_bj_month_coverage','upb non bj'],'policy'=>'before'],
  'upb_distr'=>['label'=>'UPB DISTR','tables'=>['upb distr'],'policy'=>'before'],
  'pareto'=>['label'=>'DATA PARETO UPB','tables'=>['data pareto upb'],'policy'=>'before'],
  'sdm'=>['label'=>'BOD JML SDM','tables'=>['bod_jml_sdm_input'],'policy'=>'exact'],
  'bod_bi'=>['label'=>'BOD BI.Opr & BOD BI.SDM','tables'=>['bod bi opr sdm'],'policy'=>'before'],
  'daftar'=>['label'=>'DAFTAR','tables'=>['daftar'],'policy'=>'before'],
  'launch'=>['label'=>'LAUNCH','tables'=>['launch_input'],'policy'=>'before']
 ];
}
function chartStatusDependencies(string $chart,string $tab,bool $pharma=false): array {
 $tab=strtoupper(trim($tab));$groups=['unit','target'];
 if(in_array($tab,['ETHICAL'],true))$groups=['ethical'];
 elseif(in_array($tab,['INTERNATIONAL BUSINESS','IB','EBITDA IB'],true))$groups=['ib'];
 elseif($tab==='MTM')$groups=['mtm'];
 elseif($tab==='CORPORATE')$groups=['unit','target','ethical','ib'];
 $map=[
  'selling-out'=>$groups,
  'mcm'=>in_array($tab,['ETHICAL','EBITDA IB'],true)?array_merge($groups,['biaya']):['unit','target','biaya'],
  'selling-in'=>['bod_kx','bod_kx_target'],
  'unit-out'=>array_merge(['unit','unit_target'],$tab==='ETHICAL'?['ethical']:[]),
  'unit-in'=>['unit','unit_target','bod_kx'],
  'ratio-biaya'=>array_merge(['bod_mnj','bod_kx','bod_kx_target'],$tab==='ETHICAL'?['ethical']:[]),
  'ratio-rp'=>array_merge($groups,['bod_kx']),
  'ratio-unit'=>['unit','unit_target','bod_kx'],
  'mtm-contribution'=>['unit','bod_kx','bod_mnj'],
  'achievement'=>array_merge($groups,['unit_target','bod_kx']),
  'sales-mnj'=>['mnj'], 'service-level'=>['service'], 'doi-rm'=>['doi'], 'doi-finished'=>['doi'], 'doi-comparison'=>['doi'], 'branch-availability'=>['branch'], 'cost-saving'=>['cost'],
  'upb-konimex'=>array_merge(['bod_kx'],$tab==='BARANG JADI'?['upb_bj']:($tab==='RUSAK PRODUKSI NON BARANG JADI'?['upb_non']:['upb_bj','upb_non'])),
  'upb-mnj'=>['upb_distr','pareto'],
  'formulation'=>$tab==='PRODUCT LAUNCH'?['launch']:['daftar'],
  'human-resources'=>$tab==='JUMLAH SDM'?['sdm']:($tab==='BIAYA PROMOSI (RP. 000)'?['bod_mnj']:['bod_bi'])
 ];
 if(!isset($map[$chart]))throw new InvalidArgumentException('Dashboard tidak dikenali.');
 $ids=array_values(array_unique($map[$chart]));
 if($pharma){$allowed=['unit','target','unit_target','biaya','bod_kx','bod_kx_target'];$ids=array_values(array_intersect($ids,$allowed));if(!in_array($chart,['selling-out','mcm','selling-in','unit-out','unit-in','ratio-biaya','ratio-rp','ratio-unit','mtm-contribution','achievement'],true))throw new RuntimeException('Dashboard tidak tersedia untuk akun ini.',403);}
 return $ids;
}
function chartStatusRows($db,string $sql,string $types,array $values): array {
 if(!preg_match('/^SELECT\s/i',$sql))throw new LogicException('Status sumber hanya boleh membaca metadata.');
 try{$q=$db->prepare($sql);$q->bind_param($types,...$values);$q->execute();try{return $q->get_result()->fetch_all(MYSQLI_ASSOC);}finally{$q->close();}}
 catch(mysqli_sql_exception $e){if((int)$e->getCode()===1146)return [];throw $e;}
}
/** Legacy availability uses identifiers and periods; combined target availability checks its own fields. */
function chartStatusGb(): ?int {return function_exists('reportRoleUser')&&preg_match('/^gb ([1-6])$/D',reportRoleUser(),$m)?(int)$m[1]:null;}
function chartStatusGbPredicate(string $table,array $names,array $spec): ?string {
 $gb=chartStatusGb();if($gb===null)return '';
 if($table==='report_upload_files')return " AND section='BIAYA · GB ".$gb."' AND has_upload=1";
 if(in_array('gb',$names,true))return " AND gb IN ('".$gb."','GB ".$gb."')";
 if($table==='target_revenue'&&in_array('product',$names,true))return " AND product LIKE '% | GB ".$gb." | %'";
 if(in_array('product',$names,true))return " AND LOWER(TRIM(product)) IN ('gb".$gb."','gb ".$gb."','exist gb ".$gb."','np gb ".$gb."')";
 return in_array($spec['label']??'',['UNIT & Revenue','TARGET SELLING OUT','TARGET REVENUE','TARGET UNIT SELL OUT','BIAYA','BOD KX Sell In','TARGET BOD KX Sell In'],true)?null:'';
}
function chartStatusSellingOutTargets($db,int $year): array {
 static $cache=[];$key=spl_object_id($db).':'.$year;
 require_once __DIR__.'/selling_out_combined_targets.php';
 return $cache[$key]??=sellingOutCombinedTargetTotals(loadSellingOutCombinedTargets($db,$year));
}
function chartStatusAvailable($db,array $spec,string $year): array {
 $periods=[];$annual=false;
 if(isset($spec['selling_out_metric'])){
  $totals=chartStatusSellingOutTargets($db,(int)$year);$gb=chartStatusGb();
  foreach($totals as $group=>$metrics){if($gb!==null&&(string)$group!==(string)$gb)continue;foreach($metrics[$spec['selling_out_metric']]['total'] as $value)if($value!==null){$annual=true;break 2;}}
 }
 if(chartStatusGb()!==null){if(($spec['label']??'')==='UNIT & Revenue')$spec['tables']=['UNIT','revenue_edp_mnj'];if(($spec['label']??'')==='BIAYA')$spec['tables']=['report_upload_files','biaya'];}
 foreach($spec['tables'] as $table){
  $columns=chartStatusRows($db,'SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?','s',[$table]);$names=array_map(static fn($r)=>strtolower((string)(array_values($r)[0]??'')),$columns);
  $scope=chartStatusGbPredicate($table,$names,$spec);if($scope===null){continue;}
  if($table==='MTM')$scope.=" AND filename IS NOT NULL AND base64 IS NOT NULL AND payload IS NOT NULL";
  if($table==='upb_non_bj_month_coverage'){
   $selected=$spec['_selected_period']??($year.'-12');if(!preg_match('/^'.preg_quote($year,'/').'-(0[1-9]|1[0-2])$/D',$selected))throw new InvalidArgumentException('Periode status tidak valid.');
   $scope.=" AND has_data=1 AND report_period=(SELECT MAX(report_period) FROM `upb non bj` WHERE report_period BETWEEN '".$year."-01' AND '".$selected."')";
  }
  $column=in_array('data_period',$names,true)?'data_period':(in_array('source_period',$names,true)?'source_period':(in_array('report_period',$names,true)?'report_period':null));
  if($column){$rows=chartStatusRows($db,'SELECT DISTINCT `'.$column.'` AS source_period FROM `'.$table.'` WHERE `'.$column.'` BETWEEN ? AND ?'.$scope,'ss',[!empty($spec['cross_year'])?'2000-01':$year.'-01',$year.'-12']);foreach($rows as $r)if(preg_match(!empty($spec['cross_year'])?'/^20\d{2}-(0[1-9]|1[0-2])$/D':'/^'.$year.'-(0[1-9]|1[0-2])$/D',(string)$r['source_period']))$periods[]=$r['source_period'];}
  else{
   $yearColumn=in_array('report_year',$names,true)?'report_year':(in_array('periode_tahun',$names,true)?'periode_tahun':null);
   if($yearColumn){$rows=chartStatusRows($db,'SELECT DISTINCT `'.$yearColumn.'` AS source_year FROM `'.$table.'` WHERE `'.$yearColumn.'`=?'.$scope,'s',[$year]);$annual=$annual||!empty($rows);}
   elseif($table==='target_revenue'&&in_array('product',$names,true)){$rows=chartStatusRows($db,'SELECT 1 AS available FROM `target_revenue` WHERE product LIKE ?'.$scope.' LIMIT 1','s',[$year.' | %']);$annual=$annual||!empty($rows);}
  }
 }
 return ['periods'=>array_values(array_unique($periods)),'year_only'=>$annual];
}
/** Availability is distinct from provenance: never claim a latest upload was used by a chart. */
function chartStatusDescribe(array $spec,string $period,array $available): array {
 $periods=$available['periods'];sort($periods);$annual=!empty($spec['annual']);
 $base=['label'=>$spec['label'],'period'=>$period,'source_period'=>null,'latest_period'=>$periods?max($periods):null,'annual'=>$annual];
 if($annual)return array_merge($base,['state'=>($periods||$available['year_only'])?'complete':'missing']);
 if(in_array($period,$periods,true))return array_merge($base,['state'=>'complete','source_period'=>$period]);
 $past=array_values(array_filter($periods,static fn($p)=>$p<$period));$policy=$spec['policy']??'before';
 $source=$policy==='latest'?($periods?max($periods):null):($policy==='exact'?null:($past?max($past):($policy==='before_or_after'&&$periods?min($periods):null)));
 // A later cumulative upload covers the selected month, but an exact-only source does not.
 if($source!==null)return array_merge($base,['state'=>$source>$period?'complete':'stale','source_period'=>$source]);
 if($available['year_only'])return array_merge($base,['state'=>'unverified']);
 return array_merge($base,['state'=>'missing']);
}
function chartDataStatus($db,string $chart,string $tab,string $period,bool $pharma=false): array {
 if(!preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/D',$period,$m))throw new InvalidArgumentException('Periode laporan tidak valid.');
 $catalog=chartStatusCatalog();$out=[];
 foreach(chartStatusDependencies($chart,$tab,$pharma) as $id){$spec=$catalog[$id];$spec['_selected_period']=$period;$row=chartStatusDescribe($spec,$period,chartStatusAvailable($db,$spec,$m[1]));$row['id']=$id;$out[]=$row;
  if(in_array($chart,['doi-rm','doi-finished'],true)){$month=(int)$m[2];$prior=sprintf('%04d-%02d',$month===1?(int)$m[1]-1:(int)$m[1],$month===1?12:$month-1);$older=chartStatusDescribe($spec,$prior,chartStatusAvailable($db,$spec,substr($prior,0,4)));$older['id']=$id.'-previous';$older['label']='DOI — bulan sebelumnya';$out[]=$older;}
 }
 return $out;
}
