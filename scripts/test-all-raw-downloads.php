<?php
require __DIR__.'/../includes/raw_uploaded_file.php';
class RawResult{function __construct(private $row){}function fetch_assoc(){return $this->row;}}
class RawQuery{function __construct(private $db){}function bind_param($types,&...$v){$this->db->bounds=$v;}function execute(){}function get_result(){return new RawResult($this->db->row);}function close(){}}
class RawDb{public $bounds=[];function __construct(public $row){}function prepare($sql){return new RawQuery($this);}}
function rawCheck($ok){if(!$ok)throw new RuntimeException('Raw download assertion failed');}
$db=new RawDb(['report_period'=>'2026-10','base64'=>base64_encode('DUMMY FILE')]);
foreach(array_keys(rawUploadedFileTables())as $section){rawCheck(rawUploadedFile($db,$section,'2026-10')==='DUMMY FILE');rawCheck($db->bounds===['2026-01','2026-10']);}
$db->row=null;try{rawUploadedFile($db,'DOI','2026-10');throw new RuntimeException('Empty file accepted');}catch(InvalidArgumentException $e){}
foreach(['ods','xlsx']as $ext){$path=tempnam(sys_get_temp_dir(),'raw-test-');$zip=new ZipArchive();$zip->open($path,ZipArchive::OVERWRITE);$zip->addFromString($ext==='ods'?'mimetype':'[Content_Types].xml',$ext==='ods'?'application/vnd.oasis.opendocument.spreadsheet':'DUMMY');$zip->close();rawCheck(rawUploadedFileExtension(file_get_contents($path))===$ext);unlink($path);}
$js=file_get_contents(__DIR__.'/../upload/kelola-file.js');rawCheck(str_contains($js,"$('downloadRaw').hidden=false;"));
echo "PASS all 16 stored-file sections, period bounds, missing-upload rejection and ODS/XLSX format. Synthetic storage only; no live DB.\n";
