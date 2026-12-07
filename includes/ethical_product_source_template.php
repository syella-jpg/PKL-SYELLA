<?php
/** Four product groups, monthly TARGET/REAL UNIT/HNA columns, server-recomputed totals. */
function ethicalProductBlocks(bool $legacy = false, bool $withReal = true,array $capacities=[]): array {
    $blocks=[];
    $title=6;
    foreach(['existing','streamline','np_previous','np_current'] as $kind){
        $count=max(1,(int)($capacities[$kind]??($legacy?250:($kind==='existing'?100:50))));$headers=$withReal?4:3;
        $blocks[$kind]=['title'=>$title,'header'=>$title+1,'first'=>$title+$headers,'last'=>$title+$headers+$count-1,'total'=>$title+$headers+$count];
        $title+=$count+($withReal?8:7);
    }
    return $blocks;
}
function ethicalProductLabels(int $year): array {
    return ['existing'=>'EXISTING','streamline'=>'STREAMLINE','np_previous'=>'NP '.($year-1),'np_current'=>'NP '.$year];
}
function buildEthicalSourceTemplate(string $period,array $capacities=[]): \PhpOffice\PhpSpreadsheet\Spreadsheet {
    if(!preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/D',$period,$m))throw new InvalidArgumentException('Periode ETHICAL tidak valid.');
    $year=(int)$m[1];$month=(int)$m[2];$months=unitSellOutInputMonths();
    $book=new \PhpOffice\PhpSpreadsheet\Spreadsheet();$s=$book->getActiveSheet();$s->setTitle('PRODUK NAS');$s->setShowGridlines(false);
    $book->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
    foreach([1=>'ETHICAL — TARGET UNIT & HNA — TAHUN '.$year,2=>'PERIODE LAPORAN: '.$months[$month-1].' '.$year,3=>'Isi nama produk dan TARGET UNIT/HNA per bulan pada sel kuning. Subtotal dan ringkasan dihitung otomatis.',4=>'Upload sekali di ETHICAL untuk menyimpan TARGET UNIT/HNA. Baris produk boleh ditambah atau dikurangi.'] as $r=>$label){$s->setCellValue('A'.$r,$label);$s->mergeCells('A'.$r.':AB'.$r);}
    $s->getStyle('A1')->getFont()->setSize(19)->setBold(true);$s->getRowDimension(1)->setRowHeight(36);
    $s->getColumnDimension('A')->setWidth(8);$s->getColumnDimension('B')->setWidth(20);$s->getColumnDimension('C')->setWidth(36);
    for($c=4;$c<=59;$c++)$s->getColumnDimensionByColumn($c)->setWidth(17);
    $labels=ethicalProductLabels($year);$blocks=ethicalProductBlocks(false,true,$capacities);
    $dark=function(int $r,string $color)use($s){$s->getStyle('A'.$r.':BG'.$r)->getFill()->setFillType('solid')->getStartColor()->setARGB($color);$s->getStyle('A'.$r.':BG'.$r)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');$s->getRowDimension($r)->setRowHeight(28);};
    foreach($blocks as $kind=>$b){
        $s->setCellValue('A'.$b['title'],'PRODUK '.$labels[$kind]);$s->mergeCells('A'.$b['title'].':BG'.$b['title']);$dark($b['title'],'FF345C50');
        foreach(['NO.','KODE PRODUK','NAMA PRODUK'] as $c=>$label){$s->setCellValue([$c+1,$b['header']],$label);$col=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c+1);$s->mergeCells($col.$b['header'].':'.$col.($b['header']+2));}
        foreach([...$months,'YTD '.$months[$month-1],'TOTAL FY'] as $i=>$label){
            $c=4+$i*4;$left=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);$right=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c+3);
            $s->setCellValue([$c,$b['header']],$label);$s->mergeCells($left.$b['header'].':'.$right.$b['header']);
            foreach(['TARGET','REAL'] as $j=>$type){$start=$c+$j*2;$l=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($start);$r=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($start+1);$s->setCellValue([$start,$b['header']+1],$type);$s->mergeCells($l.($b['header']+1).':'.$r.($b['header']+1));$s->setCellValue([$start,$b['header']+2],'UNIT');$s->setCellValue([$start+1,$b['header']+2],'HNA');}
        }
        foreach([0,1,2] as $offset)$dark($b['header']+$offset,'FF29354A');
        $s->getStyle('B'.$b['first'].':AY'.$b['last'])->getFill()->setFillType('solid')->getStartColor()->setARGB('FFFFF3C4');
        for($r=$b['first'];$r<=$b['last'];$r++){
            $s->setCellValue('A'.$r,$r-$b['first']+1);
            foreach([0,1,2,3] as $offset){$ytd=[];$fy=[];for($i=0;$i<12;$i++){$cell=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(4+$i*4+$offset).$r;$fy[]=$cell;if($i<$month)$ytd[]=$cell;}$s->setCellValue([52+$offset,$r],'=SUM('.implode(',',$ytd).')');$s->setCellValue([56+$offset,$r],'=SUM('.implode(',',$fy).')');}
        }
        $s->setCellValue('A'.$b['total'],'TOTAL '.$labels[$kind]);$s->mergeCells('A'.$b['total'].':C'.$b['total']);
        for($c=4;$c<=59;$c++){$col=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);$s->setCellValue([$c,$b['total']],'=SUM('.$col.$b['first'].':'.$col.$b['last'].')');}
        $s->getStyle('A'.$b['total'].':BG'.$b['total'])->getFill()->setFillType('solid')->getStartColor()->setARGB('FFEAF1FF');$s->getStyle('A'.$b['total'].':BG'.$b['total'])->getFont()->setBold(true);
        $s->getStyle('D'.$b['first'].':BG'.$b['total'])->getNumberFormat()->setFormatCode('#,##0;[Red](#,##0);0');
        $s->getStyle('A'.$b['header'].':BG'.$b['total'])->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setARGB('FFDDE4EE');
        $rule=(new \PhpOffice\PhpSpreadsheet\Cell\DataValidation())->setType('decimal')->setOperator('between')->setFormula1('-99999999999999999')->setFormula2('99999999999999999')->setAllowBlank(true)->setShowErrorMessage(true)->setErrorStyle('stop')->setError('Isi angka, termasuk negatif untuk koreksi.');$s->setDataValidation('D'.$b['first'].':AY'.$b['last'],$rule);
    }
    $s->freezePane('D10');$s->setSelectedCell('C10');$s->getSheetView()->setZoomScale(75);$s->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0);
    $meta=new \PhpOffice\PhpSpreadsheet\Worksheet\Worksheet($book,'_TEMPLATE');$book->addSheet($meta);$meta->fromArray([['KONIMEX_ETHICAL_SOURCE_V6'],['ETHICAL'],[$year],[$period]]);$meta->setSheetState('hidden');$s->removeColumn('B');$s->insertNewColumnBefore('C',2);
    $s->getColumnDimension('C')->setWidth(18);$s->getColumnDimension('D')->setWidth(18);
    foreach($blocks as $block){
        foreach(['C'=>'Kategori','D'=>'HNA per Unit'] as $col=>$label){$s->setCellValue($col.$block['header'],$label);$s->mergeCells($col.$block['header'].':'.$col.($block['header']+2));$s->getStyle($col.$block['header'].':'.$col.($block['header']+2))->getFill()->setFillType('solid')->getStartColor()->setARGB('FF29354A');$s->getStyle($col.$block['header'])->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');}
        $s->getStyle('D'.$block['first'].':D'.$block['last'])->getNumberFormat()->setFormatCode('#,##0;[Red](#,##0);0');$priceRule=clone $rule;$priceRule->setOperator('greaterThanOrEqual')->setFormula1('0')->setFormula2('')->setError('HNA produk harus nol atau positif.');$s->setDataValidation('D'.$block['first'].':D'.$block['last'],$priceRule);
        $s->getStyle('C'.$block['first'].':D'.$block['last'])->getFill()->setFillType('solid')->getStartColor()->setARGB('FFFFF3C4');
        for($r=$block['first'];$r<=$block['last'];$r++)for($m=0;$m<12;$m++)foreach([0,2] as $offset){$unit=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(5+$m*4+$offset);$s->setCellValue([6+$m*4+$offset,$r],'=D'.$r.'*'.$unit.$r);$s->getStyle(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(6+$m*4+$offset).$r)->getFill()->setFillType('solid')->getStartColor()->setARGB('FFEAF1FF');}
    }
    $s->setCellValue('A3','Isi nama produk, Kategori, HNA per Unit, dan UNIT bulanan. HNA bulanan = HNA per Unit × UNIT.');$s->freezePane('E10');$s->setSelectedCell('B10');
    // V7 keeps TARGET UNIT/HNA only, including YTD and full-year totals.
    // Rebuild horizontal headers explicitly: deleting columns can expand merged ranges.
    foreach($s->getMergeCells() as $range){
        [$start,$end]=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::rangeBoundaries($range);
        foreach($blocks as $block)if($start[0]>=5&&$start[1]>=$block['header']&&$end[1]<=$block['header']+2){$s->unmergeCells($range);break;}
    }
    for($group=13;$group>=0;$group--)$s->removeColumn(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(7+$group*4),2);
    foreach($blocks as $block)foreach([...$months,'YTD '.$months[$month-1],'TOTAL FY'] as $i=>$label){
        $column=5+$i*2;$left=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column);$right=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column+1);$header=$block['header'];
        $s->setCellValue([$column,$header],$label);$s->setCellValue([$column+1,$header],null);$s->mergeCells($left.$header.':'.$right.$header);
        $s->setCellValue([$column,$header+1],'TARGET');$s->setCellValue([$column+1,$header+1],null);$s->mergeCells($left.($header+1).':'.$right.($header+1));
        $s->setCellValue([$column,$header+2],'UNIT');$s->setCellValue([$column+1,$header+2],'HNA');
    }
    $meta->setCellValue('A1','KONIMEX_ETHICAL_SOURCE_V7');
    require_once __DIR__.'/ethical_conclusion.php';refreshEthicalConclusion($book,$period);require_once __DIR__.'/ethical_promotion_template.php';addEthicalPromotionSheet($book,$period);return $book;
}
function parseEthicalProductSource(\PhpOffice\PhpSpreadsheet\Spreadsheet $book,string $period): array {
    $year=(int)substr($period,0,4);if((int)$book->getSheetByName('_TEMPLATE')->getCell('A3')->getValue()!==$year)throw new InvalidArgumentException('Tahun template ETHICAL berbeda dari periode upload.');
    $s=$book->getSheetByName('PRODUK NAS');if(!$s)throw new InvalidArgumentException('Sheet PRODUK NAS tidak ditemukan.');
    $version=$book->getSheetByName('_TEMPLATE')->getCell('A1')->getValue();$priced=in_array($version,['KONIMEX_ETHICAL_SOURCE_V6','KONIMEX_ETHICAL_SOURCE_V7'],true);$withReal=in_array($version,['KONIMEX_ETHICAL_SOURCE_V4','KONIMEX_ETHICAL_SOURCE_V5','KONIMEX_ETHICAL_SOURCE_V6'],true);$metrics=$withReal?['unit'=>0,'hna'=>1,'actual_unit'=>2,'actual_hna'=>3]:['unit'=>0,'hna'=>1];
    $inputs=[];$products=[];$any=false;$labels=ethicalProductLabels($year);
    foreach(locateEthicalProductTables($s,$year,$withReal,$priced) as $kind=>$b){
        foreach($metrics as $metric=>$offset)$inputs[$metric][$kind]=array_fill(0,12,null);
        $products[$kind]=[];$seen=[];
        for($r=$b['first'];$r<=$b['last'];$r++){
            $name=trim((string)$s->getCell([$b['columns']['name'],$r])->getValue());$code=isset($b['columns']['code'])?trim((string)$s->getCell([$b['columns']['code'],$r])->getValue()):'';$row=['code'=>$code,'name'=>$name];$has=false;if($priced){$row['category']=isset($b['columns']['category'])?trim((string)$s->getCell([$b['columns']['category'],$r])->getValue()):'';$row['price']=ethicalSourceNumber($s->getCell([$b['columns']['price'],$r])->getCalculatedValue(),\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($b['columns']['price']).$r);}
            foreach($metrics as $metric=>$offset){$row[$metric]=[];for($m=0;$m<12;$m++){$cell=$s->getCell([$b['columns']['months'][$m][$metric],$r]);try{$value=$priced&&str_contains($metric,'hna')&&$cell->getDataType()===\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_FORMULA?null:$cell->getCalculatedValue();}catch(Throwable $e){throw new InvalidArgumentException('Rumus produk ETHICAL tidak dapat dihitung pada '.$cell->getCoordinate().'.');}$v=ethicalSourceNumber($value,$cell->getCoordinate(),true);if($priced&&str_contains($metric,'hna')){
                    $unitMetric=$metric==='hna'?'unit':'actual_unit';$units=$row[$unitMetric][$m];
                    if($row['price']!==null)$v=$units===null?null:$row['price']*$units;
                    elseif($cell->getDataType()===\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_FORMULA){if($units!==null&&$units!=0)throw new InvalidArgumentException('Isi HNA produk pada baris '.$r.'.');$v=null;}
                    $v=ethicalSourceNumber($v,$cell->getCoordinate(),true);
                }$row[$metric][]=$v;if($v!==null){$has=true;$inputs[$metric][$kind][$m]=($inputs[$metric][$kind][$m]??0)+$v;}}}
            if(!$has&&$name===''&&$code==='')continue;
            if($name==='')throw new InvalidArgumentException('Isi NAMA PRODUK pada baris '.$r.'.');
            $key=strtolower($code!==''?'code:'.$code:'name:'.$name);if(isset($seen[$key]))throw new InvalidArgumentException('Produk berulang dalam kelompok '.$labels[$kind].' pada baris '.$r.'.');$seen[$key]=true;
            $products[$kind][]=$row;$any=$any||$has;
        }
    }
    require_once __DIR__.'/ethical_promotion_template.php';$promotion=readEthicalPromotionSheet($book,$period);if($promotion!==null){$inputs['_promotion']=$promotion;foreach($promotion as $row)foreach($row as $v)if($v!==null)$any=true;}
    if(!$any)throw new InvalidArgumentException('Template ETHICAL masih kosong. Isi minimal satu nilai TARGET UNIT atau HNA.');
    $inputs['_products']=$products;return ['year'=>$year,'inputs'=>$inputs,'summary'=>ethicalSourceSummary($inputs)];
}
function buildEthicalSourceWithHistory(string $period,?array $record): \PhpOffice\PhpSpreadsheet\Spreadsheet {
    $eligible=$record&&(int)$record['report_year']===(int)substr($period,0,4);
    $inputs=$eligible?json_decode($record['payload'],true,512,JSON_THROW_ON_ERROR):[];$capacities=[];
    foreach(($inputs['_products']??[]) as $kind=>$products)$capacities[$kind]=max($kind==='existing'?100:50,count($products));
    $book=buildEthicalSourceTemplate($period,$capacities);if(!$eligible)return $book;$s=$book->getSheetByName('PRODUK NAS');
    foreach(locateEthicalProductTables($s,(int)substr($period,0,4),false,true) as $kind=>$b){
        $products=$inputs['_products'][$kind]??null;
        if($products===null){$products=[['code'=>'','name'=>'Subtotal tersimpan sebelumnya','unit'=>$inputs['unit'][$kind]??array_fill(0,12,null),'hna'=>$inputs['hna'][$kind]??array_fill(0,12,null),'actual_unit'=>$inputs['actual_unit'][$kind]??array_fill(0,12,null),'actual_hna'=>$inputs['actual_hna'][$kind]??array_fill(0,12,null)]];}
        if(count($products)>$b['last']-$b['first']+1)throw new RuntimeException('Jumlah produk ETHICAL tersimpan melebihi kapasitas kelompok '.$kind.'.');
        foreach($products as $i=>$p){$r=$b['first']+$i;$s->setCellValueExplicit([$b['columns']['name'],$r],$p['name'],\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);$s->setCellValueExplicit([$b['columns']['category'],$r],$p['category']??'',\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);if(isset($p['price']))$s->setCellValue([$b['columns']['price'],$r],$p['price']);foreach(['unit'=>0,'hna'=>1] as $metric=>$offset)foreach(($p[$metric]??array_fill(0,12,null)) as $m=>$v)if($v!==null&&($offset%2===0||!isset($p['price'])))$s->setCellValue([$b['columns']['months'][$m][$metric],$r],(float)$v);}
    }
    refreshEthicalConclusion($book,$period);addEthicalPromotionSheet($book,$period,$inputs['_promotion']??[]);return $book;
}

require_once __DIR__.'/ethical_product_layout.php';
