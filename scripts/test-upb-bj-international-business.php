<?php
require __DIR__.'/../includes/upb_bj_input_template.php';
require __DIR__.'/../includes/raw_native_period.php';
function ibGroupCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function ibGroupEdit(string $bytes,callable $edit):string{
 $p=tempnam(sys_get_temp_dir(),'ib-group-');try{file_put_contents($p,$bytes);$zip=new ZipArchive();$zip->open($p);$doc=new DOMDocument();$doc->loadXML($zip->getFromName('content.xml'));$edit($doc);$zip->addFromString('content.xml',$doc->saveXML());$zip->close();return file_get_contents($p);}finally{unlink($p);}
}
foreach(['INTERNATIONAL BUSINESS FOOD','IB FOOD','IB_FD','IBFD']as $alias)ibGroupCheck(upbBjCanonicalGroup($alias)==='INTERNATIONAL BUSINESS FOOD','IB Food alias');
foreach(['INTERNATIONAL BUSINESS FARMA','IB FARMA','IBFM','IB_PHARMA']as $alias)ibGroupCheck(upbBjCanonicalGroup($alias)==='INTERNATIONAL BUSINESS FARMA','IB Farma alias');
$source=ibGroupEdit(buildUpbBjInputTemplateOds('2026-06'),function($doc){$table=upbBjTables($doc)['JUNI'];foreach($table->childNodes as $before){if(!$before instanceof DOMElement||$before->localName!=='table-row'||trim(upbBjColumnCell($before,1)->textContent)!=='TOTAL')continue;
 foreach([['IB FOOD','SOBIS','0001','CONTOH FOOD',100],['INTERNATIONAL BUSINESS FOOD','CANDY','0002','CONTOH CANDY',50],['IBFM','FARMA','0003','CONTOH FARMA',200]]as [$group,$category,$code,$name,$amount]){$row=$doc->createElementNS(UPB_T,'table:table-row');$table->insertBefore($row,$before);foreach([1=>1,2=>$group,3=>$category,4=>$code,6=>$name,7=>1,8=>'PCS',9=>$amount]as $c=>$value)upbBjGroupCell($row,$c,$value,'UPBGroupInput',in_array($c,[2,3,4,6,8],true));}break;
}});
$download=buildUpbBjGroupTables(buildUpbBjInputTemplateOds('2026-06',$source),'2026-06');
$download=ibGroupEdit($download,function($doc){$tables=upbBjTables($doc);foreach(['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI']as $name){$cells=upbBjCells($tables[$name]);ibGroupCheck(trim($cells[3][57]->textContent)==='INTERNATIONAL BUSINESS FOOD','Food table exists');ibGroupCheck(trim($cells[3][65]->textContent)==='INTERNATIONAL BUSINESS FARMA','Farma table exists');}
 $cells=upbBjCells($tables['JUNI']);$l=upbBjGroupLayout($cells);ibGroupCheck($l['count']===11,'Eleven group layout');ibGroupCheck(!isset($cells[3][$l['unmapped']]),'IB does not go to unknown groups');
 foreach([11=>150,12=>200,$l['family']=>200,$l['family']+1=>150,$l['family']+2=>0,$l['family']+3=>350]as $r=>$expected)ibGroupCheck((float)$cells[$r][$l['value']]->getAttributeNS(UPB_O,'value')===(float)$expected,'IB summary total row '.$r);
 $canonical=upbBjTables(upbBjXml($doc->saveXML()));$totals=upbBjBottom($canonical['JUNI']);foreach(['FARMASI'=>200,'SOBISCO'=>150,'CANDY'=>0,'TOTAL'=>350]as $label=>$amount)ibGroupCheck($totals[$label]['value']===(float)$amount,'Canonical '.$label);
});
validateUpbBjOds($download,'2026-06');assertRawNativePeriod('2026-06',$source,$download);
// Read the previously issued seven-group layout with an IB record in its extra table.
$old=ibGroupEdit($download,function($doc){$old=$doc->createElementNS(UPB_T,'table:table');$old->setAttributeNS(UPB_T,'table:name','JUNI');$rows=[];for($r=1;$r<=15;$r++)$rows[$r]=upbBjGroupRow($old);
 upbBjGroupCell($rows[1],1,'UPB Barang Jadi Konimex');upbBjGroupCell($rows[2],1,'Juni 2026 | Data kumulatif sejak Januari');upbBjGroupCell($rows[1],58,'Ringkasan jumlah');upbBjGroupCell($rows[3],64,'CEK GB DATA LAMA');foreach([64=>'IB FOOD',65=>1,66=>'SOBISCO',67=>'0099',68=>'DATA LAMA IB',69=>1,70=>'PCS',71=>45]as $c=>$v)upbBjGroupCell($rows[7],$c,$v,'UPBGroupInput',in_array($c,[64,66,67,68,70],true));$previous=upbBjTables($doc)['JUNI'];$previous->parentNode->replaceChild($old,$previous);
 $tables=upbBjTables(upbBjXml($doc->saveXML()));$records=upbBjGroupRecords($tables['JUNI']);ibGroupCheck(count($records['INTERNATIONAL BUSINESS FOOD'])===1,'Old extra IB row recovered');ibGroupCheck($records['INTERNATIONAL BUSINESS FOOD'][0][2]==='0099','Old code preserved');ibGroupCheck(upbBjBottom($tables['JUNI'])['SOBISCO']['value']===45.0,'Old IB family recovered');
});
echo "PASS two IB tables every month, full-name/alias detection, separate summary, category-aware family totals, no unknown IB rows, protected history and migration from seven-group files. Synthetic ODS only.\n";
