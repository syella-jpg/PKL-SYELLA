<?php
function upbBjGroupNames():array{return ['ETHICAL','GB1','GB2','GB3','GB4','GB5','GB6','INTERNATIONAL BUSINESS FOOD','INTERNATIONAL BUSINESS FARMA','MARKETING EXTRAKSI SOLONAT','KODC'];}
/** Legacy files use both numeric GBs and labels with spaces/punctuation. */
function upbBjCanonicalGroup(string $value):?string{
 $value=strtoupper(trim(preg_replace('/[\s\x{00a0}]+/u',' ', $value)));
 if(preg_match('/^(?:GB[ ._-]*)?0?([1-6])(?:\.0+)?$/D',$value,$match))return 'GB'.$match[1];
 if($value==='ETHICAL')return 'ETHICAL';
 $alias=preg_replace('/[ ._-]+/','',$value);
 if($alias==='KODC')return 'KODC';
 if(in_array($alias,['IBFOOD','IBFD','INTERNATIONALBUSINESSFOOD'],true))return 'INTERNATIONAL BUSINESS FOOD';
 if(in_array($alias,['MES','SOLONAT','MARKETINGEXTRAKSISOLONAT','MARKETINGEKSTRAKSISOLONAT','MARKETINGEXTRAKSI','MARKETINGEKSTRAKSI'],true))return 'MARKETING EXTRAKSI SOLONAT';
 if(in_array($alias,['IBFARMA','IBFARMASI','IBFM','IBPHARMA','INTERNATIONALBUSINESSFARMA','INTERNATIONALBUSINESSFARMASI','INTERNATIONALBUSINESSPHARMA'],true))return 'INTERNATIONAL BUSINESS FARMA';
 return null;
}
function upbBjGroupLabel(string $group):string{return preg_match('/^GB[1-6]$/D',$group)?'GB '.substr($group,2):$group;}
function upbBjRecordFamily(string $group,string $category):?string{
 $group=upbBjCanonicalGroup($group)??$group;
 if(in_array($group,['ETHICAL','GB1','GB2','GB3','GB4','INTERNATIONAL BUSINESS FARMA','MARKETING EXTRAKSI SOLONAT','KODC'],true))return 'FARMASI';
 if(in_array($group,['GB5','INTERNATIONAL BUSINESS FOOD'],true))return 'SOBISCO';
 if($group==='GB6')return 'CANDY';
 return null;
}
function upbBjGroupLayout(array $cells=[],bool $latest=false):array{
 if($latest)$count=count(upbBjGroupNames());
 elseif(upbBjCanonicalGroup($cells[3][81]->textContent??'')==='KODC')$count=11;
 elseif(upbBjCanonicalGroup($cells[3][73]->textContent??'')==='MARKETING EXTRAKSI SOLONAT')$count=10;
 elseif(upbBjCanonicalGroup($cells[3][57]->textContent??'')==='INTERNATIONAL BUSINESS FOOD')$count=9;
 else $count=7;
 $end=$count*8;$label=$end+2;
 return ['count'=>$count,'dataEnd'=>$end,'label'=>$label,'value'=>$label+1,'unmapped'=>$end+8,'family'=>trim($cells[1][$label]->textContent??'')==='Ringkasan jumlah'||$latest?$count+5:4];
}
function upbBjColumnName(int $n):string{$out='';while($n){$n--;$out=chr(65+$n%26).$out;$n=intdiv($n,26);}return $out;}
function upbBjGroupCell(DOMElement $row,int $column,$value,string $style='UPBGroupInput',bool $text=false):DOMElement{
 $cell=upbBjColumnCell($row,$column);$cell->setAttributeNS(UPB_T,'table:style-name',$style);
 if($value!==null){$cell->setAttributeNS(UPB_O,'office:value-type',(!$text&&is_numeric($value))?'float':'string');if(!$text&&is_numeric($value))$cell->setAttributeNS(UPB_O,'office:value',(string)$value);$cell->appendChild($row->ownerDocument->createElementNS(UPB_X,'text:p',(string)$value));}return $cell;
}
function upbBjGroupRow(DOMElement $table):DOMElement{$row=$table->ownerDocument->createElementNS(UPB_T,'table:table-row');$table->appendChild($row);return $row;}
function upbBjGroupMerge(DOMElement $row,int $start,int $width,string $style):void{
 $cell=upbBjColumnCell($row,$start);$cell->setAttributeNS(UPB_T,'table:number-columns-spanned',(string)$width);$cell->setAttributeNS(UPB_T,'table:style-name',$style);
 for($i=1;$i<$width;$i++){$old=upbBjColumnCell($row,$start+$i);$covered=$row->ownerDocument->createElementNS(UPB_T,'table:covered-table-cell');$covered->setAttributeNS(UPB_T,'table:style-name',$style);$row->replaceChild($covered,$old);}
}
function upbBjGuideTable(DOMDocument $doc):DOMElement{
 $table=$doc->createElementNS(UPB_T,'table:table');$table->setAttributeNS(UPB_T,'table:name','PETUNJUK');
 foreach(['No','Category','Code','Name','Quantity','Unit','Amount']as $kind){$column=$doc->createElementNS(UPB_T,'table:table-column');$column->setAttributeNS(UPB_T,'table:style-name','UPBGroup'.$kind.'Column');$table->appendChild($column);}
 $lines=[1=>'Cara mengisi UPB Barang Jadi',2=>'1. Pilih bulan pada tab di bawah.',3=>'2. Cari tabel bagian Anda (GB, IB, Marketing, atau KODC), lalu tempel data mulai baris 7.',4=>'3. Simpan sebagai ODS, lalu upload di portal.',6=>'Sel putih: tempat mengisi data. Semua jumlah otomatis ada di Ringkasan jumlah di kanan.',7=>'Isi jenis barang, kode barang, nama barang, jumlah, satuan, dan nilai rupiah.',8=>'Kolom No. boleh dikosongkan. Baris tambahan langsung masuk penjumlahan.',9=>'Data kumulatif: untuk Juni, isi jumlah sejak Januari sampai Juni.',10=>'Jika ada tabel CEK GB DATA LAMA, isi GB yang sesuai agar data lama bisa digunakan.',12=>'Contoh pengisian — hanya contoh, tidak masuk laporan',16=>'FARMASI = ETHICAL + GB 1 + GB 2 + GB 3 + GB 4 + IB FARMA + MARKETING EXTRAKSI SOLONAT + KODC.',17=>'SOBISCO = GB 5 + INTERNATIONAL BUSINESS FOOD.',18=>'CANDY = GB 6.'];
 for($r=1;$r<=18;$r++){$row=upbBjGroupRow($table);if(isset($lines[$r])){upbBjGroupCell($row,1,$lines[$r],$r===1?'UPBGroupPageTitle':'UPBGroupCaption');upbBjGroupMerge($row,1,7,$r===1?'UPBGroupPageTitle':'UPBGroupCaption');$row->setAttributeNS(UPB_T,'table:style-name','UPBGroupGuideRow');}
  if($r===13)foreach(['No.','Jenis Barang','Kode Barang','Nama Barang','Jumlah','Satuan','Nilai (Rp)']as $i=>$value)upbBjGroupCell($row,$i+1,$value,'UPBGroupHeader');
  if($r===14)foreach(['','FARMA','00123','Contoh produk',12,'PCS',150000]as $i=>$value)upbBjGroupCell($row,$i+1,$value,$i===6?'UPBGroupInputRight':($i===4?'UPBGroupInputNumber':'UPBGroupInput'),in_array($i,[1,2,3,5],true));
 }
 return $table;
}
/** Gather raw product inputs, without subtotals or cached calculation rows. */
function upbBjGroupRecords(DOMElement $table,?array &$unmapped=null):array{
 $records=array_fill_keys(upbBjGroupNames(),[]);$cells=upbBjCells($table);$pending=[];
 // The generated report layout stores each GB in its own seven-column block.
 // Do not run that layout through the legacy vertical-list parser below: that
 // parser sees the block data rows without a GB column and misclassifies them
 // as unmapped when a later month's template is built from the saved period.
 $isGroupedLayout=in_array(trim($cells[1][1]->textContent??''),['UPB BJ KX — INPUT PER GB','UPB Barang Jadi Konimex'],true);
 if($isGroupedLayout){
  $layout=upbBjGroupLayout($cells);
  foreach(array_slice(upbBjGroupNames(),0,$layout['count'])as $i=>$group){$start=1+$i*8;
   foreach($cells as $r=>$row){if($r<7)continue;$values=[];for($c=0;$c<7;$c++){$cell=$row[$start+$c]??null;$values[]=$cell?($cell->hasAttributeNS(UPB_O,'value')?(is_numeric($cell->getAttributeNS(UPB_O,'value'))?(float)$cell->getAttributeNS(UPB_O,'value'):$cell->getAttributeNS(UPB_O,'value')):trim($cell->textContent)):null;}
    if(trim((string)$values[2])===''&&trim((string)$values[3])==='')continue;
    $records[$group][]=$values;
   }
  }
  $unmappedStart=$layout['unmapped'];
  if(in_array(trim($cells[3][$unmappedStart]->textContent??''),['PERLU DIPETAKAN','CEK GB DATA LAMA'],true))foreach($cells as $r=>$row){
   if($r<7)continue;$values=[];for($c=$unmappedStart+1;$c<=$unmappedStart+7;$c++){$cell=$row[$c]??null;$values[]=$cell?($cell->hasAttributeNS(UPB_O,'value')?(is_numeric($cell->getAttributeNS(UPB_O,'value'))?(float)$cell->getAttributeNS(UPB_O,'value'):$cell->getAttributeNS(UPB_O,'value')):trim($cell->textContent)):null;}
   if(!array_filter($values,static fn($value)=>$value!==null&&$value!==''))continue;
   $rawGroup=trim($row[$unmappedStart]->textContent??'');$group=upbBjCanonicalGroup($rawGroup);
   if($group===null){if($unmapped===null)throw new InvalidArgumentException('Data lama pada '.$r.' belum memiliki GB. Isi GB pada tabel CEK GB DATA LAMA sebelum upload.');$unmapped[]=['gb'=>$rawGroup,'values'=>$values];continue;}
   $records[$group][]=$values;
  }
  return $records;
 }
 $firstData=7;$headerRow=5;foreach($cells as $r=>$row)if(in_array(strtoupper(trim($row[1]->textContent??'')),['NO.','NO','NOMOR'],true)){$headerRow=$r;$firstData=$r+1;break;}
 $columns=[1,3,4,6,7,8,9];$groupColumn=2;
 // Older exports may have a one-column Kode or a header moved by inserted rows.
 $headerKeys=['SUB KEL. BARANG'=>1,'SUB KEL BARANG'=>1,'KODE'=>2,'NAMA'=>3,'KUANTITI'=>4,'KUANTITAS'=>4,'SATUAN INTERNAL'=>5,'SATUAN'=>5,'NILAI (RP.)'=>6,'NILAI (RP)'=>6];
 foreach([$headerRow,$headerRow+1]as $r)foreach($cells[$r]??[]as $c=>$cell){$label=strtoupper(trim(preg_replace('/\s+/u',' ',$cell->textContent)));if(isset($headerKeys[$label]))$columns[$headerKeys[$label]]=$c;if($label==='GROUP BRAND'||$label==='GB')$groupColumn=$c;}

 $bottom=upbBjBottom($table);$footerStart=$bottom?min(array_map(static fn($entry)=>(int)substr($entry['ref'],1),$bottom)):PHP_INT_MAX;
 $flush=static function(?string $fallback,?string $category=null)use(&$pending,&$records,&$unmapped):void{
  foreach($pending as [$declared,$values,$rawGroup]){$group=$declared??$fallback;
   if(!isset($records[$group??''])){
    if($unmapped===null)throw new InvalidArgumentException('GB pada data UPB BJ tidak dikenali. Periksa label GB atau subtotal kelompoknya.');
    $unmapped[]=['gb'=>$rawGroup,'values'=>$values];continue;
   }
   if(trim((string)$values[1])===''&&$category!==null)$values[1]=$category;
   $records[$group][]=$values;
  }$pending=[];
 };
 foreach($cells as $r=>$row){if($r<$firstData)continue;if($r>=$footerStart)break;$label=strtoupper(trim(preg_replace('/[\s\x{00a0}]+/u',' ',$row[1]->textContent??'')));
  if(preg_match('/^SUB\s*TOTAL GB ([^,]+)(?:,\s*SUB KEL\.? BARANG (.+))?$/',$label,$match)){$flush(upbBjCanonicalGroup($match[1]),$match[2]??null);continue;}
  if($label==='TOTAL'){$flush(null);break;}
  $rawGroup=trim($row[$groupColumn]->textContent??'');$group=upbBjCanonicalGroup($rawGroup);
  $name=trim($row[$columns[3]]->textContent??'');$code=trim($row[$columns[2]]->textContent??'');if($name===''&&$code==='')continue;
  if(strtoupper($name)==='NAMA'&&in_array(strtoupper($code),['','KODE'],true))continue;
  $values=[];foreach($columns as $c){$cell=$row[$c]??null;$v=$cell?($cell->hasAttributeNS(UPB_O,'value')?(float)$cell->getAttributeNS(UPB_O,'value'):trim($cell->textContent)):null;$values[]=$v;}
  $pending[]=[$group,$values,$rawGroup];
 }$flush(null);
 // Newer download templates keep rows without a reliable GB in a side table.
 // Read those rows back too, so an untouched download/upload round trip never
 // drops them when the next monthly template is generated.
 $layout=upbBjGroupLayout($cells);$unmappedStart=$layout['unmapped'];
 if(in_array(trim($cells[3][$unmappedStart]->textContent??''),['PERLU DIPETAKAN','CEK GB DATA LAMA'],true))foreach($cells as $r=>$row){
  if($r<7)continue;$values=[];for($c=$unmappedStart+1;$c<=$unmappedStart+7;$c++){$cell=$row[$c]??null;$values[]=$cell?($cell->hasAttributeNS(UPB_O,'value')?(float)$cell->getAttributeNS(UPB_O,'value'):trim($cell->textContent)):null;}
  if(!array_filter($values,static fn($value)=>$value!==null&&$value!==''))continue;
  $rawGroup=trim($row[$unmappedStart]->textContent??'');$group=upbBjCanonicalGroup($rawGroup);
  if($group===null){if($unmapped===null)throw new InvalidArgumentException('Data lama pada '.$r.' belum memiliki GB. Isi GB pada tabel CEK GB DATA LAMA sebelum upload.');$unmapped[]=['gb'=>$rawGroup,'values'=>$values];continue;}
  $records[$group][]=$values;
 }
 return $records;
}
function upbBjGroupRefRewrite(DOMDocument $doc,array $refs):void{
 // Unrelated templates (including UPB DISTR) have no BJ references to move.
 if(!$refs)return;
 $xpath=new DOMXPath($doc);$xpath->registerNamespace('table',UPB_T);
 // A live descendant NodeList rescans a large table on every iteration.
 // Select only formula cells once, then update that fixed result set.
 $formulas=$xpath->query('//table:table/table:table-row/table:table-cell[@table:formula]');
 foreach($formulas as $cell){
  $original=$cell->getAttributeNS(UPB_T,'formula');$f=$original;
  foreach($refs as $sheet=>$mapping)foreach($mapping as $from=>$to)$f=str_replace(["['".$sheet."'.".$from."]",'['.$sheet.'.'.$from.']'],["['".$sheet."'.".$to."]",'['.$sheet.'.'.$to.']'],$f);
  if($f!==$original)$cell->setAttributeNS(UPB_T,'table:formula',$f);
 }
}

function upbBjFamilySummaryStart(array $cells):int{return upbBjGroupLayout($cells)['family'];}
/** Normalize new monthly group tables to the canonical layout used by reports/guards. */
function upbBjNormalizeGroupTables(DOMDocument $doc):void{
 $refs=[];$tables=upbBjTables($doc);
 foreach($tables as $name=>$table){
  $cells=upbBjCells($table);if(!in_array(trim($cells[1][1]->textContent??''),['UPB BJ KX — INPUT PER GB','UPB Barang Jadi Konimex'],true))continue;
  $layout=upbBjGroupLayout($cells);$summaryStart=$layout['family'];$summaryColumn=upbBjColumnName($layout['value']);$unmappedStart=$layout['unmapped'];
  if(isset($tables['_UPB_ORIGINAL_'.$name])){
   $original=$tables['_UPB_ORIGINAL_'.$name];$original->setAttributeNS(UPB_T,'table:name',$name);$original->removeAttributeNS(UPB_T,'style-name');
   $bottom=upbBjBottom($original);foreach(['FARMASI','SOBISCO','CANDY','TOTAL']as $i=>$label)if(isset($bottom[$label]))$refs[$name][$summaryColumn.($i+$summaryStart)]=$bottom[$label]['ref'];
   $table->parentNode->replaceChild($original,$table);continue;
  }
  $periodText=trim($cells[2][1]->textContent??'');
  if(!str_contains($periodText,'Mulai 01/')&&preg_match('/20\d{2}/',$periodText,$year)){
   $month=array_search($name,['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'],true);
   if($month!==false)$periodText='Mulai 01/'.$year[0].' Hingga '.sprintf('%02d',$month+1).'/'.$year[0];
  }
  // Detect unresolved side-table rows before reading group blocks. Summary
  // cells can share columns with the last GB block, so scanning those first
  // would mistake a summary label for an incomplete product row.
  if(in_array(trim($cells[3][$unmappedStart]->textContent??''),['PERLU DIPETAKAN','CEK GB DATA LAMA'],true)){
   $hasUnmapped=false;
   foreach($cells as $r=>$row){if($r<7)continue;$values=[];for($c=$unmappedStart+1;$c<=$unmappedStart+7;$c++){$cell=$row[$c]??null;$values[]=$cell?($cell->hasAttributeNS(UPB_O,'value')?$cell->getAttributeNS(UPB_O,'value'):trim($cell->textContent)):null;}
    if(!array_filter($values,static fn($value)=>$value!==null&&$value!==''))continue;
    foreach([4,6]as $index)if($values[$index]!==null&&$values[$index]!==''&&(!is_numeric($values[$index])||!is_finite((float)$values[$index])))throw new InvalidArgumentException('Kuantiti dan Nilai harus berupa angka pada '.$name.' baris '.$r.'.');
    if(upbBjCanonicalGroup($row[$unmappedStart]->textContent??'')===null)$hasUnmapped=true;
   }
   if($hasUnmapped){
    // Keep the grouped layout while unknown legacy rows remain, so none of
    // those rows are discarded. Mirror the generated group totals into the
    // legacy I-column summary cells: upbBjBottom()/REKAP read those cells, and
    // otherwise see zero for a grouped table that could not be normalized.
    $rowNodes=[];$rowNumber=1;foreach($table->childNodes as $node)if($node instanceof DOMElement&&$node->localName==='table-row'){$rowNodes[$rowNumber]=$node;$rowNumber+=max(1,(int)$node->getAttributeNS(UPB_T,'number-rows-repeated'));}
    $unmappedRows=[];$records=upbBjGroupRecords($table,$unmappedRows);$totals=['FARMASI'=>0.0,'SOBISCO'=>0.0,'CANDY'=>0.0];
    foreach($records as $group=>$items)foreach($items as $values){$family=upbBjRecordFamily($group,(string)($values[1]??''));if($family!==null)$totals[$family]+=(float)($values[6]??0);}
    $totals['TOTAL']=$totals['FARMASI']+$totals['SOBISCO']+$totals['CANDY'];foreach($unmappedRows as $entry)$totals['TOTAL']+=(float)($entry['values'][6]??0);
    foreach(['FARMASI','SOBISCO','CANDY','TOTAL']as $i=>$label){$rowNumber=$summaryStart+$i;$source=$cells[$rowNumber][$layout['value']]??null;$row=$rowNodes[$rowNumber]??null;if(!$source||!$row)continue;$value=$totals[$label];$source->setAttributeNS(UPB_O,'office:value-type','float');$source->setAttributeNS(UPB_O,'office:value',(string)$value);$paragraph=$source->getElementsByTagNameNS(UPB_X,'p')->item(0);if($paragraph)$paragraph->nodeValue=(string)$value;else $source->appendChild($doc->createElementNS(UPB_X,'text:p',(string)$value));$target=upbBjColumnCell($row,9);$copy=$source->cloneNode(true);$row->replaceChild($doc->importNode($copy,true),$target);}
    if(isset($cells[2][1])){$periodCell=$cells[2][1];while($periodCell->firstChild)$periodCell->removeChild($periodCell->firstChild);$periodCell->appendChild($doc->createElementNS(UPB_X,'text:p',$periodText));}continue;
   }
  }
  $records=[];
  $records=array_fill_keys(upbBjGroupNames(),[]);
  foreach(array_slice(upbBjGroupNames(),0,$layout['count'])as $i=>$group){$start=1+$i*8;foreach($cells as $r=>$row){if($r<7)continue;$values=[];for($c=0;$c<7;$c++){$cell=$row[$start+$c]??null;$values[]=$cell?($cell->hasAttributeNS(UPB_O,'value')?$cell->getAttributeNS(UPB_O,'value'):trim($cell->textContent)):null;}
    if(trim((string)$values[2])===''&&trim((string)$values[3])===''){
     if(array_filter($values,static fn($v)=>$v!==null&&$v!==''))throw new InvalidArgumentException('Isi Kode atau Nama produk pada '.$name.' '.$group.' baris '.$r.'.');
     continue;
    }
    foreach([4,6]as $index)if($values[$index]!==null&&$values[$index]!==''&&(!is_numeric($values[$index])||!is_finite((float)$values[$index])))throw new InvalidArgumentException('Kuantiti dan Nilai harus berupa angka pada '.$name.' '.$group.' baris '.$r.'.');
    $records[$group][]=$values;
  }}
  if(in_array(trim($cells[3][$unmappedStart]->textContent??''),['PERLU DIPETAKAN','CEK GB DATA LAMA'],true))foreach($cells as $r=>$row){
   if($r<7)continue;$values=[];for($c=$unmappedStart+1;$c<=$unmappedStart+7;$c++){$cell=$row[$c]??null;$values[]=$cell?($cell->hasAttributeNS(UPB_O,'value')?$cell->getAttributeNS(UPB_O,'value'):trim($cell->textContent)):null;}
   if(!array_filter($values,static fn($value)=>$value!==null&&$value!==''))continue;
   $group=upbBjCanonicalGroup($row[$unmappedStart]->textContent??'');
   if($group===null)continue;
   foreach([4,6]as $index)if($values[$index]!==null&&$values[$index]!==''&&(!is_numeric($values[$index])||!is_finite((float)$values[$index])))throw new InvalidArgumentException('Kuantiti dan Nilai harus berupa angka pada '.$name.' baris '.$r.'.');
   $records[$group][]=$values;
  }
  $canonical=$doc->createElementNS(UPB_T,'table:table');$canonical->setAttributeNS(UPB_T,'table:name',$name);
  for($r=1;$r<=6;$r++){$row=upbBjGroupRow($canonical);if($r===1)upbBjGroupCell($row,5,$periodText);if($r===5)upbBjGroupCell($row,1,'No.');if($r===6){upbBjGroupCell($row,4,'Kode');upbBjGroupCell($row,6,'Nama');}}
  foreach($records as $group=>$items){
   $buckets=[];foreach($items as $values){$family=upbBjRecordFamily($group,(string)($values[1]??''))??'LAINNYA';$buckets[$family][]=$values;}
   if(!$buckets)$buckets[upbBjRecordFamily($group,'')??'LAINNYA']=[];
   foreach($buckets as $family=>$bucket){foreach($bucket as $values){$row=upbBjGroupRow($canonical);foreach([1,3,4,6,7,8,9]as $i=>$col)upbBjGroupCell($row,$col,$values[$i],'UPBGroupInput',in_array($i,[1,2,3,5],true));upbBjGroupCell($row,2,$group);}
    $row=upbBjGroupRow($canonical);upbBjGroupCell($row,1,'Sub Total GB '.$group.', Sub Kel. Barang '.$family);
   }
   $row=upbBjGroupRow($canonical);upbBjGroupCell($row,1,'Sub Total GB '.$group);
  }
  $row=upbBjGroupRow($canonical);upbBjGroupCell($row,1,'TOTAL');
  foreach(['FARMASI','SOBISCO','CANDY','TOTAL']as $label){$row=upbBjGroupRow($canonical);upbBjGroupCell($row,6,$label);upbBjGroupCell($row,9,0);}
  upbBjApplySubtotals($canonical);$bottom=upbBjBottom($canonical);foreach(['FARMASI','SOBISCO','CANDY','TOTAL']as $i=>$label)$refs[$name][$summaryColumn.($i+$summaryStart)]=$bottom[$label]['ref'];
  $table->parentNode->replaceChild($canonical,$table);
 }
 upbBjGroupRefRewrite($doc,$refs);
}
function buildUpbBjGroupTables(string $bytes,string $period):string{
 $path=tempnam(sys_get_temp_dir(),'upb-groups-');$zip=new ZipArchive();
 try{file_put_contents($path,$bytes);if($zip->open($path)!==true)throw new RuntimeException('Template UPB BJ gagal dibuka.');
 try{$doc=upbBjXml($zip->getFromName('content.xml'));$refs=[];$auto=$doc->getElementsByTagNameNS(UPB_O,'automatic-styles')->item(0);
 // Replace previous generated definitions so styles from an older upload cannot win.
 foreach(iterator_to_array($auto->childNodes)as $node)if($node instanceof DOMElement&&str_starts_with($node->getAttributeNS('urn:oasis:names:tc:opendocument:xmlns:style:1.0','name'),'UPBGroup'))$auto->removeChild($node);
 $styles='';
 foreach(['Input','InputLeft','InputRight','InputNumber','Header','Gap','LockedInput','LockedLeft','LockedRight','LockedNumber']as $kind){
  $numeric=str_ends_with($kind,'Right')||str_ends_with($kind,'Number');$gap=$kind==='Gap';$header=$kind==='Header';$locked=$header||str_starts_with($kind,'Locked');
  $properties='fo:border="'.($gap?'none':($header?'1pt solid #243b53':'0.75pt solid #526779')).'"';
  if(str_ends_with($kind,'Left'))$properties.=' fo:border-left="1.25pt solid #243b53"';
  if(str_ends_with($kind,'Right'))$properties.=' fo:border-right="1.25pt solid #243b53"';
  $properties.=' style:cell-protect="'.($locked?'protected':'none').'" fo:padding="0.08cm" fo:wrap-option="wrap"';
  if(!$gap)$properties.=' fo:background-color="'.($header?'#dcefff':'#ffffff').'"';
  $styles.='<style:style style:name="UPBGroup'.$kind.'" style:family="table-cell"'.(($numeric||$header)?' style:data-style-name="UPBGroupNumberFormat"':'').'><style:table-cell-properties '.$properties.'/><style:paragraph-properties fo:text-align="'.($header?'center':($numeric?'right':'left')).'"/><style:text-properties fo:font-size="10pt" fo:color="#18334b"'.($header?' fo:font-weight="bold"':'').'/></style:style>';
 }
 $styles.='<number:number-style style:name="UPBGroupNumberFormat" number:language="id" number:country="ID"><number:number number:decimal-places="0" number:min-integer-digits="1" number:grouping="true"/></number:number-style>';
 foreach(['No'=>1.0,'Category'=>3.2,'Code'=>2.6,'Name'=>6.0,'Quantity'=>2.2,'Unit'=>2.0,'Amount'=>3.5,'Gap'=>0.6]as $kind=>$width)$styles.='<style:style style:name="UPBGroup'.$kind.'Column" style:family="table-column"><style:table-column-properties style:column-width="'.$width.'cm"/></style:style>';
 $styles.='<style:style style:name="UPBGroupPageTitle" style:family="table-cell"><style:table-cell-properties fo:border="none"/><style:paragraph-properties fo:text-align="left"/><style:text-properties fo:font-size="16pt" fo:font-weight="bold" fo:color="#18334b"/></style:style><style:style style:name="UPBGroupCaption" style:family="table-cell"><style:table-cell-properties fo:border="none"/><style:paragraph-properties fo:text-align="left"/><style:text-properties fo:font-size="10pt" fo:color="#334e68"/></style:style>';
 $styles.='<style:style style:name="UPBGroupOriginalHidden" style:family="table"><style:table-properties table:display="false"/></style:style><style:style style:name="UPBGroupBodyRow" style:family="table-row"><style:table-row-properties style:min-row-height="0.6cm" style:use-optimal-row-height="true"/></style:style><style:style style:name="UPBGroupGuideRow" style:family="table-row"><style:table-row-properties style:min-row-height="0.9cm" style:use-optimal-row-height="true"/></style:style>';
 $auto->appendChild(upbBjFragment($doc,$styles));
 $layout=upbBjGroupLayout([],true);$dataEnd=$layout['dataEnd'];$summaryLabel=$layout['label'];$summaryValue=$layout['value'];$summaryColumn=upbBjColumnName($summaryValue);$unmappedStart=$layout['unmapped'];$unmappedColumn=upbBjColumnName($unmappedStart+7);$familyStart=$layout['family'];
 $months=['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'];
 foreach(upbBjTables($doc)as $name=>$old){$m=array_search($name,$months,true);if($m===false)continue;$unmapped=[];$records=upbBjGroupRecords($old,$unmapped);$bottom=upbBjBottom($old);$table=$doc->createElementNS(UPB_T,'table:table');$table->setAttributeNS(UPB_T,'table:name',$name);
  for($c=1;$c<=($unmapped?$unmappedStart+7:$summaryValue);$c++){$col=$doc->createElementNS(UPB_T,'table:table-column');$kinds=['No','Category','Code','Name','Quantity','Unit','Amount','Gap'];$kind=$c<=$dataEnd?$kinds[($c-1)%8]:($c===$summaryLabel?'Name':($c===$summaryValue?'Amount':($c===$unmappedStart+4?'Name':'Code')));$col->setAttributeNS(UPB_T,'table:style-name','UPBGroup'.$kind.'Column');$table->appendChild($col);}
  $rows=[];for($r=1;$r<=max($familyStart+3,6+count($unmapped),6+max(array_map('count',$records)));$r++)$rows[$r]=upbBjGroupRow($table);
  foreach($rows as $r=>$row)if($r>=7)for($c=1;$c<=$dataEnd;$c++)upbBjGroupCell($row,$c,null,$c%8===0?'UPBGroupGap':'UPBGroupInput');
  upbBjGroupCell($rows[1],1,'UPB Barang Jadi Konimex','UPBGroupHeader');upbBjGroupCell($rows[2],1,ucfirst(strtolower($name)).' '.substr($period,0,4).' | Data kumulatif sejak Januari');
  upbBjGroupCell($rows[2],10,'Tempel data pada sel putih mulai baris 7. Jumlah tiap GB tersedia di Ringkasan jumlah di kanan.');
  upbBjGroupMerge($rows[1],1,7,'UPBGroupPageTitle');upbBjGroupMerge($rows[2],1,7,'UPBGroupCaption');upbBjGroupMerge($rows[2],10,46,'UPBGroupCaption');
  foreach(upbBjGroupNames()as $i=>$group){$start=1+$i*8;upbBjGroupCell($rows[3],$start,upbBjGroupLabel($group),'UPBGroupHeader');
   // A full-width banner and subtotal band make each group a separate framed table.
   upbBjGroupMerge($rows[3],$start,7,'UPBGroupHeader');
   foreach(['No.','Jenis Barang','Kode Barang','Nama Barang','Jumlah','Satuan','Nilai (Rp)']as $j=>$label)upbBjGroupCell($rows[6],$start+$j,$label,'UPBGroupHeader');
   if(!$unmapped){upbBjGroupCell($rows[5],$start,$m+1<(int)substr($period,5,2)?'Data bulan lalu — hanya dibaca':'Isi atau tempel data di bawah ini. No. boleh kosong.','UPBGroupCaption');upbBjGroupMerge($rows[5],$start,7,'UPBGroupCaption');}
   foreach($records[$group]as $r=>$values)foreach($values as $j=>$value)upbBjGroupCell($rows[$r+7],$start+$j,$value,'UPBGroupInput',in_array($j,[1,2,3,5],true));
  }
  if($unmapped){
   upbBjGroupCell($rows[3],$unmappedStart,'CEK GB DATA LAMA','UPBGroupHeader');
   upbBjGroupCell($rows[5],$unmappedStart,'Ada '.count($unmapped).' baris data lama tanpa GB yang jelas. Datanya tetap tersimpan di tabel ini. Isi kolom GB jika kelompoknya diketahui agar masuk ke rekap kelompok.','UPBGroupHeader');
   upbBjGroupMerge($rows[5],$unmappedStart,8,'UPBGroupHeader');
   foreach(['GB','No.','Jenis Barang','Kode Barang','Nama Barang','Jumlah','Satuan','Nilai (Rp)']as $i=>$label)upbBjGroupCell($rows[6],$unmappedStart+$i,$label,'UPBGroupHeader');
   $amount=0;foreach($unmapped as $r=>$entry){upbBjGroupCell($rows[$r+7],$unmappedStart,$entry['gb'],'UPBGroupInput',true);foreach($entry['values']as $i=>$value)upbBjGroupCell($rows[$r+7],$unmappedStart+1+$i,$value,'UPBGroupInput',in_array($i,[1,2,3,5],true));$amount+=(float)($entry['values'][6]??0);}
   upbBjGroupCell($rows[$familyStart-1],$summaryLabel,'GB belum diisi','UPBGroupHeader');upbBjSetFormula(upbBjGroupCell($rows[$familyStart-1],$summaryValue,null,'UPBGroupHeader'),'SUM([.'.$unmappedColumn.'7:.'.$unmappedColumn.'1048576])',$amount);
  }
  upbBjGroupCell($rows[1],$summaryLabel,'Ringkasan jumlah','UPBGroupHeader');upbBjGroupMerge($rows[1],$summaryLabel,2,'UPBGroupHeader');
  upbBjGroupCell($rows[3],$summaryLabel,'Bagian','UPBGroupHeader');upbBjGroupCell($rows[3],$summaryValue,'Nilai (Rp)','UPBGroupHeader');
  foreach(upbBjGroupNames()as $i=>$group){$r=$i+4;$amountColumn=upbBjColumnName(7+$i*8);$cached=0;foreach($records[$group]as $values)$cached+=(float)($values[6]??0);
   upbBjGroupCell($rows[$r],$summaryLabel,upbBjGroupLabel($group),'UPBGroupHeader');
   upbBjSetFormula(upbBjGroupCell($rows[$r],$summaryValue,null,'UPBGroupHeader'),'SUM([.'.$amountColumn.'7:.'.$amountColumn.'1048576])',$cached);
  }
  foreach(['FARMASI','SOBISCO','CANDY','TOTAL']as $i=>$label){$r=$familyStart+$i;upbBjGroupCell($rows[$r],$summaryLabel,$label,'UPBGroupHeader');
   $cached=0;$parts=[];
   if($i===3){$formula='SUM([.'.$summaryColumn.'4:.'.$summaryColumn.($layout['count']+3).'])'.($unmapped?'+[.'.$summaryColumn.($familyStart-1).']':'');foreach($records as $items)foreach($items as $values)$cached+=(float)($values[6]??0);foreach($unmapped as $entry)$cached+=(float)($entry['values'][6]??0);}
   else{
    foreach(upbBjGroupNames()as $g=>$group){
     if(upbBjRecordFamily($group,'')===$label)$parts[]='[.'.$summaryColumn.($g+4).']';
     foreach($records[$group]as $values)if(upbBjRecordFamily($group,(string)($values[1]??''))===$label)$cached+=(float)($values[6]??0);
    }$formula=$parts?implode('+',$parts):'0';
   }
   upbBjSetFormula(upbBjGroupCell($rows[$r],$summaryValue,null,'UPBGroupHeader'),$formula,$cached);
   if(isset($bottom[$label]))$refs[$name][$bottom[$label]['ref']]=$summaryColumn.$r;
  }
  // Input formatting continues below the example rows, without a subtotal at the bottom.
  $blank=upbBjGroupRow($table);$blank->setAttributeNS(UPB_T,'table:number-rows-repeated','1000');for($c=1;$c<=($unmapped?$unmappedStart+7:$dataEnd);$c++)upbBjGroupCell($blank,$c,null,($c<=$dataEnd&&$c%8!==0)||($unmapped&&$c>=$unmappedStart)?'UPBGroupInput':'UPBGroupGap');
  $past=$m+1<(int)substr($period,5,2);if($past)$table->setAttributeNS(UPB_T,'table:protected','true');
  $rowNumber=1;foreach($table->childNodes as $row){if(!$row instanceof DOMElement||$row->localName!=='table-row')continue;
   if($rowNumber>=7){$row->setAttributeNS(UPB_T,'table:style-name','UPBGroupBodyRow');for($c=1;$c<=$dataEnd;$c++){$kind=$c%8===0?'Gap':(($past?'Locked':'Input').($c%8===1?'Left':($c%8===7?'Right':($c%8===5?'Number':($past?'Input':'')))));upbBjColumnCell($row,$c)->setAttributeNS(UPB_T,'table:style-name','UPBGroup'.$kind);}}
   $rowNumber+=max(1,(int)$row->getAttributeNS(UPB_T,'number-rows-repeated'));
  }
  if($m+1<(int)substr($period,5,2)){$original=$old->cloneNode(true);$original->setAttributeNS(UPB_T,'table:name','_UPB_ORIGINAL_'.$name);$original->setAttributeNS(UPB_T,'table:style-name','UPBGroupOriginalHidden');$old->parentNode->appendChild($original);}
  $old->parentNode->replaceChild($table,$old);
 }
 $spreadsheet=$doc->getElementsByTagNameNS(UPB_O,'spreadsheet')->item(0);
 if(isset(upbBjTables($doc)['PETUNJUK'])){$existing=upbBjTables($doc)['PETUNJUK'];$spreadsheet->removeChild($existing);}
 $spreadsheet->insertBefore(upbBjGuideTable($doc),$spreadsheet->firstChild);
 $settingsXml=$zip->getFromName('settings.xml');if(is_string($settingsXml)){$settings=new DOMDocument();if(@$settings->loadXML($settingsXml,LIBXML_NONET)){$ns='urn:oasis:names:tc:opendocument:xmlns:config:1.0';foreach($settings->getElementsByTagNameNS($ns,'config-item')as $item)if($item->getAttributeNS($ns,'name')==='ActiveTable')$item->nodeValue='PETUNJUK';$zip->addFromString('settings.xml',$settings->saveXML());}}
 upbBjGroupRefRewrite($doc,$refs);$zip->addFromString('content.xml',$doc->saveXML());}finally{$zip->close();}return file_get_contents($path);
 }finally{unlink($path);}
}
