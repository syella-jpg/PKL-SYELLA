<?php
// Generated ODS only; no API, database, or private workbook.
require __DIR__.'/test-raw-native-period.php';
require __DIR__.'/../includes/bod_mnj_input_template.php';
$months=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
$rows=[['','SALES MNJ TH 2025'],array_merge(['','','S/D FEBRUARI'],$months),['','GB 1',0,50,100],['','BIAYA NON PRODUCT (000.000)'],array_merge(['','','S/D FEBRUARI'],$months),['','Target',0,0,0],['','Aktual',0,0,0],['','%',0,0,0]];
$base=buildBodMnjInputTemplateOds('2025-02',dummyOds(['BOD MNJ'=>$rows]));
foreach(['SUM([.D3];50)','IF([.D3]>0;[.D3]*2;0)','IF([.D3]<0;100;"")'] as $formula){
 $doc=rawPeriodDocument($base);$table=upbBjTables($doc)['BOD MNJ'];$row=$table->getElementsByTagNameNS(UPB_T,'table-row')->item(2);$detail=upbBjColumnCell($row,5);
 $detail->setAttributeNS(UPB_T,'table:formula','of:='.$formula);$detail->removeAttributeNS(UPB_O,'value');$detail->setAttributeNS(UPB_O,'office:value-type','string');foreach($detail->getElementsByTagNameNS(UPB_X,'p') as $p)$p->nodeValue='#VALUE!';
 $percent=upbBjColumnCell($table->getElementsByTagNameNS(UPB_T,'table-row')->item(7),4);$percent->setAttributeNS(UPB_T,'table:formula','of:=[.D7]/[.D6]');$percent->removeAttributeNS(UPB_O,'value');foreach($percent->getElementsByTagNameNS(UPB_X,'p') as $p)$p->nodeValue='#DIV/0!';
 $path=tempnam(sys_get_temp_dir(),'bod-no-cache-');try{file_put_contents($path,$base);$zip=new ZipArchive();$zip->open($path);$zip->addFromString('content.xml',$doc->saveXML());$zip->close();$input=file_get_contents($path);}finally{unlink($path);}
 $output=buildBodMnjRawDataOds('2025-02',$input);$cells=bodMnjInputCells(upbBjTables(rawPeriodDocument($output))['BOD MNJ']);
 if(strpos($formula,'<0')!==false)verifyNative(!isset($cells[3][5])||$cells[3][5]->getAttributeNS(UPB_O,'value')==='','Valid blank-result formula remains blank');
 else verifyNative((float)$cells[3][5]->getAttributeNS(UPB_O,'value')===50.0,'Missing source cache calculated before cumulative conversion');
 verifyNative((float)$cells[8][4]->getAttributeNS(UPB_O,'value')===0.0,'Uncached percentage error rebuilt from actual/target without rejecting download');
}
echo "PASS uncached SUM/IF inputs, native and spreadsheet fallback, blank formula result, and derived percentage error. No re-upload needed.\n";
