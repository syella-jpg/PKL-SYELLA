<?php
require __DIR__.'/test-raw-native-period.php';require __DIR__.'/../includes/bod_mnj_input_template.php';
$months=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
$rows=[['','SALES MNJ TH 2026'],array_merge(['','RP.000- PPN','S/D OKTOBER'],$months),array_merge(['','GB 1','=SUM(D3:M3)'],array_fill(0,12,1234.56)),array_merge(['','BIAYA NON PRODUCT'],array_fill(0,13,null)),array_merge(['','TARGET','=SUM(D5:M5)'],array_fill(0,12,100)),array_merge(['','AKTUAL','=SUM(D6:M6)'],array_fill(0,12,50)),array_merge(['','%','=C6/C5'],array_fill(0,12,'=D6/D5'))];
$bytes=dummyOds(['BOD MNJ'=>$rows]);$out=buildBodMnjInputTemplateOds('2026-11',$bytes);$doc=rawPeriodDocument($out);$cells=upbBjCells(upbBjTables($doc)['BOD MNJ']);
verifyNative(str_contains($cells[3][3]->getAttributeNS(UPB_T,'formula'),'[.D3:.N3]'),'November includes Jan-Nov, not October or December');
verifyNative(str_contains($cells[7][3]->getAttributeNS(UPB_T,'formula'),'[.C6]/[.C5]'),'Percent is actual/target, not sum of percentages');
verifyNative($cells[3][4]->textContent==='1,235','Amounts grouped with no decimals');
verifyNative($cells[7][3]->getAttributeNS(UPB_O,'value-type')==='percentage','Percentage preserved');
$ns='urn:oasis:names:tc:opendocument:xmlns:datastyle:1.0';$found=false;
foreach($doc->getElementsByTagNameNS($ns,'number') as $n)if($n->getAttributeNS($ns,'grouping')==='true'&&$n->getAttributeNS($ns,'decimal-places')==='0')$found=true;
verifyNative($found,'ODS grouping format persisted');
echo "PASS synthetic November YTD, percent ratio, grouped integer presentation; source precision retained.\n";
$locked=protectRawNativePeriod($out,'2026-11');$path=tempnam('/tmp','dummy-bod-lock-format-');
try{
 file_put_contents($path,$locked);$book=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);$sheet=$book->getSheetByName('BOD MNJ');
 verifyNative(upbBjTables(rawPeriodDocument($locked))['BOD MNJ']->getAttributeNS(UPB_T,'protected')==='true','Native sheet protection enabled');
 foreach(['D5','N5','O5'] as $address)verifyNative($sheet->getStyle($address)->getProtection()->getLocked()==='protected','Target locked at '.$address);
 verifyNative($sheet->getStyle('N6')->getProtection()->getLocked()==='unprotected','November actual remains editable');
 verifyNative($sheet->getStyle('M6')->getProtection()->getLocked()==='protected','Past actual locked');
 verifyNative($sheet->getStyle('N7')->getProtection()->getLocked()==='protected','Formula locked');
 $native=rawPeriodDocument($locked);$nativeCells=upbBjCells(upbBjTables($native)['BOD MNJ']);
 $styleName=$nativeCells[3][4]->getAttributeNS(UPB_T,'style-name');$styleNs='urn:oasis:names:tc:opendocument:xmlns:style:1.0';$format='';
 foreach($native->getElementsByTagNameNS($styleNs,'style') as $style)if($style->getAttributeNS($styleNs,'name')===$styleName)$format=$style->getAttributeNS($styleNs,'data-style-name');
 verifyNative($format!=='','Protected cell directly references number format');$found=false;
 foreach($native->getElementsByTagNameNS($ns,'number-style') as $style)if($style->getAttributeNS($styleNs,'name')===$format){$n=$style->getElementsByTagNameNS($ns,'number')->item(0);$found=$n&&$n->getAttributeNS($ns,'grouping')==='true'&&$n->getAttributeNS($ns,'decimal-places')==='0'&&$style->getAttributeNS($ns,'country')==='US';}
 verifyNative($found&&$nativeCells[3][4]->textContent==='1,235','Protected ODS retains explicit comma format and displayed text');
 $book->disconnectWorksheets();
}finally{unlink($path);}
echo "PASS reopened protected ODS: Jan-Dec targets locked, current actual editable, formulas locked and comma formatting retained.\n";
