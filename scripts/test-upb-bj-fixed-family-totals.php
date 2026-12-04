<?php
require __DIR__.'/../includes/upb_bj_input_template.php';
require __DIR__.'/../includes/upb_bj_pareto.php';
require __DIR__.'/../includes/raw_native_period.php';
function fixedCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function fixedEdit(string $bytes,callable $edit):string{$p=tempnam(sys_get_temp_dir(),'fixed-family-');try{file_put_contents($p,$bytes);$zip=new ZipArchive();$zip->open($p);$doc=new DOMDocument();$doc->loadXML($zip->getFromName('content.xml'));$edit($doc);$zip->addFromString('content.xml',$doc->saveXML());$zip->close();return file_get_contents($p);}finally{unlink($p);}}
$families=['FARMASI'=>['ETHICAL','GB1','GB2','GB3','GB4','INTERNATIONAL BUSINESS FARMA','MARKETING EXTRAKSI SOLONAT','KODC'],'SOBISCO'=>['GB5','INTERNATIONAL BUSINESS FOOD'],'CANDY'=>['GB6']];
foreach($families as $family=>$groups)foreach($groups as $group)foreach(['FARMA','SOBIS','CANDY','']as $category)fixedCheck(upbBjRecordFamily($group,$category)===$family,'Fixed mapping '.$group.' must ignore category');
$amounts=['ETHICAL'=>10,'GB1'=>11,'GB2'=>12,'GB3'=>13,'GB4'=>14,'GB5'=>20,'GB6'=>30,'INTERNATIONAL BUSINESS FOOD'=>25,'INTERNATIONAL BUSINESS FARMA'=>40,'MARKETING EXTRAKSI SOLONAT'=>15,'KODC'=>16];
$source=fixedEdit(buildUpbBjInputTemplateOds('2026-06'),function($doc)use($amounts){$table=upbBjTables($doc)['JUNI'];foreach($table->childNodes as $before){if(!$before instanceof DOMElement||$before->localName!=='table-row'||trim(upbBjColumnCell($before,1)->textContent)!=='TOTAL')continue;foreach($amounts as $group=>$amount){$row=$doc->createElementNS(UPB_T,'table:table-row');$table->insertBefore($row,$before);foreach([1=>1,2=>$group,3=>'CANDY',4=>'00'.$amount,6=>'CONTOH '.$group,7=>1,8=>'PCS',9=>$amount]as $c=>$value)upbBjGroupCell($row,$c,$value,'UPBGroupInput',in_array($c,[2,3,4,6,8],true));}break;}});
$download=buildUpbBjGroupTables(buildUpbBjInputTemplateOds('2026-06',$source),'2026-06');
$download=fixedEdit($download,function($doc){$table=upbBjTables($doc)['JUNI'];$cells=upbBjCells($table);$l=upbBjGroupLayout($cells);fixedCheck($l['count']===11,'KODC must have its own table');fixedCheck(trim($cells[3][81]->textContent)==='KODC','KODC table header');fixedCheck(!isset($cells[3][$l['unmapped']]),'All eleven parts recognized');foreach([131,45,30,206]as $i=>$expected){$cell=$cells[$l['family']+$i][$l['value']];fixedCheck((float)$cell->getAttributeNS(UPB_O,'value')===(float)$expected,'Visible fixed total '.$i);fixedCheck(!str_contains($cell->getAttributeNS(UPB_T,'formula'),'SUMIF'),'Family formula must sum whole source groups');}
 $tables=upbBjTables(upbBjXml($doc->saveXML()));$bottom=upbBjBottom($tables['JUNI']);foreach(['FARMASI'=>131,'SOBISCO'=>45,'CANDY'=>30,'TOTAL'=>206]as $family=>$amount)fixedCheck($bottom[$family]['value']===$amount*1.0,'Canonical '.$family);
 $pareto=upbBjParetoData($tables['JUNI']);foreach(['FARMASI'=>131,'SOBISCO'=>45,'CANDY'=>30]as $family=>$amount)fixedCheck($pareto[$family]['total']===$amount*1.0,'Report '.$family);
});
validateUpbBjOds($download,'2026-06');assertRawNativePeriod('2026-06',$source,$download);
echo "PASS KODC own table, fixed source-group formulas independent of category, Farmasi=131, Sobisco=45, Candy=30, Total=206, canonical upload and Pareto totals. Synthetic ODS only.\n";
