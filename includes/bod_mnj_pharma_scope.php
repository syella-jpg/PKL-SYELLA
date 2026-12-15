<?php
require_once __DIR__.'/report_access.php';
/** Return only promotion-cost headers and GB 1/4 values to the Pharma client. */
function bodMnjPharmaRows(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): array
{
    $allowed=isset($GLOBALS['reportAccessUser'])?reportInputGbs():[1,4];
    $rows = [];
    $active = false;$headers=false;
    for ($r = 1; $r <= $sheet->getHighestDataRow(); $r++) {
        $label = strtoupper(trim((string)$sheet->getCell('B'.$r)->getValue()));
        $heading = strtoupper(trim(implode(' ',array_map(static fn($c)=>(string)$sheet->getCell([$c,$r])->getValue(),[1,2,3]))));
        if (preg_match('/^BIAYA PROMOSI MNJ TH /', $heading.' '.$label)) $active = true;
        elseif (preg_match('/^(?:SALES MNJ TH|BIAYA NON PRODUCT)/', $heading.' '.$label) || preg_match('/^(?:SALES MNJ TH|BIAYA NON PRODUCT)/', $label)) $active = false;
        $values = [];
        for ($c = 1; $c <= 18; $c++) $values[] = $sheet->getCell([$c, $r])->getCalculatedValue();
        if (preg_match('/^BIAYA\s+PROMOSI\s+MNJ\s+(?:TH\.?|TAHUN)\s*(20\d{2})\b/', $heading,$match)) {
            $active=true;$headers=true;
            $clean=array_fill(0,18,'');$clean[1]='BIAYA PROMOSI MNJ TH '.$match[1];$rows[]=$clean;
        } elseif ($active && preg_match('/^GB\s*([1-6])(?:\D|$)/',$label,$scopeGb)) {
            $headers=false;
            if(in_array((int)$scopeGb[1],$allowed,true))$rows[]=$values;
        } elseif ($active && $headers) {
            // Preserve both header rows, including S/D, annual total and target.
            $rows[]=array_map(static fn($v)=>is_string($v)?$v:(is_numeric($v)&&$v>=2000&&$v<=2155?$v:''),$values);
        }

    }
    return $rows;
}
