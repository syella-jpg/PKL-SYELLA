<?php
require __DIR__.'/../includes/upb_non_bj_input_template.php';
function ytdRead($bytes){$p=tempnam('/tmp','ytd-test-');file_put_contents($p,$bytes);$z=new ZipArchive();$z->open($p);$d=upbBjXml($z->getFromName('content.xml'));$z->close();unlink($p);return $d;}
foreach(['01','06','11','12'] as $month){$period='2026-'.$month;$before=ytdRead(buildUpbNonBjInputTemplateOds($period));$original=upbBjCells(array_values(upbBjTables($before))[0]);$out=addUpbNonBjTotalYtd(buildUpbNonBjInputTemplateOds($period),$period);$doc=ytdRead($out);$cells=upbBjCells(array_values(upbBjTables($doc))[0]);$found=0;
foreach($original as $r=>$row){if(trim($row[1]->textContent??'')==='TOTAL'){$found++;if($cells[$r+1][2]->localName!=='table-cell'||(int)$cells[$r+1][1]->getAttributeNS(UPB_T,'number-columns-spanned')>1)throw new RuntimeException('YTD result hidden behind merged label');if(trim($cells[$r+1][1]->textContent)!=='TOTAL YTD')throw new RuntimeException('Missing label');$want='of:=SUM([.D'.$r.':.'.chr(67+(int)$month).$r.'])';if($cells[$r+1][2]->getAttributeNS(UPB_T,'formula')!==$want)throw new RuntimeException('Wrong month range');}foreach($row as $c=>$cell){$priorLabel=trim($original[$r-1][1]->textContent??'');if($priorLabel==='TOTAL'&&$c<=2)continue;if($cell->C14N()!==$cells[$r][$c]->C14N())throw new RuntimeException('Other cell changed '.$r.','.$c);}}
if($found!==3)throw new RuntimeException('Expected BB, BK, WIP totals');
}
echo "PASS BB/BK/WIP TOTAL YTD Jan/Jun/Nov/Dec from monthly TOTAL rows; other cells and formats unchanged.\n";
