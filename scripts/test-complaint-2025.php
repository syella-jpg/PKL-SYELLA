<?php
require __DIR__.'/../vendor/autoload.php';require __DIR__.'/../includes/complaint_input.php';
function complaint2025Check($ok,$message){if(!$ok)throw new RuntimeException($message);}
class Complaint2025Db extends mysqli {
 public function __construct(public array $record){}
 public function prepare(string $sql):mysqli_stmt|false {if(!str_starts_with($sql,'SELECT '))throw new RuntimeException('Read-only dummy');return new Complaint2025Stmt($this->record);}
}
class Complaint2025Stmt extends mysqli_stmt {
 private $start,$end;public function __construct(private array $record){}
 public function bind_param(string $types,&...$args):bool{$this->start=&$args[0];$this->end=&$args[1];return true;}
 public function execute(?array $params=null):bool{return true;}
 public function get_result():mysqli_result|false{return new Complaint2025Result($this->record['report_period']>=$this->start&&$this->record['report_period']<=$this->end?$this->record:null);}
 public function close():true{return true;}
}
class Complaint2025Result extends mysqli_result {public function __construct(private ?array $record){}public function fetch_assoc():array|null|false{return $this->record;}}
$path=tempnam('/tmp','dummy-complaint-2025-');
try{
 $book=buildComplaintInput('2025-10');$s=$book->getSheet(0);
 $visible=[];for($r=5;$r<=13;$r++)if($s->getRowDimension($r)->getVisible())$visible[]=$s->getCell('A'.$r)->getValue();
 complaint2025Check($visible===['FARMASI & NATPRO','FOOD','TOTAL'],'Exactly three visible count rows');
 complaint2025Check($s->getCell('A3')->getValue()==='COMPLAINT 2025'&&$s->getCell('A4')->getValue()==='YTD OCT','Selected year/month');
 complaint2025Check(!$s->getColumnDimension('Q')->getVisible(),'No target column in 2025');
 foreach([9,12] as $r){complaint2025Check($s->getStyle('M'.$r)->getProtection()->getLocked()==='unprotected','Current month counts editable for both groups');complaint2025Check($s->getStyle('L'.$r)->getProtection()->getLocked()==='protected','Prior month locked');}
 $s->setCellValue('M9',4)->setCellValue('M12',3)->setCellValue('M13',999)->setCellValue('L9',999)->setCellValue('B44','Dummy Farmasi October')->setCellValue('B57','Dummy Food October');
 (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path);
 $saved=canonicalComplaintInput(file_get_contents($path),'2025-10');$sheet=$saved->getSheet(0);
 complaint2025Check((float)$sheet->getCell('M9')->getValue()===4.0&&(float)$sheet->getCell('M12')->getValue()===3.0,'Direct count inputs survive upload');
 foreach(['B13','M13','P13'] as $a)complaint2025Check($sheet->getCell($a)->getCalculatedValue()==7,'Automatic total '.$a);
 complaint2025Check($sheet->getCell('L9')->getValue()===null,'Locked count edit ignored');
 complaint2025Check($sheet->getComment('M12')->getText()->getPlainText()==='Dummy Food October','Food monthly comment retained');
 (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($saved))->save($path);
 $db=new Complaint2025Db(['report_period'=>'2025-10','base64'=>base64_encode(file_get_contents($path))]);
 $next=buildComplaintInput('2025-11',$db)->getSheet(0);
 complaint2025Check((float)$next->getCell('M9')->getValue()===4.0&&$next->getCell('N9')->getValue()===null,'Next period keeps history and starts empty');
 complaint2025Check($next->getCell('B13')->getCalculatedValue()==7,'History contributes to YTD');
 // Older 2025 files used department counts and subtotal formulas.
 $legacy=buildComplaintInput('2025-10');$ls=$legacy->getSheet(0);$ls->setCellValue('M5',2)->setCellValue('M6',5)->setCellValue('M10',6)->setCellValue('M9','=SUM(M5:M8)')->setCellValue('M12','=SUM(M10:M11)');
 (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($legacy))->save($path);
 $db->record['base64']=base64_encode(file_get_contents($path));$converted=buildComplaintInput('2025-11',$db)->getSheet(0);
 complaint2025Check($converted->getCell('M9')->getValue()==7&&$converted->getCell('M12')->getValue()==6,'Older template subtotals carried into simple layout');
 complaint2025Check($converted->getCell('N9')->getValue()===null,'Legacy future subtotal not copied as prefilled input');
 $normal=buildComplaintInput('2026-10')->getSheet(0);
 complaint2025Check($normal->getRowDimension(5)->getVisible()&&$normal->getColumnDimension('Q')->getVisible(),'2026 detailed layout remains visible');
 complaint2025Check($normal->getStyle('M9')->getProtection()->getLocked()==='protected'&&$normal->getStyle('M5')->getProtection()->getLocked()==='unprotected','2026 original input rules retained');
 (new PhpOffice\PhpSpreadsheet\Writer\Xlsx(buildComplaintInput('2025-10')))->save('/tmp/dummy-complaint-2025-layout.xlsx');
 echo "PASS 2025 simplified complaint: three rows, direct monthly input, totals, comments, history and older uploads; 2026 detailed layout retained. Dummy workbooks/mock DB only.\n";
}finally{@unlink($path);}
