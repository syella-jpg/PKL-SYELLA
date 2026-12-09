<?php
require_once __DIR__.'/upb_bj_template_history.php';
require_once __DIR__.'/ods_upload_xml.php';
require_once __DIR__.'/../vendor/autoload.php';
/** Apply the same year scope and period labels to downloads and upload baselines. */
function normalizeBodMnjInputDocument(DOMDocument $doc,string $period,bool $original=false): void {
 $year=(int)substr($period,0,4);$month=(int)substr($period,5,2);
 $short=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
 $long=['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'];
 $tables=upbBjTables($doc);
  // Protection inserts PETUNJUK before the data sheet. Never rename it as BOD MNJ.
  $table=$tables['BOD MNJ']??null;
  if(!$table)foreach($tables as $name=>$candidate)if(!in_array(strtoupper($name),['PETUNJUK','REKAP','KESIMPULAN'],true)){$table=$candidate;break;}
  if(!$table)throw new InvalidArgumentException('Sheet BOD MNJ tidak ditemukan.');
  $table->setAttributeNS(UPB_T,'table:name','BOD MNJ');
  // The supplied workbook contains a second annual block; raw input is one year only.
  $remove=false;
  foreach(iterator_to_array($table->childNodes) as $row){
   if($row instanceof DOMElement && $row->localName==='table-row'){
    $parts=[];foreach($row->getElementsByTagNameNS(UPB_X,'p') as $p)$parts[]=trim($p->textContent);
    if(preg_match('/SALES\s+MNJ\s+TH\.?\s*'.($original?2025:$year-1).'/i',implode(' ',$parts)))$remove=true;
   }
   if($remove)$table->removeChild($row);
  }
  $xpath=new DOMXPath($doc);$xpath->registerNamespace('text',UPB_X);
  foreach($xpath->query('//text:p//text()') as $node){
   $text=$original?preg_replace_callback('/\b202[56]\b/',fn($match)=>(string)((int)$match[0]===2026?$year:$year-1),$node->nodeValue):$node->nodeValue;
   $text=preg_replace('/S\/D\s+(?:JANUARI|FEBRUARI|MARET|APRIL|MEI|JUNI|JULI|AGUSTUS|SEPTEMBER|OKTOBER|NOVEMBER|DESEMBER)\b/i','S/D '.$long[$month-1],$text);
   $text=preg_replace('/S\/D\s+(?:JAN|FEB|MAR|APR|MAY|JUN|JUL|AGS|AUG|SEP|OKT|OCT|NOV|NOP|DES|DEC)\b/i','S/D '.$short[$month-1],$text);
   $node->nodeValue=$text;
  }
}
/** Compare inputs against the template the user actually downloads, not its legacy two-year source. */
function assertBodMnjInputPeriod(string $period,string $before,string $after): void {
 require_once __DIR__.'/raw_native_period.php';
 $canonical=static function(string $bytes)use($period):string {
  $doc=rawPeriodDocument($bytes);normalizeBodMnjInputDocument($doc,$period);
  $path=tempnam(sys_get_temp_dir(),'bod-compare-');$zip=new ZipArchive();
  try{$zip->open($path,ZipArchive::OVERWRITE);$zip->addFromString('content.xml',$doc->saveXML());$zip->close();return file_get_contents($path);}finally{unlink($path);}
 };
 assertRawNativePeriod($period,$canonical($before),$canonical($after));
}
/** Update native monthly blocks without rewriting styles or monthly source formulas. */
function updateBodMnjNativeYtd(DOMDocument $doc,DOMElement $table,int $month): void {
 require_once __DIR__.'/raw_native_period.php';
 $active=[];$sums=[];
 foreach(upbBjCells($table) as $r=>$row){
  $headers=[];foreach($row as $c=>$cell){$m=rawPeriodMonth($cell->textContent);if($m!==null)$headers[$m]=$c;}
  if(isset($headers[0],$headers[11])){$active=$headers;continue;}
  if(!$active)continue;
  $first=$active[0];$summary=$first-1;$label='';
  foreach($row as $c=>$cell)if($c<$summary)$label.=' '.strtoupper(trim($cell->textContent));
  if(!preg_match('/(?:GB\s*\d|TOT|ETHICAL|EXPORT|GRAND|TARGET|AKTUAL|ACTUAL|%)/',$label))continue;
  $dest=$row[$summary]??null;if(!$dest||!isset($active[$month-1]))continue;
  $col=static fn($c)=>\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
  $percent=trim($label)==='%';$value=0;$count=0;
  if($percent){
   $column=$col($summary);$formula='of:=IFERROR([.'.$column.($r-1).']/[.'.$column.($r-2).'];"")';
   $den=$sums[$r-2]??0;$value=$den?($sums[$r-1]??0)/$den:0;
  }else{
   $range='[.'.$col($first).$r.':.'.$col($active[$month-1]).$r.']';
   $formula='of:=IF(COUNT('.$range.')=0;"";SUM('.$range.'))';
   for($m=0;$m<$month;$m++){$cell=$row[$active[$m]]??null;if($cell&&$cell->hasAttributeNS(UPB_O,'value')){$count++;$value+=(float)$cell->getAttributeNS(UPB_O,'value');}}
  }
  $sums[$r]=$value;$dest->setAttributeNS(UPB_T,'table:formula',$formula);
  $dest->setAttributeNS(UPB_O,'office:value-type','float');$dest->setAttributeNS(UPB_O,'office:value',(string)$value);
  foreach(iterator_to_array($dest->childNodes) as $node)$dest->removeChild($node);
  $dest->appendChild($doc->createElementNS(UPB_X,'text:p',$percent?number_format($value*100,2,'.',',').'%':($count?number_format($value,0,'.',','):'')));
 }
}
/** Preserve the supplied native table, formulas and styles; update period labels only. */
function buildBodMnjInputTemplateOds(string $period,?string $saved=null): string {
 if(!preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/D',$period,$m))throw new InvalidArgumentException('Periode BOD MNJ tidak valid.');
 $year=(int)$m[1];$month=(int)$m[2];$short=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
 $long=['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'];
 $path=tempnam(sys_get_temp_dir(),'bod-mnj-template-');$zip=new ZipArchive();$opened=false;
 try{
  if($saved===null)copy(__DIR__.'/../dashboard/assets/input-templates/bod-mnj.ods',$path);else file_put_contents($path,$saved);
  $doc=loadOdsUploadDocument($path);normalizeBodMnjInputDocument($doc,$period,$saved===null);
  $tables=upbBjTables($doc);$table=$tables['BOD MNJ'];
  updateBodMnjNativeYtd($doc,$table,$month);
  $styleNs='urn:oasis:names:tc:opendocument:xmlns:style:1.0';
  $numberNs='urn:oasis:names:tc:opendocument:xmlns:datastyle:1.0';
  $auto=$doc->getElementsByTagNameNS(UPB_O,'automatic-styles')->item(0);
  $stylePrefix='BodMnj'.bin2hex(random_bytes(4));
  $percent=$doc->createElementNS($numberNs,'number:percentage-style');
  $percent->setAttributeNS($styleNs,'style:name',$stylePrefix.'Percent2');
  $number=$doc->createElementNS($numberNs,'number:number');
  $number->setAttributeNS($numberNs,'number:decimal-places','2');
  $number->setAttributeNS($numberNs,'number:min-integer-digits','1');
  $percent->appendChild($number);$percent->appendChild($doc->createElementNS($numberNs,'number:text','%'));$auto->appendChild($percent);
  $integer=$doc->createElementNS($numberNs,'number:number-style');$integer->setAttributeNS($styleNs,'style:name',$stylePrefix.'Integer');
  $integer->setAttributeNS($numberNs,'number:language','en');$integer->setAttributeNS($numberNs,'number:country','US');
  $n=$doc->createElementNS($numberNs,'number:number');$n->setAttributeNS($numberNs,'number:decimal-places','0');$n->setAttributeNS($numberNs,'number:min-integer-digits','1');$n->setAttributeNS($numberNs,'number:grouping','true');$integer->appendChild($n);$auto->appendChild($integer);
  $plainYear=$doc->createElementNS($numberNs,'number:number-style');$plainYear->setAttributeNS($styleNs,'style:name',$stylePrefix.'Year');
  $yn=$doc->createElementNS($numberNs,'number:number');$yn->setAttributeNS($numberNs,'number:decimal-places','0');$yn->setAttributeNS($numberNs,'number:min-integer-digits','4');$yn->setAttributeNS($numberNs,'number:grouping','false');$plainYear->appendChild($yn);$auto->appendChild($plainYear);
  $yearCells=[];$nativeRows=upbBjCells($table);
  foreach($nativeRows as $r=>$cells)foreach($cells as $c=>$header){
   if(!preg_match('/^(?:TOTAL\s+REALISASI|TARGET|TAHUN|REALISASI)$/i',trim($header->textContent)))continue;
   $candidate=$nativeRows[$r+1][$c]??null;
   if($candidate&&preg_match('/^20\d{2}(?:\.0+)?$/',$candidate->getAttributeNS(UPB_O,'value')))$yearCells[spl_object_id($candidate)]=true;
  }
  $styles=[];
  foreach($table->getElementsByTagNameNS(UPB_T,'table-row') as $row){
   // Year headings can contain two or more numeric years on the same row.
   // Classify the whole header row; an amount of 2026 in a data row remains an amount.
   $yearHeader=true;$yearCount=0;
   foreach($row->getElementsByTagNameNS(UPB_T,'table-cell') as $candidate){
    $v=$candidate->getAttributeNS(UPB_O,'value');$text=trim($candidate->textContent);
    if($candidate->hasAttributeNS(UPB_T,'formula')){$yearHeader=false;break;}
    if($v!==''){if(!preg_match('/^20\d{2}$/',$v)){$yearHeader=false;break;}$yearCount++;}
    elseif($text!==''&&!preg_match('/^(?:TAHUN|TH\.?|TARGET|TOTAL REALISASI|REALISASI|ACTUAL|AKTUAL|S\/D.*)$/i',$text)){$yearHeader=false;break;}
   }
   $yearHeader=$yearHeader&&$yearCount>0;
   $isPercent=false;foreach($row->getElementsByTagNameNS(UPB_X,'p') as $p)if(trim($p->textContent)==='%')$isPercent=true;

   foreach($row->getElementsByTagNameNS(UPB_T,'table-cell') as $cell){
    if(!$cell->hasAttributeNS(UPB_T,'formula')&&!in_array($cell->getAttributeNS(UPB_O,'value-type'),['float','percentage'],true))continue;
    $parent=$cell->getAttributeNS(UPB_T,'style-name');$isYear=$yearHeader||isset($yearCells[spl_object_id($cell)]);$formatKind=$isYear?'Year':($isPercent?'Percent2':'Integer');$styleKey=$parent.'|'.$formatKind;
    if(!isset($styles[$styleKey])){
     $name=$stylePrefix.'PercentCell'.count($styles);$styles[$styleKey]=$name;
     $style=$doc->createElementNS($styleNs,'style:style');$style->setAttributeNS($styleNs,'style:name',$name);
     $style->setAttributeNS($styleNs,'style:family','table-cell');
     if($parent!=='')$style->setAttributeNS($styleNs,'style:parent-style-name',$parent);
     $style->setAttributeNS($styleNs,'style:data-style-name',$stylePrefix.$formatKind);$auto->appendChild($style);
    }
    $cell->setAttributeNS(UPB_T,'table:style-name',$styles[$styleKey]);
    $value=$cell->getAttributeNS(UPB_O,'value');
    if($value!==''&&is_numeric($value)&&!$isPercent)foreach($cell->getElementsByTagNameNS(UPB_X,'p') as $p)$p->nodeValue=number_format((float)$value,0,'.',$isYear?'':',');
    if($value!==''&&is_numeric($value)&&$isPercent){
     $cell->setAttributeNS(UPB_O,'office:value-type','percentage');
     foreach($cell->getElementsByTagNameNS(UPB_X,'p') as $p)$p->nodeValue=number_format((float)$value*100,2,'.',',').'%';
    }
   }
  }
  if($zip->open($path)!==true)throw new RuntimeException('Template BOD MNJ tidak dapat dibaca.');$opened=true;
  $zip->addFromString('content.xml',$doc->saveXML());$zip->close();$opened=false;return file_get_contents($path);
 }finally{if($opened)$zip->close();@unlink($path);}
}


function loadBodMnjInputTemplateOds($conn,string $period): string {
 require_once __DIR__.'/bod_mnj_workbook.php';
 $record=findBodMnjRecord($conn,$period);
 if(!$record)return buildBodMnjInputTemplateOds($period);
 $bytes=base64_decode($record['base64'],true);
 if($bytes===false)throw new RuntimeException('Data BOD MNJ tersimpan tidak valid.');
 // Preserve ODS uploads natively; convert older XLSX uploads when needed.
 $path=tempnam(sys_get_temp_dir(),'mnj-format-');
 try{
  file_put_contents($path,$bytes);$zip=new ZipArchive();$ods=false;
  if($zip->open($path)===true){$ods=$zip->getFromName('mimetype')==='application/vnd.oasis.opendocument.spreadsheet';$zip->close();}
  if(!$ods){
   $book=decodeBodMnjWorkbook($record['base64'],(int)substr($period,0,4));
   try{(new \PhpOffice\PhpSpreadsheet\Writer\Ods($book))->save($path);$bytes=file_get_contents($path);}
   finally{$book->disconnectWorksheets();}
  }
 }finally{@unlink($path);}
 return buildBodMnjInputTemplateOds($period,$bytes);
}
