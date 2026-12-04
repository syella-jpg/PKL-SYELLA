<?php
require __DIR__.'/../includes/upb_bj_input_template.php';
function borderCheck(bool $ok,string $message):void{if(!$ok)throw new RuntimeException($message);}
function borderDoc(string $bytes):DOMDocument{$path=tempnam(sys_get_temp_dir(),'border-xml-');try{file_put_contents($path,$bytes);$zip=new ZipArchive();$zip->open($path);$xml=$zip->getFromName('content.xml');$zip->close();$doc=new DOMDocument();$doc->loadXML($xml);return $doc;}finally{unlink($path);}}
$first=buildUpbBjGroupTables(buildUpbBjInputTemplateOds('2026-06'),'2026-06');
$again=buildUpbBjGroupTables(buildUpbBjInputTemplateOds('2026-06',$first),'2026-06');
$doc=borderDoc($again);$styleNs='urn:oasis:names:tc:opendocument:xmlns:style:1.0';$styles=[];
foreach($doc->getElementsByTagNameNS($styleNs,'style')as $style){$name=$style->getAttributeNS($styleNs,'name');if(!str_starts_with($name,'UPBGroup'))continue;borderCheck(!isset($styles[$name]),'Old styles duplicated: '.$name);$styles[$name]=$style;}
foreach(['Input','InputLeft','InputRight','LockedInput','LockedLeft','LockedRight','Header']as $kind){$properties=$styles['UPBGroup'.$kind]->getElementsByTagNameNS($styleNs,'table-cell-properties')->item(0);borderCheck(str_contains($properties->getAttributeNS('urn:oasis:names:tc:opendocument:xmlns:xsl-fo-compatible:1.0','border'),'solid #'),'Real dark cell border missing');}
foreach(upbBjTables($doc)as $name=>$table){if(!in_array($name,['JANUARI','JUNI'],true))continue;$rows=[];foreach($table->childNodes as $row)if($row instanceof DOMElement&&$row->localName==='table-row')$rows[]=$row;
 foreach(upbBjGroupNames()as $i=>$group){$start=1+$i*8;$prefix=$name==='JUNI'?'Input':'Locked';borderCheck(upbBjColumnCell($rows[6],$start)->getAttributeNS(UPB_T,'style-name')==='UPBGroup'.$prefix.'Left','Blank first input cell outline');borderCheck(upbBjColumnCell($rows[6],$start+6)->getAttributeNS(UPB_T,'style-name')==='UPBGroup'.$prefix.'Right','Blank last column outline');borderCheck(upbBjColumnCell($rows[2],$start)->getAttributeNS(UPB_T,'number-columns-spanned')==='7','Full-width GB header');}
 $last=end($rows);borderCheck($last->getAttributeNS(UPB_T,'number-rows-repeated')==='1000','Blank table rows missing');borderCheck(upbBjColumnCell($last,2)->getAttributeNS(UPB_T,'style-name')==='UPBGroup'.($name==='JUNI'?'Input':'LockedInput'),'Borders continue through empty rows');
}
echo "PASS actual dark borders, framed blank rows, stronger outer edges, full-width headers, historic protection and replacement of old styles. Synthetic ODS only.\n";
