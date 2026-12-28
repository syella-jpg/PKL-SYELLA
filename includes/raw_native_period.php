<?php
require_once __DIR__.'/upb_bj_template_history.php';
require_once __DIR__.'/raw_template_protection.php';
function rawPeriodMonth(string $text): ?int {
    $text=strtoupper(trim(preg_replace('/\s+/u',' ',$text)));
    $aliases=[['JAN','JANUARI'],['FEB','FEBRUARI'],['MAR','MARET'],['APR','APRIL'],['MEI','MAY'],['JUN','JUNI'],['JUL','JULI'],['AGS','AGT','AGU','AUG','AGUSTUS'],['SEP','SEPT','SEPTEMBER'],['OKT','OCT','OKTOBER'],['NOV','NOP','NOVEMBER'],['DES','DEC','DESEMBER']];
    $text=preg_replace('/^(?:BULAN |S\/D )/','',$text);$text=preg_replace('/ 20\d{2}$/','',$text);
    foreach($aliases as $m=>$names)if(in_array($text,$names,true))return $m;
    return null;
}
/** A S/D summary before JAN is not a monthly input column, even if it names APR. */
function rawNativeMonthHeaders(array $row): array {
    $headers=[];$january=null;
    foreach($row as $c=>$cell){$month=rawPeriodMonth($cell->textContent);if($month===0)$january=$january===null?$c:max($january,$c);}
    foreach($row as $c=>$cell){
        if($january!==null&&$c<$january)continue;
        $month=rawPeriodMonth($cell->textContent);if($month===null)continue;
        for($span=0;$span<max(1,(int)$cell->getAttributeNS(UPB_T,'number-columns-spanned'));$span++)$headers[$c+$span]=$month;
    }
    return $headers;
}
/** Compare UPB BJ product inputs only; formulas/subtotals are regenerated per template. */
function rawNativeUpbBjMonthValues(DOMElement $table): array {
    $unmapped=[];$records=upbBjGroupRecords($table,$unmapped);$values=[];
    // No. is a display sequence and blank cells can be serialized as either
    // absent or empty text when the input template is regenerated. Compare
    // actual product fields, with quantity/value normalized numerically.
    $normalizeRecord=static function(array $record):array{
        $fields=array_slice($record,1);
        foreach($fields as $index=>&$value){
            if($value===null||(is_string($value)&&trim($value)==='')){$value=null;continue;}
            if(is_string($value))$value=trim($value);
            if(in_array($index,[3,5],true)&&is_numeric($value))$value=round((float)$value,8);
        }
        unset($value);return $fields;
    };
    $sortRows=static function(array &$rows):void{usort($rows,static fn($a,$b)=>strcmp(json_encode($a,JSON_UNESCAPED_UNICODE|JSON_PRESERVE_ZERO_FRACTION),json_encode($b,JSON_UNESCAPED_UNICODE|JSON_PRESERVE_ZERO_FRACTION)));};
    foreach($records as $group=>$items){$rows=array_map($normalizeRecord,$items);if($rows){$sortRows($rows);$values['group:'.$group]=$rows;}}
    $unknown=[];foreach($unmapped as $entry)$unknown[]=[trim((string)($entry['gb']??'')),$normalizeRecord($entry['values']??[])];
    if($unknown){$sortRows($unknown);$values['unmapped']=$unknown;}
    return $values;
}
function rawPeriodDocument(string $bytes): DOMDocument {
    $path=tempnam(sys_get_temp_dir(),'raw-period-');$zip=new ZipArchive();
    try{file_put_contents($path,$bytes);if($zip->open($path)!==true)throw new InvalidArgumentException('File ODS tidak valid.');try{$xml=$zip->getFromName('content.xml');if(!is_string($xml)){
                if(!class_exists('PhpOffice\\PhpSpreadsheet\\IOFactory'))require_once __DIR__.'/../vendor/autoload.php';
                $book=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);$out=tempnam(sys_get_temp_dir(),'raw-convert-');
                try{$writer=new \PhpOffice\PhpSpreadsheet\Writer\Ods($book);$writer->setPreCalculateFormulas(false);$writer->save($out);$converted=new ZipArchive();if($converted->open($out)!==true)throw new RuntimeException('Konversi template gagal.');try{$xml=$converted->getFromName('content.xml');}finally{$converted->close();}}finally{$book->disconnectWorksheets();unlink($out);}
                if(!is_string($xml))throw new InvalidArgumentException('Isi template tidak ditemukan.');
            }return upbBjXml($xml);}finally{$zip->close();}}finally{unlink($path);}
}
/** Monthly sheet contents are immutable; wide-sheet values are keyed by labels. */
function rawNativeMonthValues(DOMDocument $doc,string $period,bool $targets=false,bool $upbBjSemantic=false): array {
    $out=[];$year=substr($period,0,4);
    foreach(upbBjTables($doc) as $name=>$table){
        if(in_array(strtoupper($name),['REKAP','KESIMPULAN','PETUNJUK'],true)||(!$targets&&str_starts_with(strtoupper($name),'TARGET')))continue;
        $sheetMonth=rawPeriodMonth($name);if($targets&&$sheetMonth!==null)continue;$cells=upbBjCells($table);$active=[];$section='';$duplicates=[];$blockYear=$year;
        if($sheetMonth!==null&&($upbBjSemantic||in_array(trim($cells[1][1]->textContent??''),['UPB BJ KX — INPUT PER GB','UPB Barang Jadi Konimex'],true))){$out[$name][$sheetMonth]=rawNativeUpbBjMonthValues($table);continue;}
        foreach($cells as $r=>$row){
            foreach($row as $cell){$label=strtoupper(trim($cell->textContent));if(preg_match('/^(?:TH\.?|TAHUN)\s*(20\d{2})$/',$label,$match))$blockYear=$match[1];}
            if($sheetMonth===null&&$blockYear!==$year)continue;
            $headers=rawNativeMonthHeaders($row);
            if(count(array_unique($headers))>=2){$active=$headers;continue;}
            $labels=[];foreach($row as $c=>$cell){if($cell->hasAttributeNS(UPB_O,'value')||$cell->hasAttributeNS(UPB_T,'formula'))continue;$v=trim(preg_replace('/\s+/u',' ',$cell->textContent));if($v!=='')$labels[$c]=$v;}
            if($sheetMonth!==null){
                foreach($row as $c=>$cell){
                    $f=$cell->getAttributeNS(UPB_T,'formula');$v=$cell->hasAttributeNS(UPB_O,'value')?$cell->getAttributeNS(UPB_O,'value'):trim($cell->textContent);
                    if($f!==''||$v!=='')$out[$name][$sheetMonth][$r.':'.$c]=$f!==''?'formula:'.$f:$v;
                }
                continue;
            }
            if(!$active)continue;
            $mnj=strtoupper($name)==='MNJ';
            // BIAYA is derived from protected source rows, rather than independent input.
            if($mnj&&$r>=13&&$r<=16)continue;
            $rolling=$mnj&&preg_match('/\bTARGET ROLLING\b/i',implode('|',$labels));
            $targetRow=str_starts_with(strtoupper($name),'TARGET')||preg_match('/\b(?:TARGET|BUDGET|ANGGARAN|ROD)\b/i',implode('|',$labels));
            if($rolling)$targetRow=false;
            if((bool)$targetRow!==$targets)continue;
            $first=min(array_keys($active));$identity=implode('|',array_filter($labels,static fn($c)=>$c<$first,ARRAY_FILTER_USE_KEY));
            if($identity===''){if($labels)$section=implode('|',$labels);continue;}
            if(preg_match('/20\d{2}/',$identity,$match)&&$match[0]!==$year)continue;
            $key=$section.'|'.$identity;$occurrence=$duplicates[$key]??0;$duplicates[$key]=$occurrence+1;
            foreach($active as $c=>$m){$cell=$row[$c]??null;if(!$cell)continue;
                if($cell->hasAttributeNS(UPB_T,'formula')){$out[$name][$m][$key.'|'.$occurrence]='formula:'.$cell->getAttributeNS(UPB_T,'formula');continue;}
                $v=$cell->getAttributeNS(UPB_O,'value');if($v!=='')$out[$name][$m][$key.'|'.$occurrence]=(float)$v;
            }
        }
    }
    return $out;
}
function assertRawNativePeriod(string $period,string $before,string $after,bool $annualTargets=true,bool $upbBjSemantic=false): void {
    $oldDoc=rawPeriodDocument($before);$newDoc=rawPeriodDocument($after);
    $isUpbBj=static function(DOMDocument $doc):bool{foreach(upbBjTables($doc) as $name=>$table)if(rawPeriodMonth($name)!==null){$cells=upbBjCells($table);if(in_array(trim($cells[1][1]->textContent??''),['UPB BJ KX — INPUT PER GB','UPB Barang Jadi Konimex'],true))return true;}return false;};
    $upbBjSemantic=$upbBjSemantic||$isUpbBj($oldDoc)||$isUpbBj($newDoc);
    $old=rawNativeMonthValues($oldDoc,$period,false,$upbBjSemantic);$oldTargets=rawNativeMonthValues($oldDoc,$period,true);$oldColumns=rawNativeTargetColumns($oldDoc);unset($oldDoc);
    $new=rawNativeMonthValues($newDoc,$period,false,$upbBjSemantic);$newTargets=rawNativeMonthValues($newDoc,$period,true);$newColumns=rawNativeTargetColumns($newDoc);unset($newDoc);
    if(!$annualTargets){
        // BOD MNJ locks previous month columns, including target inputs, not the entire year.
        foreach($oldTargets as $sheet=>$months)foreach($months as $m=>$values)foreach($values as $key=>$value)$old[$sheet][$m]['target:'.$key]=$value;
        foreach($newTargets as $sheet=>$months)foreach($months as $m=>$values)foreach($values as $key=>$value)$new[$sheet][$m]['target:'.$key]=$value;
    }
    $selected=(int)substr($period,5,2)-1;
    foreach(array_unique(array_merge(array_keys($old),array_keys($new))) as $sheet)foreach(range(0,$selected-1) as $month){
        if($selected===0)break;
        $values=$old[$sheet][$month]??[];$incoming=$new[$sheet][$month]??[];
        // Numeric zero and blank are equivalent, but newly inserted past values are checked too.
        $normalize=static function(array $v):array {foreach($v as $k=>$n)if(is_numeric($n)&&abs((float)$n)<=0.000001)unset($v[$k]);ksort($v);return $v;};
        if($normalize($values)==$normalize($incoming))continue;
        $locked=substr($period,0,4).'-'.str_pad((string)($month+1),2,'0',STR_PAD_LEFT);
        $kind='realisasi';
        if(!$annualTargets)foreach(array_unique(array_merge(array_keys($values),array_keys($incoming))) as $key)if(str_starts_with($key,'target:')&&($values[$key]??null)!=($incoming[$key]??null)){$kind='target';break;}
        throw new InvalidArgumentException('UPLOAD DITOLAK! Terdapat perubahan pada '.$kind.' periode '.$locked.' yang masih terkunci. Hubungi pihak CSPPM untuk membuka periode tersebut, lalu gunakan template periode yang dikoreksi.');
    }
    require_once __DIR__.'/raw_actual_period.php';
    $targetMap=static function(array $sheets):array {$out=[];foreach($sheets as $name=>$months)foreach($months as $m=>$values)foreach($values as $key=>$v)$out[$name.':'.$key][$m]=$v;return $out;};
    if(!$annualTargets)return;
    assertRawTargetPeriod($period,$targetMap($oldTargets),$targetMap($newTargets));
    assertRawTargetPeriod($period,$oldColumns,$newColumns);

}
function guardStoredNativePeriod($db,string $table,string $period,string $bytes): void {
    $allowed=['upb bj kx','upb distr','upb non bj','bod bi opr sdm','bod_jml_sdm_input','service_level_input','BOD MNJ','mnj_input_files'];
    if(!in_array($table,$allowed,true))throw new LogicException('Sumber penguncian tidak dikenal.');
    if($table==='upb bj kx')$saved=findUpbBjTemplate($db,$period);
    else{$first=substr($period,0,4).'-01';$q=$db->prepare('SELECT base64 FROM `'.$table.'` WHERE report_period BETWEEN ? AND ? ORDER BY report_period DESC LIMIT 1');$q->bind_param('ss',$first,$period);$q->execute();$saved=$q->get_result()->fetch_assoc();$q->close();}
    if($saved){$old=base64_decode($saved['base64'],true);if($old===false)throw new RuntimeException('Data periode tersimpan tidak valid.');assertRawNativePeriod($period,$old,$bytes,true,$table==='upb bj kx');}
}
/** Preserve native cell styles while applying protection to earlier monthly inputs. */
function protectRawNativePeriod(string $bytes,string $period): string {
    $doc=rawPeriodDocument($bytes);$selected=(int)substr($period,5,2)-1;
    $styleNs='urn:oasis:names:tc:opendocument:xmlns:style:1.0';$office='urn:oasis:names:tc:opendocument:xmlns:office:1.0';
    $auto=$doc->getElementsByTagNameNS($office,'automatic-styles')->item(0);
    if(!$auto){$auto=$doc->createElementNS($office,'office:automatic-styles');$doc->documentElement->insertBefore($auto,$doc->documentElement->firstChild);}
    $formats=[];
    foreach($doc->getElementsByTagNameNS($styleNs,'style') as $style){
        $format=$style->getAttributeNS($styleNs,'data-style-name');
        if($format!=='')$formats[$style->getAttributeNS($styleNs,'name')]=$format;
    }
    $styles=[];
    $apply=static function(DOMElement $cell,bool $locked)use($doc,$auto,$styleNs,&$styles,$formats){
        $base=$cell->getAttributeNS(UPB_T,'style-name');$key=$base.'|'.($locked?'1':'0');
        if(!isset($styles[$key])){
            $name='RawPeriod'.substr(sha1($key),0,16);$node=$doc->createElementNS($styleNs,'style:style');$node->setAttributeNS($styleNs,'style:name',$name);$node->setAttributeNS($styleNs,'style:family','table-cell');if($base!=='')$node->setAttributeNS($styleNs,'style:parent-style-name',$base);
            if(isset($formats[$base]))$node->setAttributeNS($styleNs,'style:data-style-name',$formats[$base]);
            $properties=$doc->createElementNS($styleNs,'style:table-cell-properties');$properties->setAttributeNS($styleNs,'style:cell-protect',$locked?'protected':'none');$node->appendChild($properties);$auto->appendChild($node);$styles[$key]=$name;
        }
        $cell->setAttributeNS(UPB_T,'table:style-name',$styles[$key]);
    };
    foreach(upbBjTables($doc) as $name=>$table){
        if($name==='INPUT KUMULATIF'){
            foreach($table->getElementsByTagNameNS(UPB_T,'table-cell') as $cell)$apply($cell,true);
            protectRawRekapOds($table);continue;
        }
        if(in_array(strtoupper($name),['REKAP','KESIMPULAN'],true)){protectRawRekapOds($table);continue;}
        $sheetMonth=rawPeriodMonth($name);
        if($sheetMonth!==null){
            if($sheetMonth<$selected){protectRawRekapOds($table);
                $xpath=new DOMXPath($doc);$xpath->registerNamespace('raw',UPB_T);
                foreach($xpath->query('.//raw:table-cell',$table) as $cell)$apply($cell,true);}
            else{$table->removeAttributeNS(UPB_T,'protected');$table->removeAttributeNS(UPB_T,'protection-key');}
            continue;
        }
        $active=[];$hasMonthly=false;$targetColumns=[];$hasTargetColumns=false;$sparse=upbBjCells($table);$rowNumber=1;
        // Leave nonmonthly sheets and the huge repeated empty ODS tail untouched.
        $hasHeaders=false;
        foreach($sparse as $row){$found=[];foreach($row as $cell){$m=rawPeriodMonth($cell->textContent);if($m!==null)$found[$m]=true;}if(count($found)>=2){$hasHeaders=true;break;}}
        if(!$hasHeaders&&strtoupper($name)!=='BOD MNJ')continue;
        foreach(iterator_to_array($table->childNodes) as $node){
            if(!$node instanceof DOMElement||$node->localName!=='table-row')continue;
            if(!isset($sparse[$rowNumber])&&strtoupper($name)!=='BOD MNJ'){$rowNumber+=max(1,(int)$node->getAttributeNS(UPB_T,'number-rows-repeated'));continue;}
            $newTargets=[];
            $sparse[$rowNumber]=$sparse[$rowNumber]??[];
            $headers=rawNativeMonthHeaders($sparse[$rowNumber]);
            if(count(array_unique($headers))>=2){
                $active=$headers;$hasMonthly=true;$targetColumns=[];
                // BOD annual TARGET headings sit one row above the month/year row.
                if(strtoupper($name)==='BOD MNJ')foreach($sparse[$rowNumber-1]??[] as $c=>$header){
                    if(preg_match('/^TARGET(?:\s+20\d{2})?$/i',trim($header->textContent))){$targetColumns[$c]=true;$hasTargetColumns=true;}
                }
            }
            elseif(strtoupper($name)==='BOD MNJ'){
                $newTargets=[];$hasValues=false;
                foreach($sparse[$rowNumber] as $c=>$cell){
                    if($cell->hasAttributeNS(UPB_O,'value')||$cell->hasAttributeNS(UPB_T,'formula'))$hasValues=true;
                    if(preg_match('/^TARGET(?:\s+20\d{2})?$/i',trim($cell->textContent)))$newTargets[$c]=true;
                }
                if($newTargets&&!$hasValues){$targetColumns=$newTargets;$hasTargetColumns=true;}
            }
            $newTargets=$newTargets??[];
            $targetRow=false;
            if(strtoupper($name)==='BOD MNJ'&&$selected>0){
                foreach($sparse[$rowNumber] as $c=>$cell)if((!$active||$c<min(array_keys($active)))&&preg_match('/^(?:TARGET|BUDGET|ANGGARAN|ROD)(?:\s|$)/i',trim($cell->textContent)))$targetRow=true;
            }
            $column=1;
            foreach(iterator_to_array($node->childNodes) as $cell){
                if(!$cell instanceof DOMElement||!in_array($cell->localName,['table-cell','covered-table-cell'],true))continue;
                $count=max(1,(int)$cell->getAttributeNS(UPB_T,'number-columns-repeated'));
                if($cell->localName==='table-cell'){
                    $points=[$column,$column+$count];foreach(array_replace($active,$targetColumns) as $c=>$m)if($c>=$column&&$c<$column+$count){$points[]=$c;$points[]=$c+1;}
                    $points=array_values(array_unique($points));sort($points);
                    for($i=0;$i<count($points)-1;$i++){
                        $copy=$cell->cloneNode(true);$repeat=$points[$i+1]-$points[$i];if($repeat>1)$copy->setAttributeNS(UPB_T,'table:number-columns-repeated',(string)$repeat);else $copy->removeAttributeNS(UPB_T,'number-columns-repeated');
                        if(isset($active[$points[$i]])&&!$copy->hasAttributeNS(UPB_O,'value-type')){$copy->setAttributeNS(UPB_O,'office:value-type','string');if(!$copy->firstChild)$copy->appendChild($doc->createElementNS(UPB_X,'text:p'));}
                        $structure=strtoupper($name)==='BOD MNJ'&&(!isset($active[$points[$i]])||count(array_unique($headers))>=2||!$sparse[$rowNumber]);
                        if($selected===0&&isset($targetColumns[$points[$i]])&&!$newTargets&&!preg_match('/^20\d{2}(?:\.0+)?$/',$copy->getAttributeNS(UPB_O,'value')))$structure=false;
                        $apply($copy,$structure||($selected>0&&isset($targetColumns[$points[$i]]))||$targetRow||$copy->hasAttributeNS(UPB_T,'formula')||isset($active[$points[$i]])&&$active[$points[$i]]<$selected);$node->insertBefore($copy,$cell);
                    }
                    $node->removeChild($cell);
                }
                $column+=$count;
            }
            $inputColumns=array_replace($active,$targetColumns);
            if($inputColumns)for($c=$column;$c<=max(array_keys($inputColumns));$c++){
                $blank=$doc->createElementNS(UPB_T,'table:table-cell');$blank->setAttributeNS(UPB_O,'office:value-type','string');$blank->appendChild($doc->createElementNS(UPB_X,'text:p'));$apply($blank,(strtoupper($name)==='BOD MNJ'&&(!isset($active[$c])||!$sparse[$rowNumber])&&!($selected===0&&isset($targetColumns[$c])))||($selected>0&&isset($targetColumns[$c]))||$targetRow||isset($active[$c])&&$active[$c]<$selected);$node->appendChild($blank);
            }
            $rowNumber+=max(1,(int)$node->getAttributeNS(UPB_T,'number-rows-repeated'));
        }
        if(strtoupper($name)==='BOD MNJ'||($hasMonthly||$hasTargetColumns)&&$selected>0)protectRawRekapOds($table);
        elseif($hasMonthly){$table->removeAttributeNS(UPB_T,'protected');$table->removeAttributeNS(UPB_T,'protection-key');}
    }
    foreach(upbBjTables($doc) as $table)if($table->getAttributeNS(UPB_T,'protected')==='true')protectRawRekapOds($table);
    addRawNativeInstructions($doc,$auto);
    $path=tempnam(sys_get_temp_dir(),'raw-lock-');$zip=new ZipArchive();try{file_put_contents($path,$bytes);if($zip->open($path)!==true)throw new RuntimeException('Template tidak dapat dikunci.');try{$zip->addFromString('content.xml',$doc->saveXML());}finally{$zip->close();}return file_get_contents($path);}finally{unlink($path);}
}

/** Scalar annual PLAN/TARGET columns (e.g. SDM), independent of monthly layout. */
function rawNativeTargetColumns(DOMDocument $doc): array {
    $out=[];
    foreach(upbBjTables($doc) as $name=>$table){
        if(in_array(strtoupper($name),['PETUNJUK','REKAP','KESIMPULAN'],true)||rawPeriodMonth($name)!==null)continue;
        $columns=[];$duplicates=[];
        foreach(upbBjCells($table) as $row){
            $headers=[];
            foreach($row as $c=>$cell){$label=strtoupper(trim(preg_replace('/\s+/u',' ',$cell->textContent)));if(preg_match('/^(?:TARGET|PLAN|ANGGARAN)(?:\s|$)/',$label))$headers[$c]=$label;}
            // A target input row is not a column heading. In particular, BOD MNJ
            // has TARGET/AKTUAL rows below monthly headers and summary formulas.
            $hasInputs=false;$months=[];$hasDescriptor=false;
            foreach($row as $c=>$cell){
                if($cell->hasAttributeNS(UPB_O,'value')||$cell->hasAttributeNS(UPB_T,'formula'))$hasInputs=true;
                $month=rawPeriodMonth($cell->textContent);if($month!==null)$months[$month]=true;
                if($headers&&$c<min(array_keys($headers))&&trim($cell->textContent)!=='')$hasDescriptor=true;
            }
            if(count($months)>=2){$columns=[];continue;}
            $explicitAnnualHeader=(bool)preg_grep('/^(?:PLAN|ANGGARAN)\b|^TARGET\s+.*20\d{2}/',array_values($headers));
            if($headers&&!$hasInputs&&($hasDescriptor||$explicitAnnualHeader)){$columns=$headers;continue;}
            if(!$columns)continue;
            $labels=[];foreach($row as $c=>$cell)if(!isset($columns[$c])&&!$cell->hasAttributeNS(UPB_O,'value')&&!$cell->hasAttributeNS(UPB_T,'formula')){ $v=trim($cell->textContent);if($v!=='')$labels[]=$v; }
            if(!$labels)continue;$identity=implode('|',$labels);$n=$duplicates[$identity]??0;$duplicates[$identity]=$n+1;
            foreach($columns as $c=>$label){$cell=$row[$c]??null;if(!$cell||$cell->hasAttributeNS(UPB_T,'formula')||!$cell->hasAttributeNS(UPB_O,'value'))continue;$out[$name.':'.$identity.':'.$n.':'.$label][0]=(float)$cell->getAttributeNS(UPB_O,'value');}
        }
    }return $out;
}
