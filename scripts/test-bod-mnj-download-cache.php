<?php
require __DIR__.'/test-bod-mnj-report-raw-sync.php';
// Every record is generated here; changing the label ensures an uncached synthetic fixture.
$nonce=bin2hex(random_bytes(8));
foreach($db->rows as &$row){$payload=json_decode($row['payload'],true);$bytes=base64_decode($payload['base64']);$path=tempnam('/tmp','synthetic-cache-');try{file_put_contents($path,$bytes);$zip=new ZipArchive();$zip->open($path);$xml=$zip->getFromName('content.xml');$zip->addFromString('content.xml',str_replace('GB 1','GB 1 '.$nonce,$xml));$zip->close();$payload['base64']=base64_encode(file_get_contents($path));$row['payload']=json_encode($payload);}finally{unlink($path);}}unset($row);
$start=microtime(true);$cold=loadBodMnjMonthlyDownloadOds($db,'2027-10');$coldMs=(microtime(true)-$start)*1000;
$start=microtime(true);$warm=loadBodMnjMonthlyDownloadOds($db,'2027-10');$warmMs=(microtime(true)-$start)*1000;
verifyNative($cold===$warm,'Unchanged sources reuse exact derived ODS');
// Different current input must invalidate the whole artifact, including its YTD.
$rows=[['','SALES MNJ TH 2027'],array_merge(['','PARAMETER','S/D BULAN'],$months),array_merge(['','GB 1 '.$nonce,0],[2,4,6,8,10,12,13,14,19,45])];
$db->rows[1]['payload']=json_encode(['base64'=>base64_encode(dummyOds(['BOD MNJ'=>$rows])),'formulas'=>[]]);
$changed=loadBodMnjMonthlyDownloadOds($db,'2027-10');$cells=bodMnjInputCells(upbBjTables(rawPeriodDocument($changed))['BOD MNJ']);
verifyNative($changed!==$warm&&(float)$cells[3][3]->getAttributeNS(UPB_O,'value')===45.0,'Upload changes invalidate artifact');
verifyNative((float)$cells[3][12]->getAttributeNS(UPB_O,'value')===19.0,'Historical monthly anchor unchanged');
echo 'PASS synthetic BOD cache: cold '.round($coldMs,1).'ms, warm '.round($warmMs,1).'ms; source changes invalidate, monthly history preserved. Mock DB only.'.PHP_EOL;
