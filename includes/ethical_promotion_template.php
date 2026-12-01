<?php
/** Monthly YTD promotion amounts are inputs; annual and selected-month summaries are formulas. */
function addEthicalPromotionSheet(\PhpOffice\PhpSpreadsheet\Spreadsheet $book,string $period,array $values=[]): void {
 $year=(int)substr($period,0,4);$month=(int)substr($period,5,2);$name='Bi. Promosi '.$year;
 $s=$book->getSheetByName($name)??$book->createSheet();$s->setTitle($name);
 $months=['JAN','FEB','MAR','APR','MAY','JUN','JUL','AUG','SEP','OCT','NOV','DEC'];
 $s->setCellValue('A1','Bulan')->mergeCells('A1:A2');$s->setCellValue('B1','Bi. Promosi '.$year.' (YTD)')->mergeCells('B1:D1');$s->fromArray([['NON MPP','MPP','TOTAL']],null,'B2');
 foreach($months as $i=>$label){$r=$i+3;$s->setCellValue('A'.$r,$label);foreach(['B','C'] as $j=>$column)$s->setCellValue($column.$r,$values[$i][$j]??null);$s->setCellValue('D'.$r,'=SUM(B'.$r.':C'.$r.')');$s->getStyle('B'.$r.':C'.$r)->getProtection()->setLocked($i+1===$month?'unprotected':'protected');}
 $s->setCellValue('A15',$year);$s->setCellValue('A16',"KUMULATIF S/D\n".$months[$month-1]);
 foreach(['B','C','D'] as $column){$s->setCellValue($column.'15','=SUM('.$column.'3:'.$column.'14)');$s->setCellValue($column.'16','=SUM('.$column.'3:'.$column.($month+2).')');}
 $s->getStyle('A1:D16')->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setARGB('FF000000');
 $s->getStyle('A1:D2')->getFill()->setFillType('solid')->getStartColor()->setARGB('FFFFFF00');$s->getStyle('A1:D2')->getFont()->setBold(true);$s->getStyle('A1:D16')->getAlignment()->setHorizontal('center')->setVertical('center')->setWrapText(true);$s->getStyle('A3:A16')->getFont()->setBold(true);
 $s->getStyle('B3:D16')->getNumberFormat()->setFormatCode('#,##0');foreach(['A','B','C','D'] as $column)$s->getColumnDimension($column)->setWidth(23);$s->getDefaultRowDimension()->setRowHeight(24);$s->getRowDimension(16)->setRowHeight(36);$s->getProtection()->setPassword(rawTemplatePassword())->setSheet(true);
}
function readEthicalPromotionSheet(\PhpOffice\PhpSpreadsheet\Spreadsheet $book,string $period): ?array {
 $s=$book->getSheetByName('Bi. Promosi '.substr($period,0,4));if(!$s)return null;$values=[];
 for($m=0;$m<12;$m++)foreach(['B','C'] as $i=>$col){$cell=$s->getCell($col.($m+3));$value=$cell->getValue();if($value==='')$value=null;if($value!==null&&($cell->isFormula()||!is_numeric($value)||!is_finite((float)$value)))throw new InvalidArgumentException('Isi biaya promosi dengan angka pada '.$cell->getCoordinate().'.');$values[$m][$i]=$value===null?null:(float)$value;}return $values;
}
