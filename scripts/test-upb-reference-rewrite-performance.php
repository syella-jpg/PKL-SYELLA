<?php
// Large synthetic XML only. No API, DB or private workbook.
require_once __DIR__.'/../includes/upb_bj_template_history.php';
$doc=new DOMDocument();$row='<table:table-row>'.str_repeat('<table:table-cell><text:p>synthetic product</text:p></table:table-cell>',7).'</table:table-row>';
$xml='<office:document-content xmlns:office="'.UPB_O.'" xmlns:table="'.UPB_T.'" xmlns:text="'.UPB_X.'"><office:body><office:spreadsheet><table:table table:name="JANUARI">'.str_repeat($row,12000).'<table:table-row><table:table-cell table:formula="of:=SUM([JANUARI.I100];[\'JANUARI\'.I101])"/></table:table-row></table:table></office:spreadsheet></office:body></office:document-content>';
$doc->loadXML($xml);unset($xml,$row);
$before=$doc->saveXML();$start=microtime(true);upbBjGroupRefRewrite($doc,[]);$empty=microtime(true)-$start;
if($before!==$doc->saveXML())throw new RuntimeException('Unrelated template modified');
$start=microtime(true);upbBjGroupRefRewrite($doc,['JANUARI'=>['I100'=>'I200','I101'=>'I201']]);$elapsed=microtime(true)-$start;
$xp=new DOMXPath($doc);$xp->registerNamespace('t',UPB_T);$cell=$xp->query('//t:table-cell[@t:formula]')->item(0);
if($cell->getAttributeNS(UPB_T,'formula')!=="of:=SUM([JANUARI.I200];['JANUARI'.I201])")throw new RuntimeException('References not rewritten correctly');
if($empty>1||$elapsed>3)throw new RuntimeException('Formula-only rewrite exceeded local regression bound');
echo 'PASS 84,000 ordinary cells: empty mapping '.round($empty,4).'s; formula rewrite '.round($elapsed,4)."s; unrelated cells unchanged.\n";
