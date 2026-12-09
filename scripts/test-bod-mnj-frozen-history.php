<?php
require __DIR__.'/test-raw-native-period.php';require __DIR__.'/../includes/bod_mnj_input_template.php';
$months=['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'];
$make=static function($period,$values)use($months){$rows=[array_merge(['','PARAMETER','S/D BULAN'],$months),array_merge(['','AKTUAL',0],$values)];return buildBodMnjInputTemplateOds($period,dummyOds(['BOD MNJ'=>$rows]));};
// Synthetic values in millions. September's original cumulative input is 33;
// Jan-Aug total 14, so the correct September result is 19.
$september=buildBodMnjRawDataOds('2026-09',$make('2026-09',[2,4,6,8,10,12,13,14,33]));
$old=bodMnjInputCells(upbBjTables(rawPeriodDocument($september))['BOD MNJ']);verifyNative((float)$old[2][12]->getAttributeNS(UPB_O,'value')===19.0,'Correct September anchor');
// Later file already contains a 19 in September. Re-differencing 19-14 gives the reported 5.
$octInput=$make('2026-10',[2,4,6,8,10,12,13,14,19,40]);
$bad=bodMnjInputCells(upbBjTables(rawPeriodDocument(buildBodMnjRawDataOds('2026-10',$octInput)))['BOD MNJ']);verifyNative((float)$bad[2][12]->getAttributeNS(UPB_O,'value')===5.0,'Fixture reproduces the 19 -> 5 regression');
$october=buildBodMnjRawDataOds('2026-10',$octInput,$september,9);
$new=bodMnjInputCells(upbBjTables(rawPeriodDocument($october))['BOD MNJ']);
foreach(range(4,12) as $c)verifyNative($new[2][$c]->getAttributeNS(UPB_O,'value')===$old[2][$c]->getAttributeNS(UPB_O,'value'),'January-September fixed at column '.$c);
verifyNative((float)$new[2][13]->getAttributeNS(UPB_O,'value')===7.0,'October equals cumulative40 minus locked Jan-Sep33');
$november=buildBodMnjRawDataOds('2026-11',$make('2026-11',[2,4,6,8,10,12,13,14,5,7,50]),$october,10);
$n=bodMnjInputCells(upbBjTables(rawPeriodDocument($november))['BOD MNJ']);
foreach(range(4,13) as $c)verifyNative($n[2][$c]->getAttributeNS(UPB_O,'value')===$new[2][$c]->getAttributeNS(UPB_O,'value'),'January-October fixed in November');
verifyNative((float)$n[2][14]->getAttributeNS(UPB_O,'value')===10.0,'November equals cumulative50 minus previous40');
$doc=rawPeriodDocument($november);$xp=new DOMXPath($doc);$xp->registerNamespace('t',UPB_T);verifyNative($xp->query('//*[@t:formula]')->length===0,'Historical monthly download still values only');
echo "PASS synthetic September19 remains19 in October/November; reproduces old5 bug, calculates only new months, values only. No real files/DB/API.\n";
