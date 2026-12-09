<?php
require __DIR__.'/test-raw-native-period.php';require __DIR__.'/../includes/bod_mnj_input_template.php';
$rows=[['TOTAL REALISASI','TARGET'],[2026,2026],['GB 1',2026,12345.6],['TAHUN',2025,2026],['TOTAL REALISASI','TARGET','Catatan'],[2026,2026,0]];
$bytes=buildBodMnjInputTemplateOds('2026-11',dummyOds(['BOD MNJ'=>$rows]));
foreach([$bytes,buildBodMnjInputTemplateOds('2026-11',$bytes)] as $out){
 $doc=rawPeriodDocument($out);$cells=upbBjCells(upbBjTables($doc)['BOD MNJ']);
 verifyNative($cells[2][1]->textContent==='2026'&&$cells[2][2]->textContent==='2026','Adjacent year headings have no comma');
 verifyNative($cells[4][2]->textContent==='2025'&&$cells[4][3]->textContent==='2026','Year headings with label have no comma');
 verifyNative($cells[3][2]->textContent==='2,026'&&$cells[3][3]->textContent==='12,346','Amounts retain grouping even when equal to a year');
 verifyNative($cells[6][1]->textContent==='2026'&&$cells[6][2]->textContent==='2026','Year headers remain ungrouped alongside other numeric cells');
 $ns='urn:oasis:names:tc:opendocument:xmlns:style:1.0';$numberNs='urn:oasis:names:tc:opendocument:xmlns:datastyle:1.0';$styleName=$cells[2][1]->getAttributeNS(UPB_T,'style-name');$format='';
 foreach($doc->getElementsByTagNameNS($ns,'style') as $style)if($style->getAttributeNS($ns,'name')===$styleName)$format=$style->getAttributeNS($ns,'data-style-name');
 $ok=false;foreach($doc->getElementsByTagNameNS($numberNs,'number-style') as $style)if($style->getAttributeNS($ns,'name')===$format)$ok=$style->getElementsByTagNameNS($numberNs,'number')->item(0)->getAttributeNS($numberNs,'grouping')==='false';
 verifyNative($ok,'Year cell directly references ungrouped format');
}
echo "PASS synthetic repeated year headings and nominal amounts, including repeat download.\n";
