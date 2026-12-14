<?php
// Generated files only; no API or database connection.
require __DIR__.'/test-raw-native-period.php';
require __DIR__.'/../includes/bod_mnj_input_template.php';
$months=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
$rows=[['','SALES MNJ TH 2025'],array_merge(['','','S/D MARET'],$months),['','GB 1',0,50,100,null]];
$jan=$rows;$jan[2]=['','GB 1',0,50];
$january=buildBodMnjRawDataOds('2025-01',buildBodMnjInputTemplateOds('2025-01',dummyOds(['BOD MNJ'=>$jan])));
$februarySource=buildBodMnjInputTemplateOds('2025-02',dummyOds(['BOD MNJ'=>$rows]));
$february=buildBodMnjRawDataOds('2025-02',$februarySource,$january,1);
$march=buildBodMnjRawDataOds('2025-03',buildBodMnjInputTemplateOds('2025-03',$februarySource),$february,2);
$cells=bodMnjInputCells(upbBjTables(rawPeriodDocument($march))['BOD MNJ']);
verifyNative((float)$cells[3][5]->getAttributeNS(UPB_O,'value')===50.0,'March download preserves monthly February, not cumulative 100');
$edit=static function($bytes,$column,$value){$doc=rawPeriodDocument($bytes);$table=upbBjTables($doc)['BOD MNJ'];$row=$table->getElementsByTagNameNS(UPB_T,'table-row')->item(2);$cell=upbBjColumnCell($row,$column);upbBjSetFormula($cell,'0',$value);$cell->removeAttributeNS(UPB_T,'formula');$path=tempnam(sys_get_temp_dir(),'mnj-baseline-');try{file_put_contents($path,$bytes);$zip=new ZipArchive();$zip->open($path);$zip->addFromString('content.xml',$doc->saveXML());$zip->close();return file_get_contents($path);}finally{unlink($path);}};
$upload=$edit($march,6,150);
assertBodMnjInputPeriod('2025-03',$march,$upload);
try{assertBodMnjInputPeriod('2025-03',$februarySource,$upload);throw new RuntimeException('Legacy cumulative baseline should reproduce rejection');}catch(InvalidArgumentException $e){verifyNative(strpos($e->getMessage(),'E3')!==false,'Legacy baseline reproduces February mismatch');}
try{assertBodMnjInputPeriod('2025-03',$march,$edit($upload,5,999));throw new RuntimeException('Historical edit accepted');}catch(InvalidArgumentException $e){verifyNative(strpos($e->getMessage(),'E3')!==false,'Real historical edits remain blocked');}
echo "PASS Jan-Feb monthly history survives March cumulative input; old baseline mismatch reproduced; actual history edits rejected.\n";
