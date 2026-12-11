<?php
require_once __DIR__.'/template_password.php';
/** Editing rules use the selected report period, never the current date. */
function protectRawTemplate(\PhpOffice\PhpSpreadsheet\Spreadsheet $book, string $period, string $section = ''): void
{
    if (!preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D', $period)) throw new InvalidArgumentException('Periode template tidak valid.');
    if(in_array($section,['UNIT & Revenue','REVENUE VERSI EDP MNJ'],true)&&$book->getSheetByName('_TEMPLATE')?->getCell('A1')->getValue()==='KONIMEX_UNIT_REVENUE_V3'){
        require_once __DIR__.'/unit_revenue_input_template.php';
        $selected=(int)substr($period,5,2);$january=$selected===1;
        // All cells share workbook styles; lock each style once instead of scanning spare rows.
        foreach($book->getCellXfCollection() as $style)$style->getProtection()->setLocked('protected');
        foreach($book->getAllSheets() as $sheet){
            $name=$sheet->getTitle();
            $month=array_search($name,sellingOutMonthlyNames(),true);
            $editable=$name==='TARGET'?$january:($month!==false&&$month+1===$selected);
            if($editable){foreach(locateSellingOutMonthlyTables($sheet,$name==='TARGET') as $layout){if($layout['last']<$layout['first'])continue;$left=sellingOutCellColumn($layout['start']);$right=sellingOutCellColumn($layout['start']+($name==='TARGET'?27:5));$sheet->getStyle($left.$layout['first'].':'.$right.$layout['last'])->getProtection()->setLocked('unprotected');}}
            $sheet->getProtection()->setPassword(rawTemplatePassword())->setSheet(true)->setInsertRows(!$editable)->setDeleteRows(!$editable);
        }
        return;
    }
    if ($section === 'NEAR ED') {
        foreach ($book->getAllSheets() as $sheet) {
            $locked=in_array(strtoupper($sheet->getTitle()),['NEAR ED','TOP 10 NEAR ED','PETUNJUK'],true);
            $sheet->getProtection()->setSheet($locked)->setPassword($locked?rawTemplatePassword():'');
            $sheet->getStyle($sheet->calculateWorksheetDimension())->getProtection()->setLocked($locked?'protected':'unprotected');
        }
        return;
    }
    $january = substr($period, 5, 2) === '01';
    $selectedMonth = (int)substr($period,5,2);
    $targetOnly = in_array($section, ['TARGET REVENUE','TARGET UNIT SELL OUT','REVENUE VERSI EDP MNJ Target'], true);
    foreach ($book->getAllSheets() as $sheet) {
        $name = strtoupper(trim($sheet->getTitle()));
        $summary = in_array($name, ['REKAP','KESIMPULAN','NEAR ED','TOP 10 NEAR ED'], true);
        $target = ($targetOnly || str_starts_with($name, 'TARGET') || ($section==='BOD KX Sell In' && $name==='ROD')) && $name !== '_TEMPLATE';
        if ($summary || $target) {
            $sheet->getStyle($sheet->calculateWorksheetDimension())->getProtection()->setLocked('protected');
            $sheet->getProtection()->setPassword(rawTemplatePassword())->setSheet($summary || !$january);
        }
    }
    if (in_array($section, ['UNIT & Revenue','REVENUE VERSI EDP MNJ','BOD KX Sell In','MNJ','MTM'], true)) {
        $aliases=[['JAN','JANUARI'],['FEB','FEBRUARI'],['MAR','MARET'],['APR','APRIL'],['MEI','MAY'],['JUN','JUNI'],['JUL','JULI'],['AGS','AGT','AGU','AUG','AGUSTUS'],['SEP','SEPT','SEPTEMBER'],['OKT','OCT','OKTOBER'],['NOV','NOP','NOVEMBER'],['DES','DEC','DESEMBER']];
        foreach($book->getAllSheets() as $sheet){
            if(in_array(strtoupper($sheet->getTitle()),['_TEMPLATE','REKAP','KESIMPULAN'],true)||str_starts_with(strtoupper($sheet->getTitle()),'TARGET')||($section==='BOD KX Sell In'&&$sheet->getTitle()==='ROD'))continue;
            $months=[];
            foreach($sheet->getCellCollection()->getCoordinates() as $address){$cell=$sheet->getCell($address);if($cell->isFormula()||!is_string($cell->getValue()))continue;
                $label=strtoupper(trim($cell->getValue()));$label=preg_replace('/^(?:BULAN |S\/D )| 20\d{2}$/','',$label);
                foreach($aliases as $month=>$names)if(in_array($label,$names,true))$months[$cell->getColumn()]=$month;
            }
            foreach($sheet->getMergeCells() as $range){[$first,$last]=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::rangeBoundaries($range);$column=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($first[0]);if(isset($months[$column]))for($c=$first[0]+1;$c<=$last[0];$c++)$months[\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c)]=$months[$column];}
            if(count(array_unique($months))<2)continue;
            $sheet->getStyle($sheet->calculateWorksheetDimension())->getProtection()->setLocked('unprotected');
            foreach($months as $column=>$month)if($month<$selectedMonth-1)$sheet->getStyle($column.'1:'.$column.$sheet->getHighestRow())->getProtection()->setLocked('protected');
            if(!$january)foreach($sheet->getCellCollection()->getCoordinates() as $address){$cell=$sheet->getCell($address);if(!$cell->isFormula()&&is_string($cell->getValue())&&preg_match('/^(?:TARGET(?: |$)|T\.\s*(?:AWAL|ROLLING))/i',trim($cell->getValue()))){$r=$cell->getRow();$sheet->getStyle('A'.$r.':'.$sheet->getHighestColumn().$r)->getProtection()->setLocked('protected');}}
            $sheet->getProtection()->setPassword(rawTemplatePassword())->setSheet(!$january);
            if(in_array($section,['UNIT & Revenue','REVENUE VERSI EDP MNJ'],true)&&in_array(strtoupper($sheet->getTitle()),['UNIT','REVENUE'],true)){
                // Spreadsheet protection flags mean 'prohibit': false permits insertion.
                $sheet->getProtection()->setInsertRows(false)->setDeleteRows(true);
            }
        }
    }
    if($section==='MNJ'&&($sheet=$book->getSheetByName('MNJ'))){
        $sheet->getStyle('A1:P16')->getProtection()->setLocked('protected');
        foreach([5,9] as $row)$sheet->getStyle('D'.$row.':O'.$row)->getProtection()->setLocked($january?'unprotected':'protected');
        foreach([6,7,10,11] as $row)for($m=1;$m<=12;$m++)$sheet->getStyle([3+$m,$row])->getProtection()->setLocked($m>=$selectedMonth?'unprotected':'protected');
        $sheet->getProtection()->setPassword(rawTemplatePassword())->setSheet(true);
    }
    if($section==='MTM'&&($sheet=$book->getSheetByName('MTM'))&&preg_match('/^Y20\d{2}$/D',(string)$sheet->getCell('A28')->getValue())){
        // Keep labels, formulas and summaries protected even in January.
        $sheet->getStyle('A1:N38')->getProtection()->setLocked('protected');
        $paint=static function(string $range,bool $editable)use($sheet):void{
            $sheet->getStyle($range)->getProtection()->setLocked($editable?'unprotected':'protected');
        };
        $targetOnly=$book->getSheetByName('_TEMPLATE')?->getCell('A5')->getValue()==='MTM_TARGETS_V3';
        foreach($targetOnly?[9,12]:[10,14] as $row)$paint('C'.$row.':N'.$row,$january);
        foreach($targetOnly?[10,13]:[11,12,15,16] as $row)for($m=1;$m<=12;$m++){
            $col=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($m+2);
            $paint($col.$row,$m>=$selectedMonth);
        }
        $paint(substr($period,0,4)==='2025'?'B30:D35':'B30:E35',$january);
        $sheet->getProtection()->setPassword(rawTemplatePassword())->setSheet(true);
    }
    if ($section === 'IB') {
        // USD and UNIT tables have different month offsets; resolve each header separately.
        foreach ($book->getAllSheets() as $sheet) {
            if (in_array(strtoupper($sheet->getTitle()),['_TEMPLATE','PETUNJUK','REKAP'],true)) continue;
            $sheet->getStyle($sheet->calculateWorksheetDimension())->getProtection()->setLocked('protected');
            $months=[];
            for($row=1;$row<=$sheet->getHighestRow();$row++){
                $headers=[];
                for($col=1;$col<=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());$col++){
                    $v=$sheet->getCell([$col,$row])->getValue();
                    if(!is_string($v))continue;
                    $label=strtoupper(trim($v));$label=preg_replace('/^S\/D /','',$label);
                    $m=array_search($label,['JAN','FEB','MAR','APR','MEI','JUN','JUL','AGS','SEP','OKT','NOV','DES'],true);
                    if($m!==false)$headers[$col]=$m;
                }
                if(count($headers)===12){$months=$headers;continue;}
                if(!$months)continue;
                $kind='';foreach(range(1,min(array_keys($months))-1) as $col){$v=$sheet->getCell([$col,$row])->getValue();if(is_string($v)&&in_array(strtoupper(trim($v)),['TARGET','REALISASI'],true))$kind=strtoupper(trim($v));}
                if($kind==='')continue;
                foreach($months as $col=>$m){$editable=$kind==='TARGET'?$january:$m>=$selectedMonth-1;$sheet->getStyle([$col,$row])->getProtection()->setLocked($editable?'unprotected':'protected');}
            }
            $sheet->getProtection()->setPassword(rawTemplatePassword())->setSheet(true);
        }
    }
    if ($section === 'BIAYA' && ($actual = $book->getSheetByName('REALISASI'))) {
        $actual->getStyle($actual->calculateWorksheetDimension())->getProtection()->setLocked('unprotected');
        foreach (locateBiayaInputTables($actual,true) as $layout) {
            foreach ($layout['months'] ?? [] as $month=>$column) {
                if ($month >= $selectedMonth-1) continue;
                $letter=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column);
                $actual->getStyle($letter.$layout['first'].':'.$letter.$layout['last'])->getProtection()->setLocked('protected');
            }
        }
        $actual->setCellValue('A4', null);
        $actual->getProtection()->setPassword(rawTemplatePassword())->setSheet(!$january);
    }
    if ($section === 'ETHICAL' && ($sheet = $book->getSheetByName('PRODUK NAS'))) {
        $sheet->getStyle($sheet->calculateWorksheetDimension())->getProtection()->setLocked('unprotected');
        $withReal=$book->getSheetByName('_TEMPLATE')?->getCell('A1')->getValue()!=='KONIMEX_ETHICAL_SOURCE_V7';
        foreach (locateEthicalProductTables($sheet, (int)substr($period,0,4), $withReal, true) as $layout) {
            // Price is shared by target and realization; changes would also change target HNA.
            $columns = $january?[]:[$layout['columns']['price']];
            if(!$january)foreach ($layout['columns']['months'] as $metrics) foreach (['unit','hna'] as $metric) $columns[] = $metrics[$metric];
            foreach ($layout['columns']['months'] as $month=>$metrics) if($withReal&&$month!==$selectedMonth-1) foreach(['actual_unit','actual_hna'] as $metric)$columns[]=$metrics[$metric];
            foreach (array_unique($columns) as $column) {
                $letter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column);
                $sheet->getStyle($letter.'1:'.$letter.$sheet->getHighestRow())->getProtection()->setLocked('protected');
            }
        }
        $sheet->getProtection()->setPassword(rawTemplatePassword())->setSheet(true);
        $sheet->setCellValue('A4', null);
        $sheet->getProtection()->setInsertRows(false)->setDeleteRows(false);
    }
}
function protectRawRekapOds(DOMElement $sheet): void
{
    $sheet->setAttributeNS(UPB_T, 'table:protected', 'true');
    $sheet->setAttributeNS(UPB_T, 'table:protection-key', base64_encode(sha1(rawTemplatePassword(), true)));
    $sheet->setAttributeNS(UPB_T, 'table:protection-key-digest-algorithm', 'http://www.w3.org/2000/09/xmldsig#sha1');
}

/** Separate first sheet keeps product row addresses and existing formulas intact. */
function rawTemplateInstructions(): array {
    return [
        'PERHATIAN',
        'Penambahan/pengurangan baris: Lakukan pada baris data produk, sebelum baris subtotal/total. Jangan menghapus atau mengubah judul kolom, nama sheet, dan baris subtotal/total agar data tetap terbaca dengan benar.',
        'Sheet TARGET: Hanya dapat diedit pada template periode Januari.',
        'Sheet REKAP: Terisi otomatis dan dikunci agar rumusnya tetap terjaga.',
    ];
}
function addRawTemplateInstructions(\PhpOffice\PhpSpreadsheet\Spreadsheet $book): void {
    $sheet=$book->getSheetByName('PETUNJUK');
    if($sheet)$book->removeSheetByIndex($book->getIndex($sheet));
    $sheet=new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($book,'PETUNJUK');
    $monthly=$book->getSheetByName('_TEMPLATE')?->getCell('A1')->getValue()==='KONIMEX_UNIT_REVENUE_V3';
    $book->addSheet($sheet,$monthly?$book->getSheetCount()-1:0);
    foreach(rawTemplateInstructions() as $i=>$text){$row=$i+1;$sheet->setCellValue('A'.$row,$text);$sheet->getRowDimension($row)->setRowHeight($i===0?30:64);}
    $sheet->getColumnDimension('A')->setWidth(110);
    $sheet->getStyle('A1:A5')->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFC00000'))->setSize(12);
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $sheet->getStyle('A1:A5')->getAlignment()->setWrapText(true)->setVertical('center');
    $sheet->getProtection()->setPassword(rawTemplatePassword())->setSheet(true);
    $book->setActiveSheetIndex(0);
}
function addRawNativeInstructions(DOMDocument $doc,DOMElement $auto): void {
    $styleNs='urn:oasis:names:tc:opendocument:xmlns:style:1.0';
    $fo='urn:oasis:names:tc:opendocument:xmlns:xsl-fo-compatible:1.0';
    foreach(['RawInstructionsCell','RawInstructionsColumn','RawInstructionsRow'] as $name){
        $style=$doc->createElementNS($styleNs,'style:style');$style->setAttributeNS($styleNs,'style:name',$name);
        $family=$name==='RawInstructionsCell'?'table-cell':($name==='RawInstructionsColumn'?'table-column':'table-row');
        $style->setAttributeNS($styleNs,'style:family',$family);
        if($family==='table-cell'){
            $font=$doc->createElementNS($styleNs,'style:text-properties');$font->setAttributeNS($fo,'fo:color','#C00000');$font->setAttributeNS($fo,'fo:font-size','12pt');$style->appendChild($font);
            $props=$doc->createElementNS($styleNs,'style:table-cell-properties');$props->setAttributeNS($fo,'fo:wrap-option','wrap');$props->setAttributeNS($styleNs,'style:cell-protect','protected');
        }elseif($family==='table-column'){$props=$doc->createElementNS($styleNs,'style:table-column-properties');$props->setAttributeNS($styleNs,'style:column-width','24cm');}
        else{$props=$doc->createElementNS($styleNs,'style:table-row-properties');$props->setAttributeNS($styleNs,'style:min-row-height','1.8cm');}
        $style->appendChild($props);$auto->appendChild($style);
    }
    $tables=upbBjTables($doc);$first=reset($tables);if(!$first)return;
    if(isset($tables['PETUNJUK']))$tables['PETUNJUK']->parentNode->removeChild($tables['PETUNJUK']);
    $table=$doc->createElementNS(UPB_T,'table:table');$table->setAttributeNS(UPB_T,'table:name','PETUNJUK');
    $col=$doc->createElementNS(UPB_T,'table:table-column');$col->setAttributeNS(UPB_T,'table:style-name','RawInstructionsColumn');$table->appendChild($col);
    foreach(rawTemplateInstructions() as $text){
        $row=$doc->createElementNS(UPB_T,'table:table-row');$row->setAttributeNS(UPB_T,'table:style-name','RawInstructionsRow');
        $cell=$doc->createElementNS(UPB_T,'table:table-cell');$cell->setAttributeNS(UPB_T,'table:style-name','RawInstructionsCell');$cell->setAttributeNS(UPB_O,'office:value-type','string');
        $p=$doc->createElementNS(UPB_X,'text:p');$p->appendChild($doc->createTextNode($text));$cell->appendChild($p);$row->appendChild($cell);$table->appendChild($row);
    }
    protectRawRekapOds($table);
    $parent=$first->parentNode;if(!$parent){$remaining=upbBjTables($doc);$first=reset($remaining);$parent=$first->parentNode;}
    $parent->insertBefore($table,$first);
}
