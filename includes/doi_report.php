<?php
use PhpOffice\PhpSpreadsheet\IOFactory;
function doiPeriod(string $period): array {
 if(!preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/D',$period,$m))throw new InvalidArgumentException('Periode DOI tidak valid.');
 return [(int)$m[1],(int)$m[2]];
}
function doiMonthLabel(int $year,int $month): string {return ['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'][$month-1].' '.$year;}
/** Use the supplied layout and formulas, never another report's data. */
function buildDoiReport(string $period,array $current=[],array $previous=[]): \PhpOffice\PhpSpreadsheet\Spreadsheet {
 [$year,$month]=doiPeriod($period);$book=IOFactory::load(__DIR__.'/../dashboard/assets/input-templates/doi.ods');$s=$book->getSheet(0);$s->setTitle('DOI');
 $prevMonth=$month===1?12:$month-1;$prevYear=$month===1?$year-1:$year;
 foreach(['C1','C10'] as $cell)$s->setCellValue($cell,doiMonthLabel($prevYear,$prevMonth));
 foreach(['E1','F10','F23'] as $cell)$s->setCellValue($cell,doiMonthLabel($year,$month));
 $s->setCellValue('C23','STD '.$year);$s->setCellValue('D23','FY '.($year-1));$s->setCellValue('E23',doiMonthLabel($year-1,$month));$s->setCellValue('G23','VS FY '.($year-1));
 foreach(['rm'=>[4,8,['C','D'],['E','F']],'fg'=>[13,20,['C','D','E'],['F','G','H']]] as $kind=>[$first,$last,$oldCols,$newCols]){
  for($r=$first;$r<=$last;$r++)foreach($newCols as $i=>$col){$s->setCellValue($col.$r,$current[$kind][$r][$i]??null);$s->setCellValue($oldCols[$i].$r,$previous[$kind][$r][$i]??null);}
 }
 for($r=25;$r<=32;$r++)foreach(['C','D','E','F'] as $i=>$col){$value=$current['comparison'][$r][$i]??($i===0?'69 – 75':null);$s->setCellValue($col.$r,$value);}
 foreach(['A1:H8','A10:K20','A22:H32'] as $range){
  $s->getStyle($range)->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setARGB('FF000000');
 }
 foreach(['A2','B2'] as $cell)if(trim((string)$s->getCell($cell)->getValue())==='tpj/tj')$s->setCellValue($cell,null);
 foreach(['I1:K8','I22:K32','A9:K9','A21:K21'] as $range)$s->getStyle($range)->getFill()->setFillType('none');
 foreach(['G4:H8','I13:K20','G25:H32'] as $range)$s->getStyle($range)->getNumberFormat()->setFormatCode('0.00%');
 return $book;
}
