<?php
require __DIR__.'/test-raw-native-period.php';require __DIR__.'/../includes/bod_mnj_input_template.php';
$months=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
$rows=[array_merge(['','PARAMETER','S/D APRIL'],$months),array_merge(['','TARGET',0],array_fill(0,12,100)),array_merge(['','AKTUAL',0],[10,20,30,40])];
$before=dummyOds(['BOD MNJ'=>$rows]);$doc=rawPeriodDocument($before);$table=upbBjTables($doc)['BOD MNJ'];
$rowNodes=[];foreach($table->childNodes as $node)if($node instanceof DOMElement&&$node->localName==='table-row')$rowNodes[]=$node;
$first=upbBjColumnCell($rowNodes[1],4);for($c=15;$c>4;$c--){$cell=upbBjColumnCell($rowNodes[1],$c);$cell->parentNode->removeChild($cell);}
$first->setAttributeNS(UPB_T,'table:number-columns-repeated','12');
$path=tempnam('/tmp','dummy-repeated-target-');try{file_put_contents($path,$before);$zip=new ZipArchive();$zip->open($path);$zip->addFromString('content.xml',$doc->saveXML());$zip->close();$before=file_get_contents($path);}finally{unlink($path);}
verifyNative(!isset(upbBjCells($table)[2][8]),'Fixture reproduces sparse-reader missing H target');
$download=protectRawNativePeriod(buildBodMnjInputTemplateOds('2026-05',$before),'2026-05');
assertBodMnjInputPeriod('2026-05',$before,$download);
$changed=$rows;$changed[1][7]=999;
try{assertBodMnjInputPeriod('2026-05',$before,dummyOds(['BOD MNJ'=>$changed]));throw new RuntimeException('Target edit accepted');}catch(InvalidArgumentException $e){verifyNative(str_contains($e->getMessage(),'H2'),'Correct repeated cell identified');}
echo "PASS synthetic repeated Jan-Dec target -> expanded May template uploads unchanged; true H target edit rejected.\n";
