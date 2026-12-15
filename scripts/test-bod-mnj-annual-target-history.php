<?php
// Synthetic snapshots only; no API/database.
require __DIR__.'/test-raw-native-period.php';
require __DIR__.'/../includes/bod_mnj_input_template.php';
$months=['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$make=static function($month,$target)use($months){
 $rows=[];
 foreach(['SALES MNJ TH 2025','BIAYA PROMOSI MNJ TH 2025'] as $section){
  foreach(range(1,$month) as $_)$rows[]=[];
  $rows[]=['',$section];$header=array_fill(0,17,'');$header[15]='TOTAL REALISASI';$header[16]='TARGET';$rows[]=$header;
  $rows[]=array_merge(['','RP.000',2025],$months,[2025,2025]);
  foreach(['GB 1','GB 2','GB 3','GB 4','TOT FARMASI','GB 5','GB 6','ETHICAL','TOTAL SALES LOKAL','EXPORT (IDR)','GRAND TOTAL'] as $label){
   $values=array_fill(0,12,null);$values[$month-1]=100*$month;
   $rows[]=array_merge(['',$label,0],$values,[0,$label==='GB 2'?0:$target]);
  }
 }
 $bytes=buildBodMnjInputTemplateOds(sprintf('2025-%02d',$month),dummyOds(['BOD MNJ'=>$rows]));
 if($month!==1)return $bytes;
 // fromArray treats zero like null; write explicit numeric zero into the fixture.
 $doc=rawPeriodDocument($bytes);$table=upbBjTables($doc)['BOD MNJ'];$nodes=$table->getElementsByTagNameNS(UPB_T,'table-row');
 foreach(bodMnjDetailRowKeys($table) as $r=>$key)if(str_ends_with($key,'|GB 2')){$cell=upbBjColumnCell($nodes->item($r-1),17);upbBjSetFormula($cell,'0',0);$cell->removeAttributeNS(UPB_T,'formula');}
 $path=tempnam('/tmp','target-fixture-');try{file_put_contents($path,$bytes);$zip=new ZipArchive();$zip->open($path);$zip->addFromString('content.xml',$doc->saveXML());$zip->close();return file_get_contents($path);}finally{unlink($path);}
};
$previous=null;
foreach(range(1,4) as $month){
 $period=sprintf('2025-%02d',$month);
 $previous=buildBodMnjRawDataOds($period,$make($month,$month===1?987654:null),$previous,$month-1);
 $table=upbBjTables(rawPeriodDocument($previous))['BOD MNJ'];$cells=bodMnjInputCells($table);
 foreach(bodMnjDetailRowKeys($table) as $r=>$key){
  if(!isset($cells[$r][17]))throw new RuntimeException('Missing target '.$period.' '.$key);
  $expected=str_ends_with($key,'|GB 2')?0:987654;
  verifyNative((float)$cells[$r][17]->getAttributeNS(UPB_O,'value')===(float)$expected,'Annual January target retained '.$period.' '.$key);
 }
 foreach($cells as $r=>$row)if(trim($row[2]->textContent??'')==='TOT FARMASI')verifyNative((float)$row[17]->getAttributeNS(UPB_O,'value')===2962962.0,'Target subtotal rebuilt from January details');
}
echo "PASS January annual targets, including zero, retained through April with blank later snapshots and moved rows.\n";
