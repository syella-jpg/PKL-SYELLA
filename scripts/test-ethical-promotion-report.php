<?php
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/ethical_source_template.php';
$records=[['year'=>2026],['year'=>2025]];$promotion=array_fill(0,12,[1500000,250000]);$result=mergeEthicalSourceActuals($records,[['report_year'=>2026,'payload'=>json_encode(['_promotion'=>$promotion])]]);if($result[0]['promotion']!==$promotion||isset($result[1]['promotion']))throw new RuntimeException('Promotion API year mapping failed');echo "PASS stored promotion reaches ETHICAL API in correct year independently of product actual fields. Dummy only.\n";
