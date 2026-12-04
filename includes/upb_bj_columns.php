<?php
/** Convert the visible one-column code layout at the workbook boundary. */
function upbBjShiftColumnRefs(string $text,bool $compact,bool $local,array $months):string {
    return preg_replace_callback('/\[([^\]]+)\]/',static function($match)use($compact,$local,$months){
        $parts=explode(':',$match[1]);
        foreach($parts as &$part){
            if(!preg_match('/^(.*\.)(\$?)([A-Z]+)(\$?\d+)$/',$part,$ref))continue;
            $sheet=trim($ref[1],".'$");
            if(!($sheet===''?$local:in_array($sheet,$months,true)))continue;
            $number=0;foreach(str_split($ref[3])as $char)$number=$number*26+ord($char)-64;
            if($compact&&$number>=5)$number--;elseif(!$compact&&$number>=5)$number++;
            $letters='';while($number>0){$number--;$letters=chr(65+$number%26).$letters;$number=intdiv($number,26);}
            $part=$ref[1].$ref[2].$letters.$ref[4];
        }unset($part);return '['.implode(':',$parts).']';
    },$text);
}
function upbBjConvertCodeColumns(DOMDocument $doc,bool $compact):void {
    $months=['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI','JULI','AGUSTUS','SEPTEMBER','OKTOBER','NOVEMBER','DESEMBER'];
    $changed=[];
    foreach(upbBjTables($doc)as $name=>$table){
        if(!in_array($name,$months,true))continue;
        $cells=upbBjCells($table);$isCompact=trim($cells[6][4]->textContent??'')==='Kode'&&trim($cells[6][5]->textContent??'')==='Nama';
        if($compact===$isCompact)continue;
        $changed[]=$name;
        foreach(iterator_to_array($table->childNodes)as $row){
            if(!$row instanceof DOMElement||$row->localName!=='table-row')continue;
            $metadata=false;
            foreach($row->childNodes as $cell)if($cell instanceof DOMElement&&in_array($cell->localName,['table-cell','covered-table-cell'],true)){$metadata=in_array(trim($cell->textContent),['Bulan Tahun','Sub Kelompok Barang','Group Brand'],true);break;}
            // The first three caption rows have ':' at D and their text at E.
            $column=$metadata?4:5;
            if($compact){
                $removed=upbBjColumnCell($row,$column);
                $position=1;
                foreach($row->childNodes as $cell){
                    if(!$cell instanceof DOMElement||!in_array($cell->localName,['table-cell','covered-table-cell'],true))continue;
                    $span=max(1,(int)$cell->getAttributeNS(UPB_T,'number-columns-spanned'));
                    if($position<$column&&$position+$span>$column)$cell->setAttributeNS(UPB_T,'table:number-columns-spanned',(string)($span-1));
                    $position+=max(1,(int)$cell->getAttributeNS(UPB_T,'number-columns-repeated'));
                }
                $row->removeChild($removed);
            }else{
                $before=upbBjColumnCell($row,$column);$position=1;$covered=false;
                foreach($row->childNodes as $cell){
                    if(!$cell instanceof DOMElement||!in_array($cell->localName,['table-cell','covered-table-cell'],true))continue;
                    $span=max(1,(int)$cell->getAttributeNS(UPB_T,'number-columns-spanned'));
                    if($position<$column&&$position+$span>=$column&&$span>1){$cell->setAttributeNS(UPB_T,'table:number-columns-spanned',(string)($span+1));$covered=true;}
                    // Kode was a two-column merge, now a single D cell.
                    if(!$metadata&&$position===4&&trim($cell->textContent)==='Kode'){$cell->setAttributeNS(UPB_T,'table:number-columns-spanned','2');$covered=true;}
                    $position+=max(1,(int)$cell->getAttributeNS(UPB_T,'number-columns-repeated'));
                }
                $new=$doc->createElementNS(UPB_T,$covered?'table:covered-table-cell':'table:table-cell');
                if($metadata)$new->appendChild($doc->createElementNS(UPB_X,'text:p',':'));
                $row->insertBefore($new,$before);
            }
        }
        // Column definitions carry widths. Split repeated definitions before changing E.
        $position=1;
        foreach(iterator_to_array($table->childNodes)as $node){
            if(!$node instanceof DOMElement||$node->localName!=='table-column')continue;
            $repeat=max(1,(int)$node->getAttributeNS(UPB_T,'number-columns-repeated'));
            if($position<=5&&$position+$repeat>5){
                $left=5-$position;$right=$repeat-$left-1;
                if($left){$copy=$node->cloneNode(true);$copy->setAttributeNS(UPB_T,'table:number-columns-repeated',(string)$left);$table->insertBefore($copy,$node);}
                if(!$compact){$copy=$node->cloneNode(true);$copy->removeAttributeNS(UPB_T,'number-columns-repeated');$table->insertBefore($copy,$node);$table->insertBefore($copy->cloneNode(true),$node);}
                if($right){$node->setAttributeNS(UPB_T,'table:number-columns-repeated',(string)$right);}else $table->removeChild($node);
                break;
            }$position+=$repeat;
        }
    }
    if(!$changed)return;
    foreach(upbBjTables($doc)as $name=>$table)foreach($table->getElementsByTagNameNS(UPB_T,'table-cell')as $cell){
        if(!$cell->hasAttributeNS(UPB_T,'formula'))continue;
        $cell->setAttributeNS(UPB_T,'table:formula',upbBjShiftColumnRefs($cell->getAttributeNS(UPB_T,'formula'),$compact,in_array($name,$changed,true),$changed));
    }
}
function compactUpbBjCodeColumns(string $bytes):string {
    $path=tempnam(sys_get_temp_dir(),'upb-columns-');$zip=new ZipArchive();
    try{file_put_contents($path,$bytes);if($zip->open($path)!==true)throw new RuntimeException('Template UPB BJ tidak valid.');
        try{$doc=upbBjXml($zip->getFromName('content.xml'));upbBjConvertCodeColumns($doc,true);$zip->addFromString('content.xml',$doc->saveXML());}finally{$zip->close();}
        return file_get_contents($path);
    }finally{unlink($path);}
}
