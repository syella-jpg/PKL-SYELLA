<?php
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/upload_precheck.php';
$GLOBALS['reportAccessUser']='admin 1';
class BodPrecheckDb{public array $queries=[],$rows=[],$legacy=[];function prepare($sql){if(!str_starts_with($sql,'SELECT '))throw new RuntimeException('Unexpected write');if(str_contains($sql,'SELECT base64 FROM `BOD MNJ`'))throw new RuntimeException('Regression: base64 column does not exist');$this->queries[]=$sql;return new BodPrecheckQuery(str_contains($sql,'FROM `BOD MNJ`')?$this->rows:(str_contains($sql,'FROM bod_mnj_files')?$this->legacy:[]));}}
class BodPrecheckQuery{function __construct(private array $rows){}function bind_param($types,&...$args){}function execute(){}function close(){}function get_result(){return new BodPrecheckResult($this->rows);}}
class BodPrecheckResult{function __construct(private array $rows){}function fetch_all($mode){return $this->rows;}}
function fixtureBod($jan,$feb){$b=new \PhpOffice\PhpSpreadsheet\Spreadsheet();$s=$b->getActiveSheet();$s->setTitle('BOD MNJ');$s->fromArray([['SALES MNJ TH 2026'],['PARAMETER','JAN','FEB'],['Dummy GB1',$jan,$feb]]);$p=tempnam('/tmp','dummy-bod-precheck-');try{$w=new \PhpOffice\PhpSpreadsheet\Writer\Ods($b);$w->setPreCalculateFormulas(false);$w->save($p);return file_get_contents($p);}finally{unlink($p);$b->disconnectWorksheets();}}
$db=new BodPrecheckDb();$before=fixtureBod(10,20);$db->rows=[['payload'=>json_encode(['base64'=>base64_encode($before),'formulas'=>[]])]];$snapshot=$db->rows;$path=tempnam('/tmp','dummy-bod-current-');
try{
 file_put_contents($path,fixtureBod(10,30));uploadPrecheckInput($db,'BOD MNJ','2026-02',$path);
 file_put_contents($path,fixtureBod(999,30));try{uploadPrecheckInput($db,'BOD MNJ','2026-02',$path);throw new RuntimeException('Past changes accepted');}catch(InvalidArgumentException $e){if(!str_starts_with($e->getMessage(),'UPLOAD DITOLAK!'))throw $e;}
 file_put_contents($path,$before);$db->legacy=$db->rows;$db->rows=[];uploadPrecheckInput($db,'BOD MNJ','2026-02',$path);
 $db->legacy=[];uploadPrecheckInput($db,'BOD MNJ','2026-02',$path);
 $db->rows=[['payload'=>json_encode(['base64'=>'invalid%%%'])]];try{uploadPrecheckInput($db,'BOD MNJ','2026-02',$path);throw new LogicException('Corrupt history accepted');}catch(RuntimeException $e){if(!str_contains($e->getMessage(),'Riwayat file'))throw $e;}
 if($snapshot[0]['payload']!==json_encode(['base64'=>base64_encode($before),'formulas'=>[]]))throw new RuntimeException('Baseline changed');
}finally{unlink($path);}
echo "PASS synthetic BOD MNJ precheck: JSON payload/base64 schema, current month accepted, past edits rejected, legacy fallback, absent history and corrupt payload, SELECT-only. No real DB or user files.\n";
