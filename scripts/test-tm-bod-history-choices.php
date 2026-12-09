<?php
require __DIR__.'/../includes/tm_bod_template_history.php';
$rows=[];for($v=1;$v<=17;$v++)$rows[]=['version'=>$v,'design_id'=>'upload-'.$v,'design_hash'=>$v<=8?'file-a':'file-b','template_name'=>$v<=8?'A':'B'];
$before=$rows;$choices=tmBodTemplateHistoryChoices($rows,2027);
if(count($choices)!==2||$choices[0]['version']!==17||$choices[1]['version']!==8)throw new RuntimeException('Repeated activations/uploads not grouped by file');
if($rows!==$before)throw new RuntimeException('Input archive mutated');
$legacy=[['version'=>5,'design_id'=>null],['version'=>3,'design_id'=>null]];
if(count(tmBodTemplateHistoryChoices($legacy,2026))!==1)throw new RuntimeException('Built-in duplicated');
if(count(tmBodTemplateHistoryChoices($rows,2026))!==3)throw new RuntimeException('Built-in fallback missing');
if(tmBodTemplateHistoryChoices([],2026)[0]['version']!==0)throw new RuntimeException('Missing default');
// Distinct files can have the same display name and must remain distinct.
$rows=[['version'=>2,'design_id'=>'a','template_name'=>'Same'],['version'=>1,'design_id'=>'b','template_name'=>'Same']];
if(count(tmBodTemplateHistoryChoices($rows,2027))!==2)throw new RuntimeException('Different files collapsed by name');
echo "PASS history choices: one latest record per actual PPT file, repeated upload IDs collapsed by hash, different files/names preserved, default not duplicated, archive untouched. Synthetic metadata only.\n";
