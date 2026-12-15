<?php
// Synthetic data only. Emit fixture JSON for the JS final-export test.
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/bod_mnj_pharma_scope.php';
$b=new \PhpOffice\PhpSpreadsheet\Spreadsheet();$s=$b->getActiveSheet();$rows=[];
foreach([2026,2025] as $year){
 $rows[]=['','BIAYA PROMOSI MNJ','TH. '.$year];$h=array_fill(0,17,'');$h[2]='S/D OCT';$h[15]='TOTAL REALISASI';$h[16]='TARGET';$rows[]=$h;
 $rows[]=array_merge(['','RP.000',$year],['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'],[$year,$year]);
 foreach(range(1,6) as $n){$r=array_fill(0,17,null);$r[1]='GB '.$n;$r[2]=$n*10;$r[15]=$n*100;$r[16]=$n*200;$rows[]=$r;}
}
$s->fromArray($rows);$out=[];
foreach(['pharma'=>[1,4],'hce'=>[2,3],'food'=>[5,6]] as $user=>$allowed){
 $GLOBALS['reportAccessUser']=$user;$out[$user]=bodMnjPharmaRows($s);
 foreach($out[$user] as $row)if(preg_match('/^GB ([1-6])$/',$row[1]??'',$m)&&!in_array((int)$m[1],$allowed,true))throw new RuntimeException('Other division leaked');
 if($out[$user][0][1]!=='BIAYA PROMOSI MNJ TH 2026'||$out[$user][1][15]!=='TOTAL REALISASI'||$out[$user][2][3]!=='Jan')throw new RuntimeException('Cost headings lost');
}
$b->disconnectWorksheets();echo json_encode($out,JSON_THROW_ON_ERROR);
