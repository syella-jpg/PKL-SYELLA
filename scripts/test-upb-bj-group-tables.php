<?php
require __DIR__.'/../includes/upb_bj_input_template.php';
require __DIR__.'/../includes/raw_native_period.php';
function groupCheck($ok,$label){if(!$ok)throw new RuntimeException($label);}
function groupEdit(string $bytes,callable $callback):string{
 $p=tempnam(sys_get_temp_dir(),'group-test-');try{file_put_contents($p,$bytes);$z=new ZipArchive();$z->open($p);$doc=new DOMDocument();$doc->loadXML($z->getFromName('content.xml'));$callback($doc);$z->addFromString('content.xml',$doc->saveXML());$z->close();return file_get_contents($p);}finally{unlink($p);}
}
$legacy=buildUpbBjInputTemplateOds('2026-06');
$bytes=buildUpbBjGroupTables($legacy,'2026-06');
$bytes=groupEdit($bytes,function($doc){$tables=upbBjTables($doc);foreach(['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI']as $name){$cells=upbBjCells($tables[$name]);groupCheck(trim($cells[1][1]->textContent)==='UPB Barang Jadi Konimex','Monthly group layout');foreach(upbBjGroupNames()as $i=>$group){groupCheck(trim($cells[3][1+$i*8]->textContent)===upbBjGroupLabel($group),'Group beside next group');groupCheck(str_contains($cells[$i+4][upbBjGroupLayout($cells)['value']]->getAttributeNS(UPB_T,'formula'),'1048576'),'Open-ended subtotal');}}
 // Simulate pasting 12 records at once, beyond the original example rows.
 $table=$tables['JUNI'];foreach(iterator_to_array($table->childNodes)as $node)if($node instanceof DOMElement&&$node->localName==='table-row'&&$node->hasAttributeNS(UPB_T,'number-rows-repeated'))$table->removeChild($node);
 $rows=[];foreach($table->childNodes as $node)if($node instanceof DOMElement&&$node->localName==='table-row')$rows[]=$node;
 for($i=0;$i<12;$i++){$row=$rows[$i+6]??upbBjGroupRow($table);foreach([9=>$i+1,10=>'FARMA',11=>'00'.($i+1),12=>'PRODUK UJI '.($i+1),13=>1,14=>'PCS',15=>100]as $c=>$v)upbBjGroupCell($row,$c,$v,'UPBGroupInput',in_array($c,[10,11,12,14],true));}

});
validateUpbBjOds($bytes,'2026-06');
assertRawNativePeriod('2026-06',$legacy,$bytes);
$path=tempnam(sys_get_temp_dir(),'group-read-');file_put_contents($path,$bytes);$z=new ZipArchive();$z->open($path);$doc=upbBjXml($z->getFromName('content.xml'));$z->close();unlink($path);
$tables=upbBjTables($doc);$bottom=upbBjBottom($tables['JUNI']);groupCheck($bottom['FARMASI']['value']===1200.0,'All 12 rows counted at upload without cached recalculation');
$records=upbBjGroupRecords($tables['JUNI']);groupCheck(count($records['GB1'])===12,'All records preserved');groupCheck($records['GB1'][0][2]==='001','Leading-zero product code preserved');
$next=buildUpbBjInputTemplateOds('2026-07',$bytes);$next=buildUpbBjGroupTables($next,'2026-07');validateUpbBjOds($next,'2026-07');assertRawNativePeriod('2026-07',$bytes,$next);
echo "PASS January–June separate sheets, eleven adjacent groups, full-range SUM, twelve pasted rows, automatic cached totals, leading-zero codes, upload validation, protected history and July round-trip. Synthetic ODS only.\n";
