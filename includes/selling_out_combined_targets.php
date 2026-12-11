<?php
require_once __DIR__.'/unit_revenue_input_template.php';
/** The latest saved combined template is authoritative for each included GB's annual target. */
function loadSellingOutCombinedTargets($db,int $year): array {
 try{$q=$db->prepare('SELECT report_period,payload FROM unit_revenue_input_snapshots WHERE report_period BETWEEN ? AND ? ORDER BY updated_at DESC,report_period DESC');$first=$year.'-01';$last=$year.'-12';$q->bind_param('ss',$first,$last);$q->execute();try{$rows=$q->get_result()->fetch_all(MYSQLI_ASSOC);}finally{$q->close();}}
 catch(mysqli_sql_exception $e){if((int)$e->getCode()!==1146)throw $e;$rows=[];}
 $groups=[];$records=[];
 foreach($rows as $row){$json=gzdecode($row['payload']);if($json===false)throw new RuntimeException('Riwayat Selling Out tidak valid.');$saved=json_decode($json,true,512,JSON_THROW_ON_ERROR);$candidate=[];
  foreach($saved as $record)if(($record['target_schema']??'')==='SELLING_OUT_V3'&&normalizeUnitRevenueGroup($record['gb']??'')!==null)$candidate[(string)$record['gb']][]=$record;
  foreach($candidate as $gb=>$items)if(!isset($groups[$gb])){$groups[$gb]=true;array_push($records,...$items);}
  if(count($groups)===7)break;
 }
 return applySellingOutEthicalMasterTargets($records,loadSellingOutEthicalMasterTargets($db,$year));
}
/** Uploaded ETHICAL is authoritative for its annual UNIT/HNA targets, including explicit blanks. */
function loadSellingOutEthicalMasterTargets($db,int $year): array {
 try{
  $q=$db->prepare('SELECT kind,month,unit_target,hna_target FROM `ethical HNA dan UNIT` WHERE report_year=?');
  $q->bind_param('i',$year);$q->execute();$rows=$q->get_result()->fetch_all(MYSQLI_ASSOC);$q->close();
 }catch(mysqli_sql_exception $error){if((int)$error->getCode()===1146)return [];throw $error;}
 $records=[];
 foreach($rows as $row){
  $month=(int)$row['month']-1;$category=$row['kind'];
  if($month<0||$month>11||!in_array($category,['existing','streamline','new','np_previous','np_current'],true))continue;
  $kind=in_array($category,['existing','streamline'],true)?'existing':'new';
  if(!isset($records[$kind]))$records[$kind]=[
   'gb'=>'ET','product_code'=>'ETHICAL-SOURCE-'.strtoupper($kind),'principal_product_code'=>'',
   'product_name'=>'TARGET ETHICAL — '.($kind==='new'?'NP':'EXISTING'),'kategori'=>$kind==='new'?'D':'E',
   'qty'=>array_fill(0,12,null),'rev'=>array_fill(0,12,null),
   'target_qty'=>array_fill(0,12,null),'target_rev'=>array_fill(0,12,null),
   'target_schema'=>'SELLING_OUT_V3','target_only'=>true,'ethical_master'=>true
  ];
  foreach(['unit_target'=>'target_qty','hna_target'=>'target_rev'] as $field=>$destination){
   $value=$row[$field]??null;if($value===null)continue;
   if(!is_numeric($value)||!is_finite((float)$value)||(float)$value<0)throw new RuntimeException('Target sumber ETHICAL tidak valid.');
   $records[$kind][$destination][$month]=($records[$kind][$destination][$month]??0)+(float)$value;
  }
 }
 return array_values($records);
}
/** Retain Selling Out actuals while replacing only copied ETHICAL targets. */
function applySellingOutEthicalMasterTargets(array $records,array $baseline): array {
 $master=array_values(array_filter($baseline,static fn($r)=>!empty($r['ethical_master'])&&(string)($r['gb']??'')==='ET'));
 if(!$master)return $records;
 $records=mergeSellingOutTargetHistory($records,$master);
 // Group sentinels are metadata, never a second set of target values.
 return $records;
}
function sellingOutCombinedTargetTotals(array $records): array {
 $totals=[];
 foreach($records as $r){if(($r['target_schema']??'')!=='SELLING_OUT_V3')continue;$gb=(string)$r['gb'];$category=$r['kategori']??'A';$kind=$category==='NON TARGET'?'nonTarget':(in_array($category,['D','NP'],true)?'new':'existing');
  if(!isset($totals[$gb]))foreach(['qty','rev'] as $metric)foreach(['existing','new','total','A','B','C','D','nonTarget'] as $key)$totals[$gb][$metric][$key]=array_fill(0,12,null);
  if(($r['__kind']??'')==='selling_out_target_group')continue;
  foreach(['qty'=>'target_qty','rev'=>'target_rev'] as $metric=>$field){$values=$r[$field]??[];if(count($values)!==12)throw new RuntimeException('TARGET harus berisi dua belas bulan.');foreach($values as $m=>$v){if($v===null)continue;if(!is_numeric($v)||!is_finite((float)$v)||(float)$v<0)throw new RuntimeException('Target tidak valid.');$cat=in_array($category,['A','B','C','D'],true)?$category:($category==='ABC'?'A':'nonTarget');foreach($category==='NON TARGET'?['nonTarget']:array_unique([$kind,'total',$cat]) as $key)$totals[$gb][$metric][$key][$m]=($totals[$gb][$metric][$key][$m]??0)+(float)$v;}}
 }
 return $totals;
}
function overlaySellingOutUnitTargets(array $legacy,array $records,int $year): array {
 $totals=sellingOutCombinedTargetTotals($records);$replaced=array_map(static fn($gb)=>$gb==='ET'?'ethical':'gb'.$gb,array_keys($totals));$out=array_values(array_filter($legacy,static fn($r)=>!in_array($r['product'],$replaced,true)));
 foreach($totals as $gb=>$parts)foreach(['existing','new'] as $kind)foreach($parts['qty'][$kind] as $m=>$v)$out[]=['report_year'=>$year,'product'=>$gb==='ET'?'ethical':'gb'.$gb,'kind'=>$kind,'month'=>$m+1,'units'=>$v];return $out;
}
function overlaySellingOutRevenueTargets(array $legacy,array $records): array {
 $totals=sellingOutCombinedTargetTotals($records);$out=array_values(array_filter($legacy,static function($r)use($totals){if(preg_match('/^(?:category|existing|new|nonTarget)([1-6])/',$r['code'],$m))return !isset($totals[$m[1]]);if(str_starts_with($r['code'],'ethical'))return !isset($totals['ET']);return true;}));
 foreach($totals as $gb=>$parts){if($gb==='ET'){foreach(['existing'=>'ethicalExisting','new'=>'ethicalNew','total'=>'ethicalTotal'] as $kind=>$code)$out[]=['code'=>$code,'months'=>$parts['rev'][$kind]];continue;}foreach(['A','B','C','D'] as $category)$out[]=['code'=>'category'.$gb.$category,'months'=>$parts['rev'][$category]];$out[]=['code'=>'nonTarget'.$gb,'months'=>$parts['rev']['nonTarget']];}
 return $out;
}
function overlaySellingOutRevenueMonthlyCodes(array $legacy,array $records): array {
 foreach(sellingOutCombinedTargetTotals($records) as $gb=>$parts){
  if($gb==='ET')continue;
  foreach(['existing','new','total'] as $kind)$legacy[$kind==='total'?'gb'.$gb:$kind.$gb]=array_map(static fn($v)=>(float)($v??0),$parts['rev'][$kind]);
 }
 return $legacy;
}
/** Only Selling Out HNA plans change; the separate Ethical sell-in values remain intact. */
function overlaySellingOutEthicalTargets(array $data,array $records,int $year): array {
 $totals=sellingOutCombinedTargetTotals($records);if(!isset($totals['ET']))return $data;
 $index=null;foreach($data as $i=>$row)if((int)$row['year']===$year){$index=$i;break;}
 if($index===null){$index=count($data);$data[]=['year'=>$year,'target'=>array_fill(0,12,null),'actual'=>array_fill(0,12,null),'newTarget'=>array_fill(0,12,null),'newActual'=>array_fill(0,12,null)];}
 foreach(['existing'=>'hnaExisting','new'=>'hnaNew','total'=>'hnaTotal'] as $kind=>$field)$data[$index][$field]=$totals['ET']['rev'][$kind];
 return $data;
}
/** Preserve legacy category-level plans without guessing product codes or joining unrelated products. */
function sellingOutLegacyTargetRecords($db,int $year): array {
 $out=[];$columns=['januari','februari','maret','april','mei','juni','juli','agustus','september','oktober','november','desember'];
 try{$q=$db->prepare('SELECT product,'.implode(',',$columns).' FROM target_revenue WHERE product LIKE ?');$prefix=$year.' | %';$q->bind_param('s',$prefix);$q->execute();$rows=$q->get_result()->fetch_all(MYSQLI_ASSOC);$q->close();$categoryGroups=[];foreach($rows as $row)if(preg_match('/GB ([1-6]) \| Kategori [ABCD]$/',$row['product'],$match))$categoryGroups[$match[1]]=true;foreach($rows as $row)if(preg_match('/^\\d{4} \\| GB ([1-6]) \\| (Kategori ([ABCD])|Existing|New Product|Non Target)$/u',$row['product'],$m)){$gb=$m[1];if(isset($categoryGroups[$gb])&&in_array($m[2],['Existing','New Product'],true))continue;$category=$m[2]==='Non Target'?'NON TARGET':($m[3]??($m[2]==='New Product'?'D':'ABC'));if($category==='')$category=$m[2]==='New Product'?'D':'ABC';$out[]=['gb'=>$gb,'product_code'=>'LEGACY-REV-'.$gb.'-'.$category.'-'.count($out),'principal_product_code'=>'','product_name'=>'TARGET LAMA — '.$m[2],'kategori'=>$category,'qty'=>array_fill(0,12,null),'rev'=>array_fill(0,12,null),'target_qty'=>array_fill(0,12,null),'target_rev'=>array_map(static fn($c)=>$row[$c]===null?null:(float)$row[$c],$columns),'target_schema'=>'SELLING_OUT_V3','target_only'=>true];}}
 catch(mysqli_sql_exception $e){if((int)$e->getCode()!==1146)throw $e;}
 try{$q=$db->prepare('SELECT product,kind,month,units FROM `target unit sell out` WHERE report_year=?');$q->bind_param('i',$year);$q->execute();$rows=$q->get_result()->fetch_all(MYSQLI_ASSOC);$q->close();$groups=[];foreach($rows as $r){if(!preg_match('/^(gb[1-6]|ethical)$/',$r['product'])||!in_array($r['kind'],['existing','new'],true))continue;$gb=$r['product']==='ethical'?'ET':substr($r['product'],2);$key=$gb.':'.$r['kind'];$groups[$key]['gb']=$gb;$groups[$key]['kind']=$r['kind'];$groups[$key]['values'][(int)$r['month']-1]=$r['units'];}foreach($groups as $key=>$g){$values=array_fill(0,12,null);foreach($g['values'] as $m=>$v)if($m>=0&&$m<12)$values[$m]=$v===null?null:(float)$v;$out[]=['gb'=>$g['gb'],'product_code'=>'LEGACY-UNIT-'.$key,'principal_product_code'=>'','product_name'=>'TARGET LAMA — UNIT '.$g['kind'],'kategori'=>$g['kind']==='new'?'D':'A','qty'=>array_fill(0,12,null),'rev'=>array_fill(0,12,null),'target_qty'=>$values,'target_rev'=>array_fill(0,12,null),'target_schema'=>'SELLING_OUT_V3','target_only'=>true];}}
 catch(mysqli_sql_exception $e){if((int)$e->getCode()!==1146)throw $e;}
 try{
  $q=$db->prepare('SELECT kind,month,hna_target FROM `ethical HNA dan UNIT` WHERE report_year=?');$q->bind_param('i',$year);$q->execute();$rows=$q->get_result()->fetch_all(MYSQLI_ASSOC);$q->close();$groups=[];
  foreach($rows as $row){$m=(int)$row['month']-1;if($m<0||$m>11||!in_array($row['kind'],['existing','new','streamline','np_previous','np_current'],true))continue;$kind=in_array($row['kind'],['existing','streamline'],true)?'existing':'new';$groups[$kind]??=array_fill(0,12,null);if($row['hna_target']!==null)$groups[$kind][$m]=($groups[$kind][$m]??0)+(float)$row['hna_target'];}
  foreach($groups as $kind=>$values)$out[]=['gb'=>'ET','product_code'=>'LEGACY-HNA-'.$kind,'principal_product_code'=>'','product_name'=>'TARGET LAMA — HNA '.$kind,'kategori'=>$kind==='new'?'D':'E','qty'=>array_fill(0,12,null),'rev'=>array_fill(0,12,null),'target_qty'=>array_fill(0,12,null),'target_rev'=>$values,'target_schema'=>'SELLING_OUT_V3','target_only'=>true];
 }catch(mysqli_sql_exception $e){if((int)$e->getCode()!==1146)throw $e;}
 return $out;
}
function mergeSellingOutTargetHistory(array $actual,array $targets): array {
 $groups=array_fill_keys(array_map('strval',array_column($targets,'gb')),true);$incoming=[];
 foreach($targets as $r)if(!isset($r['__kind']))$incoming[sellingOutRecordKey($r)]=true;
 // A changed January plan replaces older plans, including removed product targets.
 $actual=array_values(array_filter($actual,static fn($r)=>isset($r['__kind'])||empty($r['target_only'])||!isset($groups[(string)$r['gb']])||isset($incoming[sellingOutRecordKey($r)])));
 foreach($actual as &$r)if(!isset($r['__kind'])&&isset($groups[(string)$r['gb']])){$r['target_qty']=$r['target_rev']=array_fill(0,12,null);$r['target_schema']='SELLING_OUT_V3';}unset($r);
 $known=[];foreach($actual as $i=>$r)if(!isset($r['__kind']))$known[sellingOutRecordKey($r)]=$i;
 foreach($targets as $r){if(($r['__kind']??'')==='selling_out_target_group')continue;$key=sellingOutRecordKey($r);if(isset($known[$key])){foreach(['target_qty','target_rev','target_schema'] as $field)$actual[$known[$key]][$field]=$r[$field];if(!empty($r['ethical_master']))$actual[$known[$key]]['ethical_master']=true;}else{$r['qty']=array_fill(0,12,null);$r['rev']=array_fill(0,12,null);$r['target_only']=true;$actual[]=$r;}}
 return $actual;
}
function loadSellingOutTargetBaseline($db,int $year): array {
 $records=loadSellingOutCombinedTargets($db,$year);$groups=array_unique(array_column($records,'gb'));
 foreach(sellingOutLegacyTargetRecords($db,$year) as $r)if(!in_array((string)$r['gb'],$groups,true))$records[]=$r;
 return $records;
}
