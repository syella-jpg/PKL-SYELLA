<?php
require __DIR__.'/../includes/upb_bj_input_template.php';
require __DIR__.'/../includes/raw_native_period.php';
function mappingCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function mappingEdit(string $bytes,callable $edit):string{
 $path=tempnam(sys_get_temp_dir(),'unmapped-fixture-');try{file_put_contents($path,$bytes);$zip=new ZipArchive();$zip->open($path);$doc=new DOMDocument();$doc->loadXML($zip->getFromName('content.xml'));$edit($doc);$zip->addFromString('content.xml',$doc->saveXML());$zip->close();return file_get_contents($path);}finally{unlink($path);}
}
function mappingTables(string $bytes):array{$path=tempnam(sys_get_temp_dir(),'unmapped-read-');try{file_put_contents($path,$bytes);$zip=new ZipArchive();$zip->open($path);$doc=upbBjXml($zip->getFromName('content.xml'));$zip->close();return upbBjTables($doc);}finally{unlink($path);}}
$source=mappingEdit(buildUpbBjInputTemplateOds('2026-06'),function($doc){
 $table=upbBjTables($doc)['JUNI'];
 // Product whose GB cannot be inferred from any following group subtotal.
 foreach($table->childNodes as $before){if(!$before instanceof DOMElement||$before->localName!=='table-row')continue;
  if(trim(upbBjColumnCell($before,1)->textContent)!=='TOTAL')continue;
  $row=$doc->createElementNS(UPB_T,'table:table-row');$table->insertBefore($row,$before);
  foreach([1=>99,3=>'FARMA',4=>'0099',6=>'PRODUK LAMA UJI',7=>2,8=>'PCS',9=>350]as $c=>$value)upbBjGroupCell($row,$c,$value,'UPBGroupInput',in_array($c,[3,4,6,8],true));break;
 }
});
$download=buildUpbBjGroupTables(buildUpbBjInputTemplateOds('2026-06',$source),'2026-06');
$download=mappingEdit($download,function($doc){
 $tables=upbBjTables($doc);foreach(['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI']as $name)mappingCheck(isset($tables[$name]),'Month frame missing');
 $cells=upbBjCells($tables['JUNI']);$layout=upbBjGroupLayout($cells);$extra=$layout['unmapped'];mappingCheck(trim($cells[3][$extra]->textContent)==='CEK GB DATA LAMA','Unmapped records visible');
 mappingCheck(trim($cells[7][$extra+3]->textContent)==='0099','Product code preserved');mappingCheck(trim($cells[7][$extra+4]->textContent)==='PRODUK LAMA UJI','Product name preserved');mappingCheck((float)$cells[7][$extra+7]->getAttributeNS(UPB_O,'value')===350.0,'Amount preserved');mappingCheck((float)$cells[$layout['family']+3][$layout['value']]->getAttributeNS(UPB_O,'value')===350.0,'Grand total includes unmapped records');mappingCheck(str_contains($cells[5][$extra]->textContent,'1 baris')&&str_contains($cells[5][$extra]->textContent,'tetap tersimpan'),'Accurate warning stays inside CEK table');mappingCheck(!str_contains($cells[5][1]->textContent??'','1 baris'),'Warning does not overlay main tables');
});
validateUpbBjOds($download,'2026-06');assertRawNativePeriod('2026-06',$source,$download);
$unmappedRoundTrip=mappingTables($download);
$unmapped=[];upbBjGroupRecords($unmappedRoundTrip['JUNI'],$unmapped);mappingCheck(count($unmapped)===1&&$unmapped[0]['values'][2]==='0099','Unmapped row survives upload validation');
$next=buildUpbBjGroupTables(buildUpbBjInputTemplateOds('2026-07',$download),'2026-07');$nextTables=mappingTables($next);$nextCells=upbBjCells($nextTables['JULI']);$nextLayout=upbBjGroupLayout($nextCells);mappingCheck(trim($nextCells[7][$nextLayout['unmapped']+3]->textContent)==='0099','Unmapped code survives next template generation');mappingCheck((float)$nextCells[$nextLayout['family']+3][$nextLayout['value']]->getAttributeNS(UPB_O,'value')===350.0,'Unmapped amount remains in grand total');
$mapped=mappingEdit($download,function($doc){$table=upbBjTables($doc)['JUNI'];$extra=upbBjGroupLayout(upbBjCells($table))['unmapped'];foreach($table->childNodes as $r=>$row){if(!$row instanceof DOMElement||$row->localName!=='table-row')continue;$cell=upbBjColumnCell($row,$extra+3);if(trim($cell->textContent)==='0099'){upbBjGroupCell($row,$extra,'GB 2','UPBGroupInput',true);break;}}});
validateUpbBjOds($mapped,'2026-06');assertRawNativePeriod('2026-06',$source,$mapped);
$mapped=mappingEdit($mapped,function($doc){$xml=$doc->saveXML();$tables=upbBjTables(upbBjXml($xml));$records=upbBjGroupRecords($tables['JUNI']);mappingCheck(count($records['GB2'])===1,'Mapped row imported once');mappingCheck($records['GB2'][0][2]==='0099','Mapped code retained');mappingCheck(upbBjBottom($tables['JUNI'])['FARMASI']['value']===350.0,'Mapped Farmasi total');});
echo "PASS history-backed download retains month frames and unresolved product/code/amount; warning stays in CEK GB table without overlaying inputs; unchanged upload preserves the row and grand total; assigning GB imports once without changing prior months. Synthetic ODS only.\n";
