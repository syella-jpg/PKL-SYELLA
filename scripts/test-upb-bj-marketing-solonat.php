<?php
require __DIR__.'/test-upb-bj-international-business.php';
foreach(['MARKETING EXTRAKSI SOLONAT','Marketing Ekstraksi Solonat','MES','SOLONAT']as $alias)ibGroupCheck(upbBjCanonicalGroup($alias)==='MARKETING EXTRAKSI SOLONAT','Marketing alias');
$source=ibGroupEdit($source,function($doc){$table=upbBjTables($doc)['JUNI'];foreach($table->childNodes as $before){if(!$before instanceof DOMElement||$before->localName!=='table-row'||trim(upbBjColumnCell($before,1)->textContent)!=='TOTAL')continue;
 $row=$doc->createElementNS(UPB_T,'table:table-row');$table->insertBefore($row,$before);foreach([1=>1,2=>'MES',3=>'FARMA',4=>'0044',6=>'CONTOH SOLONAT',7=>2,8=>'PCS',9=>300]as $c=>$v)upbBjGroupCell($row,$c,$v,'UPBGroupInput',in_array($c,[2,3,4,6,8],true));break;
}});
$download=buildUpbBjGroupTables(buildUpbBjInputTemplateOds('2026-06',$source),'2026-06');
$download=ibGroupEdit($download,function($doc){$tables=upbBjTables($doc);foreach(['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI']as $name){$cells=upbBjCells($tables[$name]);ibGroupCheck(trim($cells[3][73]->textContent)==='MARKETING EXTRAKSI SOLONAT','Marketing table every month');}
 $cells=upbBjCells($tables['JUNI']);$l=upbBjGroupLayout($cells);ibGroupCheck($l['count']===11,'Eleven group layout');ibGroupCheck(!isset($cells[3][$l['unmapped']]),'Known sources do not appear in unrecognized groups');
 foreach([13=>300,$l['family']=>500,$l['family']+1=>150,$l['family']+2=>0,$l['family']+3=>650]as $r=>$value)ibGroupCheck((float)$cells[$r][$l['value']]->getAttributeNS(UPB_O,'value')===$value*1.0,'Marketing summary row '.$r);
 $canonical=upbBjTables(upbBjXml($doc->saveXML()));$records=upbBjGroupRecords($canonical['JUNI']);ibGroupCheck(count($records['MARKETING EXTRAKSI SOLONAT'])===1,'Marketing imported once');ibGroupCheck($records['MARKETING EXTRAKSI SOLONAT'][0][2]==='0044','Code preserved');ibGroupCheck(upbBjBottom($canonical['JUNI'])['TOTAL']['value']===650.0,'Combined canonical total');
});
validateUpbBjOds($download,'2026-06');assertRawNativePeriod('2026-06',$source,$download);
foreach([7,9]as $count)ibGroupEdit($download,function($doc)use($count){
 $table=$doc->createElementNS(UPB_T,'table:table');$table->setAttributeNS(UPB_T,'table:name','JUNI');$rows=[];for($r=1;$r<=18;$r++)$rows[$r]=upbBjGroupRow($table);
 upbBjGroupCell($rows[1],1,'UPB Barang Jadi Konimex');upbBjGroupCell($rows[2],1,'Juni 2026 | Data kumulatif sejak Januari');upbBjGroupCell($rows[1],$count*8+2,'Ringkasan jumlah');if($count===9){upbBjGroupCell($rows[3],57,'INTERNATIONAL BUSINESS FOOD');upbBjGroupCell($rows[3],65,'INTERNATIONAL BUSINESS FARMA');}
 $extra=$count*8+8;upbBjGroupCell($rows[3],$extra,'CEK GB DATA LAMA');foreach(['MES',1,'FARMA','0008','SOLONAT LAMA',1,'PCS',75]as $i=>$v)upbBjGroupCell($rows[7],$extra+$i,$v,'UPBGroupInput',in_array($i,[0,2,3,4,6],true));
 $old=upbBjTables($doc)['JUNI'];$old->parentNode->replaceChild($table,$old);$canonical=upbBjTables(upbBjXml($doc->saveXML()));$records=upbBjGroupRecords($canonical['JUNI']);ibGroupCheck(count($records['MARKETING EXTRAKSI SOLONAT'])===1,'Recover Marketing from old '.$count.'-group file');ibGroupCheck(upbBjBottom($canonical['JUNI'])['TOTAL']['value']===75.0,'Recovered source amount');
});
echo "PASS Marketing named table and aliases, monthly frames, separate summary, IB and Marketing totals, preserved codes, upload guards and recovery from older 7/9-group files. Synthetic ODS only.\n";
