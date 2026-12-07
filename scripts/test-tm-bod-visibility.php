<?php
require_once __DIR__.'/../includes/report_access.php';
require_once __DIR__.'/../includes/tm_bod_visibility.php';
function check($ok,$message) { if (!$ok) throw new RuntimeException($message); }
$template=json_decode(file_get_contents(__DIR__.'/../dashboard/assets/tm-bod/template-2026.json'),true);
$GLOBALS['reportAccessUser']='direksi';$GLOBALS['reportUserPermissions']=portalUserDefaults('direksi');
$ids=tmBodVisibleIds($template);
foreach(['base-22','base-24','base-27','base-31','base-34','base-43','base-48','base-52'] as $id)check(in_array($id,$ids,true),'Missing financial slide '.$id);
foreach(['base-1','base-18','base-11'] as $id)check(in_array($id,$ids,true),'Director category missing '.$id);
$before=json_encode($template);$view=tmBodVisibleTemplate($template);check(json_encode($template)===$before,'Source template mutated');
$content=['Q4'=>array_column($template['slides'],'id'),'Q4-custom-slides'=>[['id'=>'custom-a','after'=>'base-22','value'=>'allowed'],['id'=>'custom-b','after'=>'base-2','value'=>'secret']]];
$filtered=tmBodVisibleContent($content,$template,'Q4');check(str_contains(json_encode($filtered),'secret'),'Director other category child missing');check($filtered['Q4-section-values']->{'base-22'}==='base-22','Legacy indices changed');check(count($filtered['Q4-custom-slides'])===2,'Allowed child lost');
$GLOBALS['reportAccessUser']='pharma';$GLOBALS['reportUserPermissions']=['dashboard:tm','dashboard:selling-out','dashboard:mcm'];$ids=tmBodVisibleIds($template);check(in_array('base-28',$ids,true),'Pharma missing');check(!in_array('base-35',$ids,true),'Food leaked to Pharma');check(!in_array('base-27',$ids,true),'Corporate leaked');
$GLOBALS['reportAccessUser']='gb 5';$ids=tmBodVisibleIds($template);check(in_array('base-35',$ids,true),'GB5 missing');check(!in_array('base-38',$ids,true),'GB6 leaked');
$GLOBALS['reportAccessUser']='limited';$GLOBALS['reportUserPermissions']=['dashboard:tm','dashboard:cost-saving'];$ids=tmBodVisibleIds($template);check($ids===['base-10'],'Feature grant not respected');
$GLOBALS['reportAccessUser']='admin 1';$GLOBALS['reportUserPermissions']=portalUserDefaults('admin 1');check(tmBodVisibleTemplate($template)===$template,'Admin template changed');check(tmBodVisibleContent($content,$template,'Q4')===$content,'Admin content changed');
echo "PASS director category access, department permissions, GB isolation, custom slides, legacy value alignment, and unchanged admin/source content. Synthetic fixtures only.\n";
