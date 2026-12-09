<?php
require __DIR__.'/../includes/tm_bod_annual.php';
$config=['slides'=>[['id'=>'dummy','title'=>'Dummy','subtitle'=>'','enabled'=>true]],'routes'=>[],'design'=>['uploadId'=>str_repeat('a',32),'sourceYear'=>2026,'cover'=>0,'analysis'=>1,'coverColor'=>'#ffffff','analysisColor'=>'#111111','sections'=>[]]];
foreach(['cover','analysis','manufacturing-support','marketing-sales','closing'] as $key)$config['design']['sections'][$key]=['page'=>1,'boxes'=>array_fill(0,3,['x'=>20,'y'=>40,'width'=>800,'height'=>60,'size'=>24,'color'=>'#123456','align'=>'center','text'=>'{tahun}'])];
$validated=validateTmBodTemplate($config,true);if($validated!=$config)throw new RuntimeException('Layout did not survive validation');
if(validateTmBodTemplate(json_decode(json_encode($validated),true),true)!=$config)throw new RuntimeException('History JSON roundtrip failed');
foreach(['bounds','color','align','page','type'] as $case){$bad=$config;
 if($case==='bounds')$bad['design']['sections']['cover']['boxes'][0]['x']=900;
 if($case==='color')$bad['design']['sections']['cover']['boxes'][0]['color']='red';
 if($case==='align')$bad['design']['sections']['cover']['boxes'][0]['align']='unknown';
 if($case==='page')$bad['design']['sections']['cover']['page']=12;
 if($case==='type')$bad['design']['sections']['cover']['boxes'][0]['size']='24';
 try{validateTmBodTemplate($bad,true);throw new RuntimeException('Invalid '.$case.' accepted');}catch(InvalidArgumentException $expected){}
}
unset($config['design']['sections']);validateTmBodTemplate($config,true);
echo "PASS five-part layout/history validation, bounds/colors/alignment/page/type rejection, legacy design compatibility. Synthetic config only.\n";

$config['design']['sections']=['analysis'=>['page'=>0,'boxes'=>array_fill(0,3,['x'=>0,'y'=>0,'width'=>100,'height'=>40,'size'=>20,'color'=>'#111111','align'=>'left','text'=>'','enabled'=>false])]];
if(validateTmBodTemplate($config,true)['design']['sections']['analysis']['boxes'][0]['enabled']!==false)throw new RuntimeException('Deleted box lost in history');
echo "PASS deleted box state survives template validation/history.\n";

$png='data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aX1sAAAAASUVORK5CYII=';
$config['design']['sections']['analysis']['images']=[['x'=>10,'y'=>20,'width'=>150,'height'=>80,'data'=>$png]];
$validated=validateTmBodTemplate($config,true);if($validated['design']['sections']['analysis']['images'][0]['data']!==$png)throw new RuntimeException('Image lost in history');
foreach(['type','bounds','count'] as $case){$bad=$config;if($case==='type')$bad['design']['sections']['analysis']['images'][0]['data']='data:image/svg+xml;base64,PHN2Zz4=';if($case==='bounds')$bad['design']['sections']['analysis']['images'][0]['x']=950;if($case==='count')$bad['design']['sections']['analysis']['images']=array_fill(0,6,$config['design']['sections']['analysis']['images'][0]);try{validateTmBodTemplate($bad,true);throw new RuntimeException('Invalid image accepted');}catch(InvalidArgumentException $expected){}}
echo "PASS template images/history: valid PNG retained; invalid type, geometry and image count rejected.\n";

$config['design']['sections']['analysis']['images'][0]['data']='';
if(validateTmBodTemplate($config,true)['design']['sections']['analysis']['images'][0]['data']!=='')throw new RuntimeException('Empty slot lost');
echo "PASS empty on-slide image slot saved without image data.\n";

$placed=tmBodAnalysisImagePlacements([$png,$png],['images'=>[['data'=>'','x'=>40,'y'=>150,'width'=>180,'height'=>160]]]);
if(count($placed)!==2||$placed[0]['height']!==80||$placed[1]['y']!==230)throw new RuntimeException('Analysis slot mapping failed');
try{tmBodAnalysisImagePlacements([$png],['images'=>[]]);throw new RuntimeException('Missing slot accepted');}catch(InvalidArgumentException $expected){}
echo "PASS analysis images use saved empty slots, multiple pictures retained, stale missing slot rejected.\n";
$config['name']='  TM BOD — Desain Merah  ';
$named=validateTmBodTemplate($config,true);if($named['name']!=='TM BOD — Desain Merah')throw new RuntimeException('Template name not normalized');
if(validateTmBodTemplate(json_decode(json_encode($named),true),true)['name']!==$named['name'])throw new RuntimeException('Template name lost in history');
foreach([str_repeat('x',101),[],123] as $invalid){$bad=$config;$bad['name']=$invalid;try{validateTmBodTemplate($bad,true);throw new RuntimeException('Invalid template name accepted');}catch(InvalidArgumentException $expected){}}
echo "PASS template names: trimmed Unicode, history roundtrip, length/type validation and legacy compatibility.\n";
