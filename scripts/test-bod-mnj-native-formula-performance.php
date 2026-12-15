<?php
// Synthetic spreadsheets only. No API/database access.
require __DIR__.'/test-raw-native-period.php';
require __DIR__.'/../includes/bod_mnj_input_template.php';
$rows=[['','PARAMETER',10,20,30],['','DETAIL',5,0,15],['','TOTAL',null,null,null]];
$bytes=dummyOds(['BOD MNJ'=>$rows]);$doc=rawPeriodDocument($bytes);$table=upbBjTables($doc)['BOD MNJ'];$row=$table->getElementsByTagNameNS(UPB_T,'table-row')->item(2);
foreach([3=>'SUM([.C1:.E1])',4=>'[.C3]+[.C2]',5=>'[.D3]/[.C2]'] as $col=>$formula)upbBjSetFormula(upbBjColumnCell($row,$col),$formula,999);
$values=bodMnjNativeFormulaValues($table);
verifyNative($values['3:3']===60.0&&$values['3:4']===65.0&&$values['3:5']===13.0,'Native evaluation follows formula dependencies, not stale caches');
$path=tempnam(sys_get_temp_dir(),'mnj-formula-speed-');
try{
 file_put_contents($path,$bytes);$zip=new ZipArchive();$zip->open($path);$zip->addFromString('content.xml',$doc->saveXML());$zip->close();
 $book=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);$sheet=$book->getSheetByName('BOD MNJ');
 foreach([3,4,5] as $col)verifyNative(abs($values['3:'.$col]-(float)$sheet->getCell([$col,3])->getCalculatedValue())<1e-9,'Native result matches spreadsheet calculation');
 $book->disconnectWorksheets();
 $start=microtime(true);for($i=0;$i<20;$i++)bodMnjNativeFormulaValues($table);$native=microtime(true)-$start;
 $start=microtime(true);for($i=0;$i<20;$i++){$reader=\PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);$reader->setReadEmptyCells(false);$book=$reader->load($path);$book->getSheetByName('BOD MNJ')->getCell('E3')->getCalculatedValue();$book->disconnectWorksheets();}$full=microtime(true)-$start;
 echo sprintf("Synthetic calculation benchmark (20 runs): native %.4fs; full spreadsheet %.4fs.\n",$native,$full);
}finally{unlink($path);}
upbBjSetFormula(upbBjColumnCell($row,3),'IF([.C1]>0;10;0)',999);
verifyNative(bodMnjNativeFormulaValues($table)===null,'Unrecognized formula requests full spreadsheet fallback');
upbBjSetFormula(upbBjColumnCell($row,3),'[.C3]',999);
verifyNative(bodMnjNativeFormulaValues($table)===null,'Circular formula requests normal error handling');
echo "PASS native formula parity, stale cache avoidance, unsupported/circular fallback. Synthetic only.\n";
