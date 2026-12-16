<?php
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../includes/near_ed_input_store.php';
require __DIR__.'/../includes/tm_bod_analysis_map.php';
function nearCheck($value,$message){if(!$value)throw new RuntimeException($message);}
$groups=[];
foreach(nearEdGroups() as $index=>$group){$values=['F'=>999999,'I'=>888888];foreach(nearEdBuckets() as $i=>[$label,$u,$rp]){$values[$u]=($index+1)*($i+1);$values[$rp]=10*$values[$u];}$groups[$group]=[['name'=>'Synthetic','values'=>$values]];}
$data=nearEdDashboardData($groups);nearCheck($data['GB 1'][0]===['units'=>1.0,'rupiah'=>10.0],'Only bucket totals in dashboard');
$book=buildNearEdReport('2026-10',$groups);$sheet=$book->getSheetByName('NEAR ED');
nearCheck($sheet->getCell('C9')->getValue()==999999,'Existing full-stock total unchanged');
nearCheck($sheet->getCell('C58')->getValue()==='=SUM(C54:C57)','Contiguous GB total formula');
nearCheck($sheet->getCell('D54')->getCalculatedValue()===0.1,'Ratio uses bucket sum, not full stock');
nearCheck($sheet->getCell('A64')->getValue()==='FARMA','Division recap label');
nearCheck($sheet->getCell('C68')->getCalculatedValue()==50,'FARMA combines GB 1 and GB 4');
nearCheck($sheet->getCell('C87')->getCalculatedValue()==50,'HEC combines GB 2 and GB 3');
nearCheck(isset($sheet->getMergeCells()['A64:A68']),'Merged group label');
$template=json_decode(file_get_contents(__DIR__.'/../dashboard/assets/tm-bod/template-2026.json'),true);
foreach(['FARMA'=>'base-5','HEC'=>'base-6','GB 5'=>'base-7','GB 6'=>'base-8'] as $tab=>$id)nearCheck(tmBodAnalysisTargetIds($template,'NEAR ED',$tab)===[$id],'Exact TM BOD destination '.$tab);
$path=tempnam(sys_get_temp_dir(),'near-recap-synthetic-');
try{
 foreach(['Ods','Xlsx'] as $type){$export=buildNearEdReport('2026-10',$groups);$class='PhpOffice\\PhpSpreadsheet\\Writer\\'.$type;(new $class($export))->save($path);$export->disconnectWorksheets();$loaded=\PhpOffice\PhpSpreadsheet\IOFactory::load($path);nearCheck($loaded->getSheetByName('NEAR ED')->getCell('C68')->getCalculatedValue()==50,$type.' recap roundtrip');$loaded->disconnectWorksheets();}
}finally{@unlink($path);$book->disconnectWorksheets();}
echo "PASS synthetic division recap: original data intact, formulas, percentages, merges, ODS/XLSX, four exact TM BOD destinations.\n";
