<?php
require_once __DIR__.'/upb_bj_template_history.php';
require_once __DIR__.'/ods_upload_xml.php';
require_once __DIR__.'/../vendor/autoload.php';
/** Expand populated repeated ODS cells in the bounded BOD input area (A:Q). */
function bodMnjInputCells(DOMElement $table): array {
 $rows=upbBjCells($table);
 foreach($rows as &$cells){
  $expanded=$cells;
  foreach($cells as $c=>$cell){
   $repeat=max(1,(int)$cell->getAttributeNS(UPB_T,'number-columns-repeated'));
   for($offset=1;$offset<$repeat&&$c+$offset<=17;$offset++)$expanded[$c+$offset]=$cell;
  }
  ksort($expanded);$cells=$expanded;
 }
 unset($cells);return $rows;
}
/** Numeric year labels beside month headings are metadata, not monetary amounts. */
function bodMnjMonthHeaderYearCells(DOMElement $table): array {
 require_once __DIR__.'/raw_native_period.php';
 $years=[];$rows=bodMnjInputCells($table);
 foreach($rows as $r=>$row){
  foreach($row as $c=>$header){
   if(!preg_match('/^(?:TOTAL\s+REALISASI|TARGET|TAHUN|REALISASI)$/i',trim($header->textContent)))continue;
   $candidate=$rows[$r+1][$c]??null;
   if($candidate&&!$candidate->hasAttributeNS(UPB_T,'formula')&&preg_match('/^20\d{2}(?:\.0+)?$/',$candidate->getAttributeNS(UPB_O,'value')))$years[spl_object_id($candidate)]=$candidate;
  }
  $months=rawNativeMonthHeaders($row);if(count(array_unique($months))<2)continue;
  $first=min(array_keys($months));
  foreach($row as $c=>$cell)if($c<$first&&preg_match('/^20\d{2}(?:\.0+)?$/',$cell->getAttributeNS(UPB_O,'value')))$years[spl_object_id($cell)]=$cell;
 }
 return $years;
}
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
   $text=preg_replace('/SUMBER\s+DATA\s+DARI\s+FINANCE\s*\/\s*BU\s+IND\b/i','SUMBER DATA DARI FINANCE',$text);
   $node->nodeValue=$text;
  }
  foreach(bodMnjMonthHeaderYearCells($table) as $cell){
   $cell->setAttributeNS(UPB_O,'office:value',(string)$year);
   foreach($cell->getElementsByTagNameNS(UPB_X,'p') as $p)$p->nodeValue=(string)$year;
  }

}
/** Compare inputs against the template the user actually downloads, not its legacy two-year source. */
function assertBodMnjInputPeriod(string $period,string $before,string $after): void {
 require_once __DIR__.'/raw_native_period.php';
 $documents=[];
 foreach([$before,$after] as $bytes){$doc=rawPeriodDocument($bytes);normalizeBodMnjInputDocument($doc,$period);$documents[]=$doc;}
 $extract=static function(DOMDocument $doc):array {
  $table=upbBjTables($doc)['BOD MNJ'];$monthly=[];$annual=[];$annualHeaderRow=0;$out=[];
  foreach(bodMnjInputCells($table) as $r=>$row){
   $headers=rawNativeMonthHeaders($row);
   if(count(array_unique($headers))>=2){$monthly=$headers;$annual=[];continue;}
   $targetHeaders=[];$hasValues=false;
   foreach($row as $c=>$cell){
    if($cell->hasAttributeNS(UPB_O,'value')||$cell->hasAttributeNS(UPB_T,'formula'))$hasValues=true;
    if(preg_match('/^TARGET(?:\s+20\d{2})?$/i',trim($cell->textContent)))$targetHeaders[$c]=true;
   }
   if($targetHeaders&&!$hasValues){$annual=$targetHeaders;$annualHeaderRow=$r;continue;}
   $label='';$first=$monthly?min(array_keys($monthly)):PHP_INT_MAX;
   foreach($row as $c=>$cell)if($c<$first&&!$cell->hasAttributeNS(UPB_O,'value')&&!$cell->hasAttributeNS(UPB_T,'formula'))$label.=' '.trim($cell->textContent);
   // Achievement percentages are derived from target/actual, never independent inputs.
   if(trim($label)==='%'||preg_match('/^(?:TOT(?:AL)? FARMASI|TOTAL SALES(?: LOKAL)?|GRAND TOTAL)$/i',trim($label)))continue;
   $targetRow=(bool)preg_match('/\b(?:TARGET|BUDGET|ANGGARAN|ROD)\b/i',$label);
   foreach($row as $c=>$cell){
    $target=isset($annual[$c])||($targetRow&&isset($monthly[$c]));
    if(!$target&&!isset($monthly[$c]))continue;
    $value=$cell->getAttributeNS(UPB_O,'value');$formula=$cell->getAttributeNS(UPB_T,'formula');
    // Calculated summaries are not independent target inputs; compare editable source cells.

    // A numeric year immediately beneath an annual header is structural metadata.
    if(isset($annual[$c])&&preg_match('/^20\d{2}(?:\.0+)?$/',$value)&&$r===$annualHeaderRow+1)continue;
    if($formula===''&&($value===''||!is_numeric($value)))continue;
    $out[$r.':'.$c]=['formula'=>$formula,'value'=>(float)$value,'target'=>$target,'month'=>$monthly[$c]??null];
   }
  }
  return $out;
 };
 [$old,$new]=array_map($extract,$documents);$selected=(int)substr($period,5,2)-1;
 foreach(array_unique(array_merge(array_keys($old),array_keys($new))) as $key){
  $entry=$old[$key]??$new[$key];$target=$entry['target'];
  if($target&&$selected===0)continue;
  if(!$target&&($entry['month']===null||$entry['month']>=$selected))continue;
  $oldFormula=$old[$key]['formula']??'';$newFormula=$new[$key]['formula']??'';
  $normalizeFormula=static fn($f)=>strtoupper(preg_replace('/\s+/','',str_replace(['of:=','[.',']',';.'],['','','',';'],$f)));
  if($oldFormula!==''||$newFormula!==''){
   if($normalizeFormula($oldFormula)===$normalizeFormula($newFormula))continue;
  }elseif(abs(($old[$key]['value']??0)-($new[$key]['value']??0))<=0.000001)continue;
  [$r,$c]=array_map('intval',explode(':',$key));$address=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c).$r;
  throw new InvalidArgumentException('UPLOAD DITOLAK! BOD MNJ: '.($target?'target':'realisasi bulan sebelumnya').' pada sel '.$address.' berbeda dari sumber tersimpan. Pemeriksaan BOD-MNJ-SEL-20261209.');
 }

}
/** Update native monthly blocks without rewriting styles or monthly source formulas. */
function updateBodMnjNativeYtd(DOMDocument $doc,DOMElement $table,int $month): void {
 require_once __DIR__.'/raw_native_period.php';
 $active=[];$sums=[];$rowNodes=[];$rowIndex=1;$nonProduct=false;
 foreach($table->childNodes as $node)if($node instanceof DOMElement&&$node->localName==='table-row'){$rowNodes[$rowIndex]=$node;$rowIndex+=max(1,(int)$node->getAttributeNS(UPB_T,'number-rows-repeated'));}
 foreach(bodMnjInputCells($table) as $r=>$row){
  $heading=implode(' ',array_map(static fn($cell)=>trim($cell->textContent),$row));
  if(preg_match('/BIAYA\s+NON\s+PRODUCT/i',$heading))$nonProduct=true;
  elseif(preg_match('/SALES\s+MNJ\s+TH|BIAYA\s+PROMOSI\s+MNJ/i',$heading))$nonProduct=false;
  $headers=[];foreach($row as $c=>$cell){$m=rawPeriodMonth($cell->textContent);if($m!==null)$headers[$m]=$c;}
  if(isset($headers[0],$headers[11])){$active=$headers;continue;}
  if(!$active)continue;
  $first=$active[0];$summary=$first-1;$label='';
  foreach($row as $c=>$cell)if($c<$summary)$label.=' '.strtoupper(trim($cell->textContent));
  if(!preg_match('/(?:GB\s*\d|TOT|ETHICAL|EXPORT|GRAND|TARGET|AKTUAL|ACTUAL|%)/',$label))continue;
  $dest=isset($rowNodes[$r])?upbBjColumnCell($rowNodes[$r],$summary):null;if(!$dest||!isset($active[$month-1]))continue;
  $col=static fn($c)=>\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
  $percent=trim($label)==='%';$value=0;$count=0;
  if($percent){
   $column=$col($summary);$formula='of:=IFERROR([.'.$column.($r-1).']/[.'.$column.($r-2).'];"")';
   $den=$sums[$r-2]??0;$value=$den?($sums[$r-1]??0)/$den:0;
  }elseif($nonProduct&&trim($label)==='TARGET'){
   $start=$col($active[0]);$end=$col($active[$month-1]);
   $formula='of:=SUM([.'.$start.$r.':.'.$end.$r.'])';
   foreach($active as $m=>$c)if($m<$month){$cell=$row[$c]??null;if($cell&&$cell->hasAttributeNS(UPB_O,'value')){$count++;$value+=(float)$cell->getAttributeNS(UPB_O,'value');}}
  }else{
   $ref='[.'.$col($active[$month-1]).$r.']';
   $formula='of:=IF(COUNT('.$ref.')=0;"";'.$ref.')';
   $cell=$row[$active[$month-1]]??null;
   if($cell&&$cell->hasAttributeNS(UPB_O,'value')){$count=1;$value=(float)$cell->getAttributeNS(UPB_O,'value');}
  }
  $sums[$r]=$value;$dest->setAttributeNS(UPB_T,'table:formula',$formula);
  $dest->setAttributeNS(UPB_O,'office:value-type','float');$dest->setAttributeNS(UPB_O,'office:value',(string)$value);
  foreach(iterator_to_array($dest->childNodes) as $node)$dest->removeChild($node);
  $dest->appendChild($doc->createElementNS(UPB_X,'text:p',$percent?number_format($value*100,2,'.',',').'%':($count?number_format($value,0,'.',','):'')));
 }
}
/** Identify a detail row by its table and label, independent of inserted spacer rows. */
function bodMnjDetailRowKeys(DOMElement $table): array {
 $section='';$keys=[];
 foreach(bodMnjInputCells($table) as $r=>$row){
  $text=strtoupper(trim(preg_replace('/\s+/u',' ',implode(' ',array_map(static fn($cell)=>$cell->textContent,$row)))));
  if(preg_match('/BIAYA\s+NON\s+PRODUCT/',$text))$section='NON_PRODUCT';
  elseif(preg_match('/BIAYA\s+PROMOSI\s+MNJ/',$text))$section='PROMOSI';
  elseif(preg_match('/SALES\s+MNJ\s+TH/',$text))$section='SALES';
  $label=strtoupper(trim(preg_replace('/\s+/u',' ',$row[2]->textContent??'')));
  if($section!==''&&preg_match('/^(?:GB\s*[1-6]\b|ETHICAL\b|EXPORT\b|TARGET$|AKTUAL$|ACTUAL$|%$)/',$label)){
   if(preg_match('/^GB\s*([1-6])\b/',$label,$match))$label='GB '.$match[1];
   elseif(str_starts_with($label,'EXPORT'))$label='EXPORT';
   $keys[$r]=$section.'|'.$label;
  }
 }
 return $keys;
}
/** Rebuild the three requested subtotals from their source rows, retaining visible formulas. */
function applyBodMnjSalesSubtotalFormulas(DOMElement $table): void {
 $cells=bodMnjInputCells($table);$nodes=[];$index=1;
 foreach($table->childNodes as $node)if($node instanceof DOMElement&&$node->localName==='table-row'){$nodes[$index]=$node;$index+=max(1,(int)$node->getAttributeNS(UPB_T,'number-rows-repeated'));}
 $parts=[];$active=false;
 foreach($cells as $r=>$row){
  $heading=implode(' ',array_map(static fn($cell)=>$cell->textContent,$row));
  if(preg_match('/SALES\s+MNJ\s+TH|BIAYA\s+PROMOSI\s+MNJ/i',$heading)){$active=true;$parts=[];continue;}
  if(preg_match('/BIAYA\s+NON\s+PRODUCT/i',$heading)){$active=false;continue;}
  if(!$active)continue;
  $label=strtoupper(trim(preg_replace('/\s+/u',' ',$row[2]->textContent??'')));
  if(preg_match('/^GB\s*([1-6])\b/',$label,$match))$parts['GB'.$match[1]]=$r;
  elseif($label==='ETHICAL')$parts['ETHICAL']=$r;
  elseif(str_starts_with($label,'EXPORT'))$parts['EXPORT']=$r;
  $sources=null;$key=null;
  if($label==='TOT FARMASI'||$label==='TOTAL FARMASI'){$sources=['GB1','GB2','GB3','GB4'];$key='FARMASI';}
  elseif(preg_match('/^TOTAL SALES(?: LOKAL)?$/',$label)){$sources=['FARMASI','GB5','GB6','ETHICAL'];$key='SALES';}
  elseif($label==='GRAND TOTAL'){$sources=['SALES','EXPORT'];$key='GRAND';}
  if($sources===null||array_diff($sources,array_keys($parts)))continue;
  foreach(range(3,17) as $c){
   $column=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);$refs=[];$sum=0.0;
   foreach($sources as $source){$sourceRow=$parts[$source];$refs[]='[.'.$column.$sourceRow.']';$sourceCell=$cells[$sourceRow][$c]??null;$sum+=$sourceCell?(float)$sourceCell->getAttributeNS(UPB_O,'value'):0.0;}
   $sourceRows=array_map(static fn($source)=>$parts[$source],$sources);
   $consecutive=$sourceRows===range(min($sourceRows),max($sourceRows));
   $formula=$consecutive?'SUM([.'.$column.min($sourceRows).':.'.$column.max($sourceRows).'])':'SUM('.implode(';',$refs).')';
   $cell=upbBjColumnCell($nodes[$r],$c);upbBjSetFormula($cell,$formula,$sum);
   foreach($cell->getElementsByTagNameNS(UPB_X,'p') as $p)$p->nodeValue=number_format($sum,0,'.',',');
   $cells[$r][$c]=$cell;
  }
  $parts[$key]=$r;
 }
 // Annual actuals always sum January through December on the same row.
 foreach(bodMnjDetailRowKeys($table) as $r=>$key){
  if(!preg_match('/^(?:SALES|PROMOSI)\|/',$key))continue;
  $sum=0.0;foreach(range(4,15) as $c)$sum+=(float)($cells[$r][$c]??null)?->getAttributeNS(UPB_O,'value');
  $cell=upbBjColumnCell($nodes[$r],16);upbBjSetFormula($cell,'SUM([.D'.$r.':.O'.$r.'])',$sum);
  foreach($cell->getElementsByTagNameNS(UPB_X,'p') as $p)$p->nodeValue=number_format($sum,0,'.',',');
 }
 // Non-product annual totals remain editable-workbook formulas too.
 $nonProductRows=[];
 foreach(bodMnjDetailRowKeys($table) as $r=>$key){
  if(!str_starts_with($key,'NON_PRODUCT|'))continue;
  $kind=substr($key,12);$sum=0.0;
  if($kind==='%'){
   $den=$nonProductRows['TARGET']??0;$actual=$nonProductRows['AKTUAL']??$nonProductRows['ACTUAL']??0;
   $sum=$den?$actual/$den:0;$formula='IFERROR([.P'.($r-1).']/[.P'.($r-2).'];"")';
  }else{
   foreach(range(4,15) as $c)$sum+=(float)($cells[$r][$c]??null)?->getAttributeNS(UPB_O,'value');
   $nonProductRows[$kind]=$sum;$formula='SUM([.D'.$r.':.O'.$r.'])';
  }
  $cell=upbBjColumnCell($nodes[$r],16);upbBjSetFormula($cell,$formula,$sum);
  if($kind==='%')$cell->setAttributeNS(UPB_O,'office:value-type','percentage');
  foreach($cell->getElementsByTagNameNS(UPB_X,'p') as $p)$p->nodeValue=$kind==='%'?number_format($sum*100,2,'.',',').'%':number_format($sum,0,'.',',');
 }
 // Refresh annual subtotal caches after the detail totals have been rebuilt.
 foreach($cells as $r=>$row){
  $cell=$row[16]??null;if(!$cell||!$cell->hasAttributeNS(UPB_T,'formula'))continue;
  if(!preg_match('/^(?:TOT(?:AL)? FARMASI|TOTAL SALES(?: LOKAL)?|GRAND TOTAL)$/i',trim($row[2]->textContent??'')))continue;
  $sum=0.0;foreach(range(4,15) as $c)$sum+=(float)($row[$c]??null)?->getAttributeNS(UPB_O,'value');
  upbBjSetFormula($cell,'SUM([.D'.$r.':.O'.$r.'])',$sum);
  foreach($cell->getElementsByTagNameNS(UPB_X,'p') as $p)$p->nodeValue=number_format($sum,0,'.',',');
 }
}
/** Read numeric text from spreadsheet pastes without silently turning valid amounts into blanks. */
function bodMnjInputAmount(?DOMElement $cell): ?float {
 if(!$cell)return null;
 $raw=$cell->getAttributeNS(UPB_O,'value');
 if($raw!==''){
  if(!is_numeric($raw)||!is_finite((float)$raw))throw new InvalidArgumentException('Angka BOD MNJ tidak valid.');
  return (float)$raw;
 }
 $text=trim(str_replace(["\u{00A0}","\u{202F}"],' ',$cell->textContent));
 if($text===''||in_array($text,['-','–','—'],true))return null;
 if($cell->hasAttributeNS(UPB_T,'formula'))throw new InvalidArgumentException('Rumus BOD MNJ belum memiliki hasil angka. Buka file, hitung ulang, lalu simpan sebelum upload.');
 $negative=preg_match('/^\((.*)\)$/',$text,$match);if($negative)$text=trim($match[1]);
 if(preg_match('/^[+-]?\d{1,3}(?:,\d{3})+(?:\.\d+)?$/',$text))$text=str_replace(',','',$text);
 elseif(preg_match('/^[+-]?\d{1,3}(?:\.\d{3})+(?:,\d+)?$/',$text))$text=str_replace(',','.',str_replace('.','',$text));
 elseif(preg_match('/^[+-]?\d+,\d{1,2}$/',$text))$text=str_replace(',','.',$text);
 if(!is_numeric($text)||!is_finite((float)$text))throw new InvalidArgumentException('Isi angka BOD MNJ tidak dapat dibaca. Gunakan angka atau format pemisah ribuan yang konsisten.');
 return ($negative?-1:1)*(float)$text;
}
/** Resolve common native formulas directly; unfamiliar formulas retain the spreadsheet fallback. */
function bodMnjNativeFormulaValues(DOMElement $table,?array $requested=null): ?array {
 $cells=bodMnjInputCells($table);$memo=[];$visiting=[];
 $read=null;$expression=null;
 $reference=static function(string $address):array {
  if(!preg_match('/^\.?\$?([A-Z]+)\$?([1-9][0-9]*)$/i',trim($address),$m))throw new RuntimeException('Unsupported reference');
  return [(int)$m[2],\PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString(strtoupper($m[1]))];
 };
 $read=function(int $r,int $c)use(&$read,&$expression,&$memo,&$visiting,$cells){
  $key=$r.':'.$c;if(array_key_exists($key,$memo))return $memo[$key];
  if(isset($visiting[$key]))throw new RuntimeException('Circular formula');
  $cell=$cells[$r][$c]??null;if(!$cell)return 0.0;
  $formula=$cell->getAttributeNS(UPB_T,'formula');
  if($formula===''){
   $raw=$cell->getAttributeNS(UPB_O,'value');
   if($raw==='')return trim($cell->textContent)!==''?$cell->textContent:0.0;
   if(!is_numeric($raw))throw new RuntimeException('Non-numeric operand');return (float)$raw;
  }
  $visiting[$key]=true;
  $value=$expression(preg_replace('/^(?:of:)?=/i','',$formula));
  unset($visiting[$key]);if(!is_string($value)&&!is_finite($value))throw new RuntimeException('Invalid formula value');
  return $memo[$key]=$value;
 };
 $expression=function(string $text)use(&$expression,&$read,$reference) {
  $text=trim($text);if(is_numeric($text))return (float)$text;
  if(preg_match('/^SUM\((.*)\)$/i',$text,$m)){
   $sum=0.0;foreach(preg_split('/[;,]/',$m[1]) as $part){$value=$expression($part);if(!is_string($value))$sum+=$value;}return $sum;
  }
  if(preg_match('/^\[([^\]]+)\]$/',$text,$m)){
   $bounds=explode(':',$m[1]);[$r,$c]=$reference($bounds[0]);
   if(count($bounds)===1)return $read($r,$c);
   if(count($bounds)!==2)throw new RuntimeException('Unsupported range');
   [$lastR,$lastC]=$reference($bounds[1]);
   if($lastR<$r||$lastC<$c||($lastR-$r+1)*($lastC-$c+1)>4096)throw new RuntimeException('Unsupported range size');
   $sum=0.0;for($row=$r;$row<=$lastR;$row++)for($col=$c;$col<=$lastC;$col++){$value=$read($row,$col);if(!is_string($value))$sum+=$value;}return $sum;
  }
  if(strpos($text,'+')!==false){$sum=0.0;foreach(explode('+',$text) as $part){$value=$expression($part);if(!is_numeric($value))throw new RuntimeException('Non-numeric arithmetic');$sum+=(float)$value;}return $sum;}
  if(preg_match('/^(\[[^\]]+\])\s*\/\s*(\[[^\]]+\])$/',$text,$m)){
   $den=$expression($m[2]);$num=$expression($m[1]);if(!is_numeric($den)||!is_numeric($num)||$den==0.0)throw new RuntimeException('Invalid division');return (float)$num/(float)$den;
  }
  throw new RuntimeException('Unsupported native formula');
 };
 try{foreach($cells as $r=>$row)foreach($row as $c=>$cell)if($cell->hasAttributeNS(UPB_T,'formula')&&($requested===null||isset($requested[$r.':'.$c])))$read($r,$c);}
 catch(Throwable $e){return null;}
 return $memo;
}
/** Calculate missing detail caches before converting any cumulative source cells. */
function resolveBodMnjInputFormulaCaches(string $bytes,DOMDocument $doc,DOMElement $table): void {
 $missing=[];
 foreach(bodMnjInputCells($table) as $r=>$row){
  $label=strtoupper(trim($row[2]->textContent??''));
  if(!preg_match('/^(?:GB\s*\d|ETHICAL\b|EXPORT\b|TARGET$|AKTUAL$|ACTUAL$)/',$label))continue;
  foreach($row as $c=>$cell)if($c>=4&&$c<=15&&$cell->hasAttributeNS(UPB_T,'formula')&&$cell->getAttributeNS(UPB_O,'value')==='')$missing[$r.':'.$c]=[$r,$c,$cell];
 }
 if(!$missing)return;
 $values=bodMnjNativeFormulaValues($table,$missing);$book=null;$path=null;
 try{
  if($values===null){
   $path=tempnam(sys_get_temp_dir(),'bod-input-calc-');file_put_contents($path,$bytes);$zip=new ZipArchive();
   if($zip->open($path)!==true)throw new RuntimeException('File BOD MNJ tidak dapat dibaca.');
   $zip->addFromString('content.xml',$doc->saveXML());$zip->close();
   $reader=\PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);$reader->setReadEmptyCells(false);$book=$reader->load($path);
  }
  foreach($missing as $key=>[$r,$c,$cell]){
   $address=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c).$r;
   $value=$values!==null?$values[$key]:$book->getSheetByName('BOD MNJ')->getCell($address)->getCalculatedValue();
   if($value===null||$value===''){
    while($cell->firstChild)$cell->removeChild($cell->firstChild);
    $cell->setAttributeNS(UPB_O,'office:value-type','string');continue;
   }
   if(!is_numeric($value)||!is_finite((float)$value))throw new InvalidArgumentException('Rumus input BOD MNJ pada sel '.$address.' tidak menghasilkan angka yang valid.');
   $cell->setAttributeNS(UPB_O,'office:value-type','float');$cell->setAttributeNS(UPB_O,'office:value',(string)$value);
  }
 }finally{if($book)$book->disconnectWorksheets();if($path!==null)@unlink($path);}
}
/** Raw-data review download shows monthly amounts; editing template stays cumulative. */
function buildBodMnjRawDataOds(string $period,string $cumulative,?string $previousMonthly=null,int $previousMonth=0): string {
 require_once __DIR__.'/raw_native_period.php';
 $history=[];$historyByKey=[];
 if($previousMonthly!==null){$oldDoc=rawPeriodDocument($previousMonthly);$oldTable=upbBjTables($oldDoc)['BOD MNJ']??null;if($oldTable)$history=bodMnjInputCells($oldTable);}
 if(isset($oldTable)&&$oldTable)foreach(bodMnjDetailRowKeys($oldTable) as $row=>$key)$historyByKey[$key]=$history[$row];
 $doc=rawPeriodDocument($cumulative);$table=upbBjTables($doc)['BOD MNJ'];
 resolveBodMnjInputFormulaCaches($cumulative,$doc,$table);
 $rowKeys=bodMnjDetailRowKeys($table);
 // Annual targets are entered in January. Later snapshots may contain blank
 // locked target cells, so retain the established plan by section/product key.
 if($previousMonthly!==null&&substr($period,5,2)!=='01'){
  $rowNodes=[];$rowNumber=1;
  foreach($table->childNodes as $node)if($node instanceof DOMElement&&$node->localName==='table-row'){$rowNodes[$rowNumber]=$node;$rowNumber+=max(1,(int)$node->getAttributeNS(UPB_T,'number-rows-repeated'));}
  foreach($rowKeys as $r=>$key){
   if(!preg_match('/^(?:SALES|PROMOSI)\|/',$key))continue;
   $source=$historyByKey[$key][17]??null;
   if(!$source||!$source->hasAttributeNS(UPB_O,'value')||!is_numeric($source->getAttributeNS(UPB_O,'value')))continue;
   $dest=upbBjColumnCell($rowNodes[$r],17);$value=(float)$source->getAttributeNS(UPB_O,'value');
   upbBjSetFormula($dest,'0',$value);$dest->removeAttributeNS(UPB_T,'formula');
   foreach($dest->getElementsByTagNameNS(UPB_X,'p') as $p)$p->nodeValue=number_format($value,0,'.',',');
  }
 }
 $existing=upbBjTables($doc)['INPUT KUMULATIF']??null;if($existing)$existing->parentNode->removeChild($existing);
 $cells=bodMnjInputCells($table);$nodes=[];$r=1;
 foreach($table->childNodes as $node)if($node instanceof DOMElement&&$node->localName==='table-row'){$nodes[$r]=$node;$r+=max(1,(int)$node->getAttributeNS(UPB_T,'number-rows-repeated'));}
 $active=[];$monthly=[];$nonProduct=false;$selected=(int)substr($period,5,2)-1;
 foreach($cells as $r=>$row){
  $heading=implode(' ',array_map(static fn($cell)=>trim($cell->textContent),$row));
  if(preg_match('/BIAYA\s+NON\s+PRODUCT/i',$heading))$nonProduct=true;
  elseif(preg_match('/SALES\s+MNJ\s+TH|BIAYA\s+PROMOSI\s+MNJ/i',$heading))$nonProduct=false;
  $headers=rawNativeMonthHeaders($row);if(count(array_unique($headers))>=2){$active=$headers;continue;}
  if(!$active)continue;$first=min(array_keys($active));$label='';
  foreach($row as $c=>$cell)if($c<$first-1)$label.=' '.trim($cell->textContent);
  if(!preg_match('/(?:GB\s*\d|TOT|ETHICAL|EXPORT|GRAND|TARGET|AKTUAL|ACTUAL|%)/i',$label))continue;
  $byMonth=[];foreach($active as $c=>$m)$byMonth[$m]=$c;ksort($byMonth);
  $monthlyTarget=$nonProduct&&strtoupper(trim($label))==='TARGET';
  $percent=trim($label)==='%';$values=[];
  // Subtotals are rebuilt from their detail rows; percentages use target/actual below.
  if(preg_match('/^(?:TOT(?:AL)? FARMASI|TOTAL SALES(?: LOKAL)?|GRAND TOTAL)$/i',trim($label)))continue;
  if(!$percent)foreach($byMonth as $m=>$c){$values[$m]=bodMnjInputAmount($row[$c]??null);}
  $processedTotal=0.0;$completeHistory=true;
  foreach($byMonth as $m=>$c){
   $cell=upbBjColumnCell($nodes[$r],$c);$col=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
   if($percent){$den=$monthly[$r-2][$m]??0;$value=$den?($monthly[$r-1][$m]??0)/$den:0;$formula='IFERROR([.'.$col.($r-1).']/[.'.$col.($r-2).'];"")';}
   elseif($monthlyTarget){
    if($values[$m]===null){$cell->removeAttributeNS(UPB_T,'formula');$cell->removeAttributeNS(UPB_O,'value');$cell->setAttributeNS(UPB_O,'office:value-type','string');while($cell->firstChild)$cell->removeChild($cell->firstChild);continue;}
    $value=$values[$m];$formula='0';
   }else{
    // Current cumulative amount minus the sum of preceding monthly results.
    if($m<$previousMonth){
     $historic=isset($rowKeys[$r])?($historyByKey[$rowKeys[$r]][$c]??null):($history[$r][$c]??null);$raw=bodMnjInputAmount($historic);
     if($raw!==null){
      $value=(float)$raw;$processedTotal+=$value;
      upbBjSetFormula($cell,'0',$value);$cell->removeAttributeNS(UPB_T,'formula');$monthly[$r][$m]=$value;
      foreach($cell->getElementsByTagNameNS(UPB_X,'p') as $p)$p->nodeValue=number_format($value,0,'.',',');
      continue;
     }
    }
    $previous=$completeHistory?$processedTotal:null;
    if($values[$m]===null||$previous===null){$completeHistory=false;$cell->removeAttributeNS(UPB_T,'formula');$cell->removeAttributeNS(UPB_O,'value');$cell->setAttributeNS(UPB_O,'office:value-type','string');while($cell->firstChild)$cell->removeChild($cell->firstChild);continue;}
    $value=$values[$m]-$previous;$processedTotal+=$value;$formula='0';
   }
   upbBjSetFormula($cell,$formula,$value);$cell->removeAttributeNS(UPB_T,'formula');$monthly[$r][$m]=$value;
   if($percent)$cell->setAttributeNS(UPB_O,'office:value-type','percentage');
   foreach($cell->getElementsByTagNameNS(UPB_X,'p') as $p)$p->nodeValue=$percent?number_format($value*100,2,'.',',').'%':number_format($value,0,'.',',');
  }
  $summary=upbBjColumnCell($nodes[$r],$first-1);$column=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($first-1);
  if($percent){$den=array_sum(array_filter($monthly[$r-2]??[],static fn($m)=>$m<=$selected,ARRAY_FILTER_USE_KEY));$v=$den?array_sum(array_filter($monthly[$r-1]??[],static fn($m)=>$m<=$selected,ARRAY_FILTER_USE_KEY))/$den:0;$f='IFERROR([.'.$column.($r-1).']/[.'.$column.($r-2).'];"")';}
  else{$v=array_sum(array_filter($monthly[$r]??[],static fn($m)=>$m<=$selected,ARRAY_FILTER_USE_KEY));$start=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($first);$end=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($byMonth[$selected]);$f='SUM([.'.$start.$r.':.'.$end.$r.'])';}
  upbBjSetFormula($summary,$f,$v);$summary->removeAttributeNS(UPB_T,'formula');
  if($percent)$summary->setAttributeNS(UPB_O,'office:value-type','percentage');
  foreach($summary->getElementsByTagNameNS(UPB_X,'p') as $p)$p->nodeValue=$percent?number_format($v*100,2,'.',',').'%':number_format($v,0,'.',',');
 }
 $path=tempnam(sys_get_temp_dir(),'bod-monthly-review-');$zip=new ZipArchive();
 try{
  file_put_contents($path,$cumulative);$zip->open($path);$zip->addFromString('content.xml',$doc->saveXML());$zip->close();
  // Resolve remaining totals and summary links, then freeze their results in native XML.
  $nativeValues=bodMnjNativeFormulaValues($table);$book=null;$sheet=null;
  if($nativeValues===null){
   $reader=\PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);$reader->setReadEmptyCells(false);
   $book=$reader->load($path);$sheet=$book->getSheetByName('BOD MNJ');
  }
  try{
   foreach(bodMnjInputCells($table) as $r=>$row)foreach($row as $c=>$cell){
    if(!$cell->hasAttributeNS(UPB_T,'formula'))continue;
    $value=$nativeValues!==null?$nativeValues[$r.':'.$c]:$sheet->getCell([$c,$r])->getCalculatedValue();
    $cell=upbBjColumnCell($nodes[$r],$c);$cell->removeAttributeNS(UPB_T,'formula');
    if(is_numeric($value)){
     $percent=$cell->getAttributeNS(UPB_O,'value-type')==='percentage';
     $cell->setAttributeNS(UPB_O,'office:value',(string)$value);$cell->setAttributeNS(UPB_O,'office:value-type',$percent?'percentage':'float');
     foreach($cell->getElementsByTagNameNS(UPB_X,'p') as $p)$p->nodeValue=$percent?number_format((float)$value*100,2,'.',',').'%':number_format((float)$value,0,'.',',');
    }else{
     $cell->removeAttributeNS(UPB_O,'value');$cell->setAttributeNS(UPB_O,'office:value-type','string');
     foreach($cell->getElementsByTagNameNS(UPB_X,'p') as $p)$p->nodeValue=is_string($value)&&!str_starts_with($value,'#')?$value:'';
    }
   }
  }finally{if($book)$book->disconnectWorksheets();}
  applyBodMnjSalesSubtotalFormulas($table);
  $zip->open($path);$zip->addFromString('content.xml',$doc->saveXML());$zip->close();return file_get_contents($path);
 }finally{unlink($path);}
}
/** Frame populated table sections, including blank input cells, without changing values. */
function styleBodMnjInputTable(DOMDocument $doc,DOMElement $table): void {
 $styleNs='urn:oasis:names:tc:opendocument:xmlns:style:1.0';
 $fo='urn:oasis:names:tc:opendocument:xmlns:xsl-fo-compatible:1.0';
 $auto=$doc->getElementsByTagNameNS(UPB_O,'automatic-styles')->item(0);
 $formats=[];foreach($doc->getElementsByTagNameNS($styleNs,'style') as $existing){$format=$existing->getAttributeNS($styleNs,'data-style-name');if($format!=='')$formats[$existing->getAttributeNS($styleNs,'name')]=$format;}
 $styles=[];$prefix='BodFrame'.bin2hex(random_bytes(4));$active=false;
 foreach(iterator_to_array($table->childNodes) as $row){
  if(!$row instanceof DOMElement||$row->localName!=='table-row')continue;
  $text=trim($row->textContent);
  if($text===''||preg_match('/SUMBER\s+DATA|SALES\s+MNJ\s+TH/i',$text)){$active=false;continue;}
  $months=0;
  foreach($row->getElementsByTagNameNS(UPB_X,'p') as $p)if(preg_match('/^(?:JAN|FEB|MAR|APR|MEI|MAY|JUN|JUL|AGS|AGT|AUG|SEP|OKT|OCT|NOV|DES|DEC)$/i',trim($p->textContent)))$months++;
  if($months>=2||preg_match('/TOTAL\s+REALISASI/i',$text))$active=true;
  if(!$active)continue;
  // B:Q is the bounded native table; A remains a page margin.
  foreach(range(2,17) as $column){
   $cell=upbBjColumnCell($row,$column);
   if($cell->localName==='covered-table-cell')continue;
   $parent=$cell->getAttributeNS(UPB_T,'style-name');
   if(!isset($styles[$parent])){
    $name=$prefix.count($styles);$styles[$parent]=$name;
    $style=$doc->createElementNS($styleNs,'style:style');
    $style->setAttributeNS($styleNs,'style:name',$name);$style->setAttributeNS($styleNs,'style:family','table-cell');
    if($parent!=='')$style->setAttributeNS($styleNs,'style:parent-style-name',$parent);
    if(isset($formats[$parent]))$style->setAttributeNS($styleNs,'style:data-style-name',$formats[$parent]);
    $props=$doc->createElementNS($styleNs,'style:table-cell-properties');
    $props->setAttributeNS($fo,'fo:border','0.5pt solid #94a3b8');
    $style->appendChild($props);$auto->appendChild($style);
   }
   $cell->setAttributeNS(UPB_T,'table:style-name',$styles[$parent]);
  }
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
  $monthYearCells=bodMnjMonthHeaderYearCells($table);$yearCells=array_fill_keys(array_keys($monthYearCells),true);$nativeRows=bodMnjInputCells($table);
  foreach($nativeRows as $r=>$cells)foreach($cells as $c=>$header){
   if(!preg_match('/^(?:TOTAL\s+REALISASI|TARGET|TAHUN|REALISASI)$/i',trim($header->textContent)))continue;
   $candidate=$nativeRows[$r+1][$c]??null;
   if($candidate&&preg_match('/^20\d{2}(?:\.0+)?$/',$candidate->getAttributeNS(UPB_O,'value')))$yearCells[spl_object_id($candidate)]=true;
  }
  // Empty input cells also need a numeric style before the user enters amounts.
  $rowIndex=1;$blankAmountCells=[];
  foreach($table->childNodes as $row){
   if(!$row instanceof DOMElement||$row->localName!=='table-row')continue;
   $label=trim(isset($nativeRows[$rowIndex][2])?$nativeRows[$rowIndex][2]->textContent:'');
   if(preg_match('/^(?:GB\s*\d|TOT|ETHICAL|EXPORT|GRAND|TARGET$|AKTUAL$|ACTUAL$|%$)/i',$label))foreach(range(3,17) as $c){
    $cell=upbBjColumnCell($row,$c);
    if($cell->localName==='table-cell'&&!$cell->hasAttributeNS(UPB_T,'formula')&&trim($cell->textContent)===''&&$cell->getAttributeNS(UPB_O,'value')==='')$blankAmountCells[spl_object_id($cell)]=$cell;
   }
   $rowIndex+=max(1,(int)$row->getAttributeNS(UPB_T,'number-rows-repeated'));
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
    if(!$cell->hasAttributeNS(UPB_T,'formula')&&!in_array($cell->getAttributeNS(UPB_O,'value-type'),['float','percentage'],true)&&!isset($blankAmountCells[spl_object_id($cell)]))continue;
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
  styleBodMnjInputTable($doc,$table);
  if($zip->open($path)!==true)throw new RuntimeException('Template BOD MNJ tidak dapat dibaca.');$opened=true;
  $zip->addFromString('content.xml',$doc->saveXML());$zip->close();$opened=false;return file_get_contents($path);
 }finally{if($opened)$zip->close();@unlink($path);}
}


function loadBodMnjInputTemplateOds($conn,string $period): string {
 require_once __DIR__.'/bod_mnj_workbook.php';
 $record=findBodMnjRecord($conn,$period);
 return buildBodMnjInputFromRecord($period,$record);
}
/** Reuse the selected snapshot already read by the monthly history loader. */
function buildBodMnjInputFromRecord(string $period,?array $record): string {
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

/** Freeze completed months from their own saved period, instead of re-differencing later uploads. */
function loadBodMnjMonthlyDownloadOds($conn,string $period): string {
 require_once __DIR__.'/bod_mnj_workbook.php';
 validateBodMnjPeriod($period);
 $year=substr($period,0,4);$selected=(int)substr($period,5,2);$previous=null;$previousMonth=0;
 // Only read the available historical snapshots once. Never write or migrate source uploads.
 $records=[];
 try{
 $q=$conn->prepare('SELECT report_period,payload FROM `BOD MNJ` WHERE report_period BETWEEN ? AND ? ORDER BY report_period ASC');
 $first=$year.'-01';$q->bind_param('ss',$first,$period);$q->execute();
 try{$records=$q->get_result()->fetch_all(MYSQLI_ASSOC);}finally{$q->close();}
 }catch(mysqli_sql_exception $e){if((int)$e->getCode()!==1146)throw $e;}
 if(!$records){
  try{$q=$conn->prepare('SELECT report_period,payload FROM bod_mnj_files WHERE report_period BETWEEN ? AND ? ORDER BY report_period ASC');$q->bind_param('ss',$first,$period);$q->execute();try{$records=$q->get_result()->fetch_all(MYSQLI_ASSOC);}finally{$q->close();}}
  catch(mysqli_sql_exception $e){if((int)$e->getCode()!==1146)throw $e;}
 }
 require_once __DIR__.'/report_artifact_cache.php';
 // Identity includes every source snapshot: changed uploads always produce a new artifact.
 $dependencies=array_map(static fn($file)=>__DIR__.'/'.$file,['bod_mnj_input_template.php','bod_mnj_workbook.php','raw_native_period.php','upb_bj_template_history.php','ods_upload_xml.php','report_artifact_cache.php','upb_bj_columns.php','upb_bj_group_tables.php','../dashboard/assets/input-templates/bod-mnj.ods','../composer.lock']);
 $key=reportArtifactKey([$period,json_encode($records,JSON_THROW_ON_ERROR)],$dependencies);
 return cachedReportArtifact('bod-mnj-monthly-download',$key,static function()use($period,$records,$year,$selected,$dependencies){
 $previous=null;$previousMonth=0;$prefix=[];
 foreach($records as $record){
  $recordMonth=(int)substr($record['report_period'],5,2);if($recordMonth>=$selected)break;
  $prefix[]=$record;
  $historyKey=reportArtifactKey([$record['report_period'],json_encode($prefix,JSON_THROW_ON_ERROR)],$dependencies);
  $previous=cachedReportArtifact('bod-mnj-monthly-prefix',$historyKey,static function()use($record,$year,$previous,$previousMonth){
  $payload=json_decode($record['payload'],true,512,JSON_THROW_ON_ERROR);$bytes=base64_decode($payload['base64']??'',true);
  if($bytes===false||$bytes==='')throw new RuntimeException('Riwayat BOD MNJ tidak valid.');
  // The history builder shares the same native conversion used by editing templates.
  $path=tempnam(sys_get_temp_dir(),'bod-history-format-');
  try{
   file_put_contents($path,$bytes);$zip=new ZipArchive();$ods=false;
   if($zip->open($path)===true){$ods=$zip->getFromName('mimetype')==='application/vnd.oasis.opendocument.spreadsheet';$zip->close();}
   if(!$ods){$book=decodeBodMnjWorkbook($payload['base64'],(int)$year);try{(new \PhpOffice\PhpSpreadsheet\Writer\Ods($book))->save($path);$bytes=file_get_contents($path);}finally{$book->disconnectWorksheets();}}
  }finally{unlink($path);}
  $native=buildBodMnjInputTemplateOds($record['report_period'],$bytes);
  return buildBodMnjRawDataOds($record['report_period'],$native,$previous,$previousMonth);
  });$previousMonth=$recordMonth;
 }
 $latest=$records?json_decode($records[count($records)-1]['payload'],true,512,JSON_THROW_ON_ERROR):null;
 $native=buildBodMnjInputFromRecord($period,$latest);
 return buildBodMnjRawDataOds($period,$native,$previous,$previousMonth);
 });
}
