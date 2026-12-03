<?php
/** Fixed source map for single-file sections. GB-based sources use merged builders. */
function rawUploadedFileTables(): array {
 return ['COST SAVING'=>['cost saving'],'BRANCH AVAILABILITY'=>['branch availability','branch_availability_input'],'DOI'=>['DOI'],'NEAR ED'=>['near ED'],'complaint - Accident'=>['complaint'],'MNJ'=>['mnj_input_files'],'MTM'=>['MTM'],'DAFTAR'=>['daftar'],'LAUNCH'=>['launch_input'],'SERVICE LEVEL'=>['service_level_input'],'BOD JML SDM'=>['bod_jml_sdm_input'],'BOD BI.Opr & BOD BI.SDM'=>['bod bi opr sdm'],'UPB DISTR'=>['upb distr'],'DATA PARETO UPB'=>['data pareto upb'],'UPB non BJ'=>['upb non bj'],'UPB BJ kx'=>['upb bj kx','upb_bj_input_files']];
}
function rawUploadedFile($db,string $section,string $period): string {
 $latest=null;
 foreach(rawUploadedFileTables()[$section]??[] as $table){
  try{$q=$db->prepare('SELECT report_period,base64 FROM `'.$table.'` WHERE report_period BETWEEN ? AND ? AND base64 IS NOT NULL ORDER BY report_period DESC LIMIT 1');$first=substr($period,0,4).'-01';$q->bind_param('ss',$first,$period);$q->execute();$row=$q->get_result()->fetch_assoc();$q->close();}
  catch(mysqli_sql_exception $e){if((int)$e->getCode()!==1146)throw $e;$row=null;}
  if($row&&(!$latest||$row['report_period']>$latest['report_period']))$latest=$row;
 }
 if(!$latest)throw new InvalidArgumentException('Belum ada file yang diunggah sampai periode ini.');
 $bytes=base64_decode($latest['base64'],true);if($bytes===false||$bytes==='')throw new RuntimeException('File tersimpan tidak valid.');return $bytes;
}
function rawUploadedFileExtension(string $bytes): string {
 $path=tempnam(sys_get_temp_dir(),'raw-format-');$zip=new ZipArchive();
 try{file_put_contents($path,$bytes);if($zip->open($path)!==true)throw new RuntimeException('Format file tersimpan tidak valid.');$mime=$zip->getFromName('mimetype');$zip->close();return $mime==='application/vnd.oasis.opendocument.spreadsheet'?'ods':'xlsx';}finally{@unlink($path);}
}
