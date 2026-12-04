<?php
require __DIR__.'/../includes/upb_bj_input_template.php';
function codeCheck($ok,$label){if(!$ok)throw new RuntimeException($label);}
$bytes=buildUpbBjInputTemplateOds('2026-06');
$compact=compactUpbBjCodeColumns($bytes);
$p=tempnam(sys_get_temp_dir(),'code-test-');
try{
 file_put_contents($p,$compact);$zip=new ZipArchive();$zip->open($p);$xml=$zip->getFromName('content.xml');$zip->close();
 $doc=new DOMDocument();$doc->loadXML($xml);$tables=upbBjTables($doc);
 foreach(['JANUARI','FEBRUARI','MARET','APRIL','MEI','JUNI']as $name){
  $cells=upbBjCells($tables[$name]);
  codeCheck(trim($cells[6][4]->textContent??'')==='Kode',$name.' code D');
  codeCheck(trim($cells[6][5]->textContent??'')==='Nama',$name.' name E');
  codeCheck((int)$cells[6][4]->getAttributeNS(UPB_T,'number-columns-spanned')===1,$name.' code single column');
  codeCheck(str_contains($tables[$name]->textContent,'Mulai 01/2026 Hingga'),'Caption preserved');
 }
 $expanded=upbBjTables(upbBjXml($xml));
 foreach(['JANUARI','JUNI']as $name){$cells=upbBjCells($expanded[$name]);codeCheck(trim($cells[6][6]->textContent??'')==='Nama','Legacy reader name F');codeCheck(isset(upbBjBottom($expanded[$name])['TOTAL']),'Legacy totals readable');}
 codeCheck(upbBjShiftColumnRefs("of:=SUM([.I7:.I10])+['JUNI'.G7]+['REKAP'.E7]",true,true,['JUNI'])==="of:=SUM([.H7:.H10])+['JUNI'.F7]+['REKAP'.E7]",'Formula references shift, REKAP unchanged');
 validateUpbBjOds($compact,'2026-06');
 $next=buildUpbBjInputTemplateOds('2026-07',$compact);validateUpbBjOds($next,'2026-07');
 echo "PASS single Kode D, Nama E across January–June, captions, formula shifts, legacy normalization, upload validation and July history generation. Synthetic templates only.\n";
}finally{unlink($p);}
