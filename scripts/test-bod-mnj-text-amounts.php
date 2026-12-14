<?php
// Synthetic ODS only; no API or database.
require __DIR__.'/test-raw-native-period.php';
require __DIR__.'/../includes/bod_mnj_input_template.php';
$months=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
$rows=[['','SALES MNJ TH 2025'],array_merge(['','','S/D APRIL'],$months),['','GB 1',0,50000000,100000000,'150,000,000','200.000.000']];
$source=buildBodMnjInputTemplateOds('2025-04',dummyOds(['BOD MNJ'=>$rows]));
$output=buildBodMnjRawDataOds('2025-04',$source);
$cells=bodMnjInputCells(upbBjTables(rawPeriodDocument($output))['BOD MNJ']);
foreach(range(4,7) as $c)verifyNative((float)$cells[3][$c]->getAttributeNS(UPB_O,'value')===50000000.0,'Numeric Jan-Feb and text March-April all produce correct monthly values');
$doc=rawPeriodDocument($source);$row=upbBjTables($doc)['BOD MNJ']->getElementsByTagNameNS(UPB_T,'table-row')->item(2);$bad=upbBjColumnCell($row,7);$bad->removeAttributeNS(UPB_O,'value');foreach($bad->getElementsByTagNameNS(UPB_X,'p') as $p)$p->nodeValue='invalid';
try{bodMnjInputAmount($bad);throw new RuntimeException('Invalid amount accepted');}catch(InvalidArgumentException $expected){}
echo "PASS numeric/text March-April cumulative inputs, comma/dot thousands groups, and invalid text rejected.\n";
