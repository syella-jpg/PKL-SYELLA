<?php
require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../includes/near_ed_input_store.php';
function historyCheck($ok,$message){if(!$ok)throw new RuntimeException($message);}
$book=buildNearEdInputTemplate('2026-02',2);$sheet=$book->getSheetByName('GB 1');
$sheet->insertNewRowBefore(7);$sheet->setCellValueExplicit('A7','00042',PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
$sheet->setCellValue('B7','Synthetic inserted product');$sheet->setCellValue('C7','Principal X');
foreach(['E'=>2,'F'=>10,'I'=>200,'J'=>4,'K'=>80,'M'=>0,'N'=>0,'P'=>6,'Q'=>120,'R'=>0,'S'=>0] as $column=>$value)$sheet->setCellValue($column.'7',$value);
foreach(['D','G','H','L','O'] as $column)$sheet->setCellValue($column.'7',null);
foreach(['Xlsx','Ods'] as $format){
 $stream=fopen('php://temp','w+b');$writer=PhpOffice\PhpSpreadsheet\IOFactory::createWriter($book,$format);$writer->setPreCalculateFormulas(false);$writer->save($stream);rewind($stream);$bytes=stream_get_contents($stream);fclose($stream);$before=hash('sha256',$bytes);
 $restored=buildNearEdTemplateWithHistory('2026-02',$bytes);$s=$restored->getSheetByName('GB 1');
 historyCheck($s->getCell('A7')->getValue()==='00042','Product code leading zeros retained');
 historyCheck($s->getCell('B7')->getValue()==='Synthetic inserted product'&&$s->getCell('C7')->getValue()==='Principal X','Identity restored');
 historyCheck((float)$s->getCell('E7')->getValue()===2.0&&(float)$s->getCell('N7')->getValue()===0.0,'Input and zero restored');
 historyCheck($s->getCell('D7')->getValue()==='GB 1','Inserted GB identity repaired');
 historyCheck((float)$s->getCell('G7')->getCalculatedValue()===5.0,'Inserted formula repaired');
 historyCheck((float)$s->getCell('L7')->getCalculatedValue()===0.4,'Inserted ratio repaired');
 historyCheck($before===hash('sha256',$bytes),'Saved source mutated');
 $restored->disconnectWorksheets();
}
$empty=buildNearEdTemplateWithHistory('2026-03',null);historyCheck($empty->getSheetByName('GB 1')->getCell('B7')->getValue()===null,'Missing period remains empty');$empty->disconnectWorksheets();
echo "PASS exact-period template history from XLSX/ODS, identifiers/leading zeros, numbers/zero, blank positions, repaired inserted-row formulas and immutable source. Synthetic files only.\n";
