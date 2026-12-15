<?php
// Synthetic workbook only; no API or database.
require __DIR__.'/test-raw-native-period.php';
require __DIR__.'/../includes/bod_mnj_input_template.php';
$months=['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
$rows=[['','SALES MNJ TH 2025'],['','','S/D JANUARI','REAL'],array_merge(['','RP.000- PPN',2026],$months),array_merge(['','GB 1',0],[2026,2100]),['','BIAYA NON PRODUCT (000.000)'],array_merge(['','',2026],$months),array_merge(['','TARGET',0],[2026,2200])];
$rows[1]=array_pad($rows[1],17,'');$rows[1][15]='TOTAL REALISASI';$rows[1][16]='TARGET';
$rows[2]=array_merge($rows[2],[2026,2026]);
foreach(['2025-01','2026-02','2027-03'] as $period){
 $rows[0][1]='SALES MNJ TH '.substr($period,0,4);
 $input=buildBodMnjInputTemplateOds($period,dummyOds(['BOD MNJ'=>$rows]));
 foreach([$input,buildBodMnjRawDataOds($period,$input)] as $bytes){
  $doc=rawPeriodDocument($bytes);$table=upbBjTables($doc)['BOD MNJ'];$cells=bodMnjInputCells($table);
  foreach([3,6] as $r){
   $cell=$cells[$r][3];verifyNative($cell->getAttributeNS(UPB_O,'value')===substr($period,0,4),'Numeric year follows selected period');
   verifyNative(trim($cell->textContent)===substr($period,0,4),'Visible year has no comma: '.json_encode([$period,$r,$cell->textContent]));
   $xp=new DOMXPath($doc);$xp->registerNamespace('s','urn:oasis:names:tc:opendocument:xmlns:style:1.0');$xp->registerNamespace('n','urn:oasis:names:tc:opendocument:xmlns:datastyle:1.0');
   $style=$xp->query('//s:style[@s:name="'.$cell->getAttributeNS(UPB_T,'style-name').'"]')->item(0);
   $format=$style->getAttributeNS('urn:oasis:names:tc:opendocument:xmlns:style:1.0','data-style-name');
   verifyNative($xp->query('//n:number-style[@s:name="'.$format.'"]/n:number[@n:grouping="false"]')->length===1,'Year style disables thousands grouping');
  }
  foreach([16,17] as $c){
   verifyNative($cells[3][$c]->getAttributeNS(UPB_O,'value')===substr($period,0,4),'Annual header numeric year follows selected period');
   verifyNative(trim($cells[3][$c]->textContent)===substr($period,0,4),'Annual header visible year follows selected period');
  }
  verifyNative((float)$cells[4][4]->getAttributeNS(UPB_O,'value')===2026.0,'Monetary amount 2026 is preserved');
  foreach([4,6] as $c){
   $cell=$c===6?upbBjColumnCell($table->getElementsByTagNameNS(UPB_T,'table-row')->item(3),6):$cells[4][$c];$style=$xp->query('//s:style[@s:name="'.$cell->getAttributeNS(UPB_T,'style-name').'"]')->item(0);
   $format=$style->getAttributeNS('urn:oasis:names:tc:opendocument:xmlns:style:1.0','data-style-name');
   verifyNative($xp->query('//n:number-style[@s:name="'.$format.'"]/n:number[@n:grouping="true"]')->length===1,'Populated and blank amount cells retain thousands grouping');
  }

 }
}
echo "PASS period year headers without commas for 2025–2027 input/monthly downloads; monetary 2026 preserved.\n";
