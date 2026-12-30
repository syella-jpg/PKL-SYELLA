<?php
/** Selling Out V3: monthly groups across, annual targets down, a shared normalized record model. */
function sellingOutMonthlyNames(): array {return array_slice(unitRevenueInputHeaders(),5,12);}
function sellingOutMonthlyGroups(): array {return reportIsPharma()?array_map('strval',reportInputGbs()):['1','2','3','4','5','6','ET'];}
function sellingOutGroupLabel(string $gb): string {return $gb==='ET'?'ETHICAL':'GB '.$gb;}
function sellingOutIdentityHeaders(): array {return ['PRODUCT CODE','PRINCIPAL PRODUCT CODE','PRODUCT NAME','KATEGORI'];}
function sellingOutCellColumn(int $c): string {return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);}
function sellingOutNumericCell($sheet,int $c,int $r): ?float {
 $cell=$sheet->getCell([$c,$r]);try{$v=$cell->getCalculatedValue();}catch(Throwable $e){throw new InvalidArgumentException('Rumus tidak valid di '.$sheet->getTitle().' '.$cell->getCoordinate().'.');}
 if($v===null||$v===''||in_array(trim((string)$v),['-','–','—'],true))return null;
 if(!is_numeric($v)||!is_finite((float)$v)||abs((float)$v)>=1e18)throw new InvalidArgumentException('Isi angka yang valid di '.$sheet->getTitle().' '.$cell->getCoordinate().'.');
 return (float)$v;
}
function sellingOutCategory(string $value,string $gb,bool $target=false): string {
 $value=unitRevenueGroupNorm($value);if($target&&$value==='NON TARGET')return $value;if($value==='KAT E')$value='E';if($value==='NP')$value='D';
 if(!in_array($value,['A','B','C','ABC','D','E'],true)||($value==='E'&&$gb!=='ET'))throw new InvalidArgumentException('Kategori produk tidak valid untuk '.sellingOutGroupLabel($gb).'.');return $value;
}
function sellingOutRecordKey(array $record): string {
 return json_encode([(string)$record['gb'],trim((string)($record['product_code']??'')),trim((string)($record['principal_product_code']??'')),mb_strtolower(trim((string)($record['product_name']??''))),$record['kategori']],JSON_THROW_ON_ERROR);
}
function sellingOutFrame($sheet,string $range,bool $header=false): void {
 $style=$sheet->getStyle($range);$style->getBorders()->getAllBorders()->setBorderStyle('thin')->getColor()->setARGB('FFE1E5EB');
 if($header){$style->getFill()->setFillType('solid')->getStartColor()->setARGB('FF29354A');$style->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');$style->getAlignment()->setWrapText(true);}
}
/** Apply each input style once, even for hundreds of spare rows. */
function sellingOutInputStyles($sheet,int $start,int $first,int $last,int $metrics): void {
 $identity=new \PhpOffice\PhpSpreadsheet\Style\Style();
 $identity->applyFromArray(['borders'=>['allBorders'=>['borderStyle'=>'thin','color'=>['argb'=>'FFE1E5EB']]],'fill'=>['fillType'=>'solid','startColor'=>['argb'=>'FFFFF8DD']],'numberFormat'=>['formatCode'=>'@']]);
 $numeric=clone $identity;$numeric->getNumberFormat()->setFormatCode('#,##0;[Red](#,##0);0');
 $sheet->duplicateStyle($identity,sellingOutCellColumn($start).$first.':'.sellingOutCellColumn($start+3).$last);
 $sheet->duplicateStyle($numeric,sellingOutCellColumn($start+4).$first.':'.sellingOutCellColumn($start+3+$metrics).$last);
}
/** Find the subtotal by its label so inserted/deleted product rows remain supported. */
function sellingOutSubtotalFormula($book,string $range,int $offset,int $column): string {
 $named=$book->getNamedRange($range);
 if(!$named)throw new RuntimeException('Subtotal Selling Out tidak ditemukan.');
 [$first,$last]=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::rangeBoundaries(str_replace('$','',$named->getRange()));
 $sheet="'".str_replace("'","''",$named->getWorksheet()->getTitle())."'";
 $metric=sellingOutCellColumn($first[0]+$column-1);$label=sellingOutCellColumn($first[0]);
 $total=[2=>'TOTAL EXISTING',1=>'TOTAL NEW PRODUCT',0=>'TOTAL'][$offset];
 return '=INDEX('.$sheet.'!'.$metric.':'.$metric.',MATCH("'.$total.'",'.$sheet.'!'.$label.':'.$label.',0))';
}

function sellingOutMonthlyRecap($book,$sheet,int $month,array $groups): void {
 $start=count($groups)*7+1;$last=$start+3;$left=sellingOutCellColumn($start);$right=sellingOutCellColumn($last);
 $sheet->setCellValue([$start,5],'REKAP '.sellingOutMonthlyNames()[$month]);$sheet->mergeCells($left.'5:'.$right.'5');
 foreach(['GB','KATEGORI','UNIT','REVENUE'] as $c=>$label)$sheet->setCellValue([$start+$c,6],$label);
 sellingOutFrame($sheet,$left.'5:'.$right.'6',true);$r=7;
 foreach($groups as $gb)foreach(['existing'=>'Existing','new'=>'NP','total'=>'TOTAL'] as $kind=>$label){
  $sheet->setCellValue([$start,$r],sellingOutGroupLabel($gb));$sheet->setCellValue([$start+1,$r],$label);
  $range='SO_M_'.$month.'_'.$gb;$offset=['existing'=>2,'new'=>1,'total'=>0][$kind];
  foreach([0,1] as $metric)$sheet->setCellValue([$start+2+$metric,$r],sellingOutSubtotalFormula($book,$range,$offset,5+$metric));
  if($kind==='total')$sheet->getStyle($left.$r.':'.$right.$r)->getFont()->setBold(true);
  $r++;
 }
 sellingOutFrame($sheet,$left.'7:'.$right.($r-1));$sheet->getStyle(sellingOutCellColumn($start+2).'7:'.$right.($r-1))->getNumberFormat()->setFormatCode('#,##0;[Red](#,##0);0');
 foreach([18,18,20,24] as $c=>$width)$sheet->getColumnDimension(sellingOutCellColumn($start+$c))->setWidth($width);
}
function sellingOutInputValidation($sheet,int $start,int $first,int $last,bool $target=false,string $gb='ET'): void {
 $categories='A,B,C,ABC,D,NP'.($gb==='ET'?',E':'').($target?',NON TARGET':'');
 $rule=(new \PhpOffice\PhpSpreadsheet\Cell\DataValidation())->setType('list')->setFormula1('"'.$categories.'"')->setAllowBlank(true)->setShowDropDown(true)->setShowErrorMessage(true)->setErrorStyle('stop')->setError('Pilih kategori A/B/C/ABC/E atau D/NP.');
 $sheet->setDataValidation(sellingOutCellColumn($start+3).$first.':'.sellingOutCellColumn($start+3).$last,$rule);
 $numeric=(new \PhpOffice\PhpSpreadsheet\Cell\DataValidation())->setType('decimal')->setOperator('between')->setFormula1($target?'0':'-999999999999999999')->setFormula2('999999999999999999')->setAllowBlank(true)->setShowErrorMessage(true)->setErrorStyle('stop')->setError($target?'Target harus nol atau positif.':'Isi angka bulanan.');
 $sheet->setDataValidation(sellingOutCellColumn($start+4).$first.':'.sellingOutCellColumn($start+($target?27:5)).$last,$numeric);
}
/** Cache TARGET results without evaluating every volatile OFFSET in the workbook.
 * Formulas remain editable/recalculable in Excel and Calc; XLSX previews also get
 * the actual subtotal instead of an absent formula result.
 */
function cacheSellingOutTargetSubtotals($sheet,array $items,int $start,array $summary): void {
 $totals=['existing'=>array_fill(0,24,0.0),'new'=>array_fill(0,24,0.0)];
 foreach($items as $record){
  $category=strtoupper((string)($record['kategori']??''));
  $kind=in_array($category,['D','NP'],true)?'new':(in_array($category,['A','B','C','ABC','E','KAT E'],true)?'existing':null);
  if($kind===null)continue;
  foreach(['target_qty','target_rev'] as $metric=>$field)foreach($record[$field]??[] as $month=>$value)if($value!==null)$totals[$kind][$month*2+$metric]+=(float)$value;
 }
 foreach($summary as $kind=>$row)for($metric=0;$metric<24;$metric++){
  $value=$kind==='total'?$totals['existing'][$metric]+$totals['new'][$metric]:$totals[$kind][$metric];
  $sheet->getCell([$start+4+$metric,$row])->setCalculatedValue($value);
 }
}

/** Summaries use ROW/OFFSET so inserting immediately above Existing is included without rebuilding. */
function sellingOutSummary($sheet,int $first,int $start,int $identityCount,int $metrics,int $capacity): array {
 $rows=['existing'=>$first+$capacity,'new'=>$first+$capacity+1,'total'=>$first+$capacity+2];$category=sellingOutCellColumn($start+$identityCount-1);
 foreach($rows as $kind=>$r){$sheet->setCellValue([$start,$r],$kind==='total'?'TOTAL':($kind==='existing'?'TOTAL EXISTING':'TOTAL NEW PRODUCT'));$sheet->mergeCells(sellingOutCellColumn($start).$r.':'.$category.$r);
  for($i=0;$i<$metrics;$i++){$c=sellingOutCellColumn($start+$identityCount+$i);
   if($kind==='total')$formula='='.$c.$rows['existing'].'+'.$c.$rows['new'];
   else{$height='ROW()-ROW($'.$category.'$'.$first.')-'.($kind==='existing'?0:1);$terms=[];foreach($kind==='new'?['D','NP']:['A','B','C','ABC','E','KAT E'] as $cat)$terms[]='SUMIF(OFFSET($'.$category.'$'.$first.',0,0,'.$height.',1),"'.$cat.'",OFFSET('.$c.'$'.$first.',0,0,'.$height.',1))';$formula='='.implode('+',$terms);}
   $sheet->setCellValue($c.$r,$formula);
  }
  $sheet->getStyle(sellingOutCellColumn($start).$r.':'.sellingOutCellColumn($start+$identityCount+$metrics-1).$r)->getFill()->setFillType('solid')->getStartColor()->setARGB('FFEAF2FF');
  $sheet->getStyle(sellingOutCellColumn($start).$r.':'.sellingOutCellColumn($start+$identityCount+$metrics-1).$r)->getFont()->setBold(true);
 }
 return $rows;
}
/** September Ethical REVENUE is always calculated from its detail categories. */
function sellingOutRestoreSeptemberEthicalRevenueFormulas($sheet,int $start,array $summary): void {
 $category=sellingOutCellColumn($start+3);$revenue=sellingOutCellColumn($start+5);$first=7;
 foreach(['existing','new'] as $kind){
  $row=$summary[$kind];$offset=$kind==='existing'?0:1;$height='ROW()-ROW($'.$category.'$'.$first.')-'.$offset;
  $categories=$kind==='existing'?['A','B','C','ABC','E','KAT E']:['D','NP'];$terms=[];
  foreach($categories as $item)$terms[]='SUMIF(OFFSET($'.$category.'$'.$first.',0,0,'.$height.',1),"'.$item.'",OFFSET('.$revenue.'$'.$first.',0,0,'.$height.',1))';
  $sheet->setCellValue($revenue.$row,'='.implode('+',$terms));
 }
 $sheet->setCellValue($revenue.$summary['total'],'='.$revenue.$summary['existing'].'+'.$revenue.$summary['new']);
}
function buildSellingOutMonthlyTemplate(string $period,array $records=[],?string $sourcePeriod=null,int $spare=500): \PhpOffice\PhpSpreadsheet\Spreadsheet {
 [$year,$selected]=unitRevenueTemplatePeriod($period);$months=sellingOutMonthlyNames();$groups=sellingOutMonthlyGroups();$products=[];$manual=[];
 foreach($records as $record){if(($record['__kind']??'')==='selling_out_target_group')continue;foreach(['qty','rev','target_qty','target_rev'] as $field){if(!isset($record[$field]))continue;if(count($record[$field])!==12)throw new InvalidArgumentException('Data bulanan Selling Out harus berisi dua belas bulan.');foreach($record[$field] as $v)if($v!==null&&(!is_numeric($v)||!is_finite((float)$v)||abs((float)$v)>=1e18))throw new InvalidArgumentException('Nilai riwayat Selling Out tidak valid.');}if(($record['__kind']??'')==='ethical_revenue'){$manual[$record['section']]=$record;continue;}if(!in_array((string)($record['gb']??''),$groups,true))continue;$products[(string)$record['gb']][]=$record;}
 $book=new \PhpOffice\PhpSpreadsheet\Spreadsheet();$book->getActiveSheet()->setTitle('REKAP');$target=$book->createSheet();$target->setTitle('TARGET');
 $book->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11);
 foreach($months as $m=>$month){$s=$book->createSheet();$s->setTitle($month);$s->setShowGridlines(false);$s->setCellValue('A1','REALISASI SELLING OUT — '.$month.' '.$year);$s->setCellValue('A2','Isi UNIT dan REVENUE bulanan dalam Rupiah penuh. A/B/C/ABC/E = Existing; D/NP = New Product.');$s->mergeCells('A1:AV1');$s->mergeCells('A2:AV2');$s->setCellValue('A3','Sisipkan baris produk sebelum TOTAL EXISTING. Kolom identitas dan kategori harus tetap lengkap.');$s->mergeCells('A3:AV3');$s->getStyle('A2:AV3')->getAlignment()->setWrapText(true);
  foreach($groups as $index=>$gb){$start=$index*7+1;$last=$start+5;$hidden=$sourcePeriod!==null&&$sourcePeriod>$period&&$m+1>$selected;$items=$hidden?[]:array_values(array_filter($products[$gb]??[],static fn($r)=>!empty($r['qty'][$m])||!empty($r['rev'][$m])||($r['qty'][$m]??null)!==null||($r['rev'][$m]??null)!==null));$capacity=$items?count($items)+1:max(1,$spare);if($m+1===$selected&&$sourcePeriod!==$period)$capacity=max($capacity,$spare);$s->setCellValue([$start,5],sellingOutGroupLabel($gb));$s->mergeCells(sellingOutCellColumn($start).'5:'.sellingOutCellColumn($last).'5');sellingOutFrame($s,sellingOutCellColumn($start).'5:'.sellingOutCellColumn($last).'6',true);
   foreach([...sellingOutIdentityHeaders(),'UNIT','REVENUE'] as $i=>$header)$s->setCellValue([$start+$i,6],$header);
   foreach($items as $i=>$record){$row=7+$i;foreach(['product_code','principal_product_code','product_name','kategori'] as $c=>$key)$s->getCell([$start+$c,$row])->setValueExplicit((string)$record[$key],\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);foreach(['qty','rev'] as $metric=>$key){$value=$sourcePeriod!==null&&$sourcePeriod>$period&&$m+1>$selected?null:($record[$key][$m]??null);if($value!==null)$s->setCellValue([$start+4+$metric,$row],(float)$value);}}
   $summary=sellingOutSummary($s,7,$start,4,2,$capacity);$book->addNamedRange(new \PhpOffice\PhpSpreadsheet\NamedRange('SO_M_'.$m.'_'.$gb,$s,'$'.sellingOutCellColumn($start).'$5:$'.sellingOutCellColumn($last).'$'.$summary['total']));
   // September Ethical revenue subtotals must stay formula-driven from the
   // product detail rows. Older saved manual values may still be carried for
   // other months, but must not replace these three September formulas.
   if($gb==='ET'&&$m!==8)foreach(['existing','new','total'] as $kind){$stored=$manual[$kind]??null;if($stored&&($stored['formula_months'][$m]??false)===false&&($stored['rev'][$m]??null)!==null)$s->setCellValue([$start+5,$summary[$kind]],$stored['rev'][$m]);}
   if($gb==='ET'&&$m===8)sellingOutRestoreSeptemberEthicalRevenueFormulas($s,$start,$summary);
   sellingOutInputStyles($s,$start,7,6+$capacity,2);
   sellingOutFrame($s,sellingOutCellColumn($start).$summary['existing'].':'.sellingOutCellColumn($last).$summary['total']);
   $s->getStyle(sellingOutCellColumn($start+4).$summary['existing'].':'.sellingOutCellColumn($last).$summary['total'])->getNumberFormat()->setFormatCode('#,##0;[Red](#,##0);0');
   foreach([20,24,34,14,18,22] as $offset=>$width)$s->getColumnDimension(sellingOutCellColumn($start+$offset))->setWidth($width);$s->getColumnDimension(sellingOutCellColumn($last+1))->setWidth(3);
  }
  sellingOutMonthlyRecap($book,$s,$m,$groups);
  foreach(locateSellingOutMonthlyTables($s) as $gb=>$layout)sellingOutInputValidation($s,$layout['start'],$layout['first'],$layout['last'],false,(string)$gb);
  $s->getSheetView()->setZoomScale(75);$s->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0);
  $s->freezePane('A7');$s->getRowDimension(6)->setRowHeight(40);$s->getRowDimension(1)->setRowHeight(32);$s->getDefaultRowDimension()->setRowHeight(24);
 }
 $target->setShowGridlines(false);
 $target->setCellValue('A1','TARGET SELLING OUT — UNIT & REVENUE '.$year);
 $target->mergeCells('A1:AB1');
 $target->setCellValue('A2','Target per bulan Januari–Desember. Sisipkan baris sebelum TOTAL EXISTING bila diperlukan.');
 $target->mergeCells('A2:AB2');
 foreach($groups as $index=>$gb){
  $start=$index*29+1;$last=$start+27;$title=5;$first=8;
  $items=$products[$gb]??[];
  // TARGET is its own plan, not the union of plan rows and monthly actual products.
  // Once a saved plan exists, do not append actual-only identities as blank target rows.
  $plans=array_values(array_filter($items,static fn($item)=>!empty($item['target_only'])||array_filter(array_merge($item['target_qty']??[],$item['target_rev']??[]),static fn($v)=>$v!==null)));
  if($plans)$items=$plans;
  $filled=(bool)array_filter($items,static fn($r)=>array_filter(array_merge($r['target_qty']??[],$r['target_rev']??[]),static fn($v)=>$v!==null));
  $capacity=$filled&&$selected!==1?count($items)+1:max($spare,count($items)+1);
  $left=sellingOutCellColumn($start);$right=sellingOutCellColumn($last);
  $target->setCellValue([$start,$title],sellingOutGroupLabel($gb));
  $target->mergeCells($left.$title.':'.$right.$title);
  sellingOutFrame($target,$left.$title.':'.$right.($title+2),true);
  foreach(sellingOutIdentityHeaders() as $i=>$header){$col=sellingOutCellColumn($start+$i);$target->setCellValue($col.($title+1),$header);$target->mergeCells($col.($title+1).':'.$col.($title+2));}
  foreach($months as $m=>$month){$c=$start+4+$m*2;$target->setCellValue([$c,$title+1],$month);$target->mergeCells(sellingOutCellColumn($c).($title+1).':'.sellingOutCellColumn($c+1).($title+1));$target->setCellValue([$c,$title+2],'UNIT');$target->setCellValue([$c+1,$title+2],'REVENUE');}
  foreach($items as $i=>$record){foreach(['product_code','principal_product_code','product_name','kategori'] as $c=>$key)$target->getCell([$start+$c,$first+$i])->setValueExplicit((string)$record[$key],\PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);foreach(['target_qty','target_rev'] as $metric=>$key)foreach($record[$key]??[] as $m=>$value)if($value!==null)$target->setCellValue([$start+4+$m*2+$metric,$first+$i],(float)$value);}
  $summary=sellingOutSummary($target,$first,$start,4,24,$capacity);
  cacheSellingOutTargetSubtotals($target,$items,$start,$summary);
  $book->addNamedRange(new \PhpOffice\PhpSpreadsheet\NamedRange('SO_T_'.$gb,$target,'$'.$left.'$'.$title.':$'.$right.'$'.$summary['total']));
  sellingOutInputStyles($target,$start,$first,$first+$capacity-1,24);
  sellingOutFrame($target,$left.$summary['existing'].':'.$right.$summary['total']);
  $target->getStyle(sellingOutCellColumn($start+4).$summary['existing'].':'.$right.$summary['total'])->getNumberFormat()->setFormatCode('#,##0;[Red](#,##0);0');
  foreach([20,24,34,14] as $c=>$width)$target->getColumnDimension(sellingOutCellColumn($start+$c))->setWidth($width);
  for($c=$start+4;$c<=$last;$c++)$target->getColumnDimension(sellingOutCellColumn($c))->setWidth(18);
  $target->getColumnDimension(sellingOutCellColumn($last+1))->setWidth(3);
 }
 foreach(locateSellingOutMonthlyTables($target,true) as $gb=>$layout)sellingOutInputValidation($target,$layout['start'],$layout['first'],$layout['last'],true,(string)$gb);
 $target->getSheetView()->setZoomScale(75);$target->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0);
 $target->freezePane('A8');$target->getDefaultRowDimension()->setRowHeight(24);
 $recap=$book->getSheetByName('REKAP');$recap->setShowGridlines(false);$recap->setCellValue('A1','REKAP SELLING OUT '.$year);$recap->mergeCells('A1:AB1');$r=4;
 foreach(['REALISASI','TARGET'] as $view){$recap->setCellValue('A'.$r,$view);$recap->mergeCells('A'.$r.':AB'.$r);sellingOutFrame($recap,'A'.$r.':AB'.($r+2),true);$recap->setCellValue('A'.($r+1),'KELOMPOK');$recap->setCellValue('B'.($r+1),'KATEGORI');
  foreach($months as $m=>$month){$c=3+$m*2;$recap->setCellValue([$c,$r+1],$month);$recap->mergeCells(sellingOutCellColumn($c).($r+1).':'.sellingOutCellColumn($c+1).($r+1));$recap->setCellValue([$c,$r+2],'UNIT');$recap->setCellValue([$c+1,$r+2],'REVENUE');}$r+=3;
  foreach($groups as $gb)foreach(['existing'=>'Existing','new'=>'NP','total'=>'TOTAL'] as $kind=>$label){$recap->setCellValue('A'.$r,sellingOutGroupLabel($gb));$recap->setCellValue('B'.$r,$label);foreach($months as $m=>$month)foreach([0,1] as $metric){$range=$view==='TARGET'?'SO_T_'.$gb:'SO_M_'.$m.'_'.$gb;$offset=['existing'=>2,'new'=>1,'total'=>0][$kind];$col=$view==='TARGET'?5+$m*2+$metric:5+$metric;if($view==='REALISASI'){
    $groupIndex=array_search($gb,$groups,true);$summaryRow=7+$groupIndex*3+['existing'=>0,'new'=>1,'total'=>2][$kind];
    $summaryColumn=sellingOutCellColumn(count($groups)*7+3+$metric);
    $formula="='".str_replace("'","''",$month)."'!".$summaryColumn.$summaryRow;
   }else{$formula=sellingOutSubtotalFormula($book,$range,$offset,$col);}
   $recap->setCellValue([3+$m*2+$metric,$r],$formula);}sellingOutFrame($recap,'A'.$r.':Z'.$r);$r++;}$r+=3;
 }
 $recap->getColumnDimension('A')->setWidth(18);$recap->getColumnDimension('B')->setWidth(18);for($c=3;$c<=26;$c++)$recap->getColumnDimension(sellingOutCellColumn($c))->setWidth(18);$recap->getStyle('C7:Z'.$r)->getNumberFormat()->setFormatCode('#,##0;[Red](#,##0);0');$recap->freezePane('C7');
 foreach($book->getAllSheets() as $visible){$visible->getStyle('A1')->getFont()->setBold(true)->setSize(18)->getColor()->setARGB('FF29354A');$visible->getRowDimension(1)->setRowHeight(32);}
 $meta=$book->createSheet();$meta->setTitle('_TEMPLATE');$meta->fromArray([['KONIMEX_UNIT_REVENUE_V3'],['UNIT & Revenue'],[$year],[$period],['MONTHLY_TARGET_V3'],[$sourcePeriod??'']]);$meta->setSheetState('veryHidden');$book->setActiveSheetIndex(0);return $book;
}
/** Discover each group by its title/header and its own subtotal; never assume fixed product rows. */
function locateSellingOutMonthlyTables($sheet,bool $target=false): array {
 $titles=[];$cells=[];
 foreach($sheet->getCellCollection()->getCoordinates() as $address){$cell=$sheet->getCell($address);$value=$cell->getValue();if(!is_string($value)||$cell->isFormula())continue;$r=$cell->getRow();$c=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($cell->getColumn());$text=unitRevenueGroupNorm($value);$cells[$r][$c]=$text;if(($gb=normalizeUnitRevenueGroup($text))!==null&&$cell->isInMergeRange()&&($text==='ETHICAL'||preg_match('/^GB [1-6]$/D',$text)))$titles[]=[$gb,$r,$c];}
 $out=[];
 foreach($titles as [$gb,$r,$c]){if(isset($out[$gb]))throw new InvalidArgumentException('Kelompok berulang pada '.$sheet->getTitle().'.');if(!in_array($gb,sellingOutMonthlyGroups(),true))throw new InvalidArgumentException('Kelompok di luar akses akun.');$header=$r+1;$first=$r+($target?3:2);foreach(sellingOutIdentityHeaders() as $i=>$label)if(($cells[$header][$c+$i]??'')!==$label)throw new InvalidArgumentException('Header identitas berubah pada '.$sheet->getTitle().' '.sellingOutGroupLabel($gb).'.');
  if($target){foreach(sellingOutMonthlyNames() as $m=>$label){$col=$c+4+$m*2;if(($cells[$header][$col]??'')!==$label||($cells[$header+1][$col]??'')!=='UNIT'||($cells[$header+1][$col+1]??'')!=='REVENUE')throw new InvalidArgumentException('Header bulan TARGET tidak lengkap.');}}
  elseif(($cells[$header][$c+4]??'')!=='UNIT'||($cells[$header][$c+5]??'')!=='REVENUE')throw new InvalidArgumentException('Kolom UNIT/REVENUE tidak lengkap.');
  $summary=[];$limit=$sheet->getHighestDataRow();foreach($titles as [$otherGb,$otherR,$otherC])if($otherC===$c&&$otherR>$r)$limit=min($limit,$otherR-1);
  for($i=$first;$i<=$limit;$i++){if(isset(['TOTAL EXISTING'=>1,'TOTAL NEW PRODUCT'=>1,'TOTAL'=>1][$cells[$i][$c]??''])){$kind=['TOTAL EXISTING'=>'existing','TOTAL NEW PRODUCT'=>'new','TOTAL'=>'total'][$cells[$i][$c]];if(isset($summary[$kind]))throw new InvalidArgumentException('Subtotal berulang pada '.$sheet->getTitle().'.');$summary[$kind]=$i;}}
  if(count($summary)!==3||$summary['existing']<$first||$summary['new']!==$summary['existing']+1||$summary['total']!==$summary['new']+1)throw new InvalidArgumentException('Urutan subtotal tidak lengkap pada '.$sheet->getTitle().'.');
  $out[$gb]=['start'=>$c,'first'=>$first,'last'=>$summary['existing']-1,'summary'=>$summary];
 }
 if(array_diff(sellingOutMonthlyGroups(),array_keys($out)))throw new InvalidArgumentException('Kelompok GB/Ethical tidak lengkap pada '.$sheet->getTitle().'.');return $out;
}
function parseSellingOutMonthlyTemplate($book,string $period): array {
 [$year]=unitRevenueTemplatePeriod($period);if((int)$book->getSheetByName('_TEMPLATE')->getCell('A3')->getValue()!==$year)throw new InvalidArgumentException('Tahun template Selling Out berbeda dari periode upload.');$products=[];$manual=[];$hasActual=false;
 $read=function($sheet,bool $target,int $m=0)use(&$products,&$hasActual){
  $layouts=locateSellingOutMonthlyTables($sheet,$target);
  foreach($layouts as $gb=>$layout){$seen=[];for($r=$layout['first'];$r<=$layout['last'];$r++){$start=$layout['start'];$identity=[];for($i=0;$i<4;$i++){$cell=$sheet->getCell([$start+$i,$r]);$identity[]=trim((string)$cell->getCalculatedValue());}$values=[];$has=false;for($i=0;$i<($target?24:2);$i++){$value=sellingOutNumericCell($sheet,$start+4+$i,$r);if($target&&$value!==null&&$value<0)throw new InvalidArgumentException('Target tidak boleh negatif di '.$sheet->getTitle().' baris '.$r.'.');$values[]=$value;if($value!==null)$has=true;}
   if(!array_filter($identity,static fn($v)=>$v!=='')&&!$has)continue;
   if($identity[2]==='')throw new InvalidArgumentException('Lengkapi PRODUCT NAME pada '.$sheet->getTitle().' baris '.$r.'.');
   $category=sellingOutCategory($identity[3],(string)$gb,$target);foreach([$identity[0],$identity[1]] as $code)if(mb_strlen($code)>100)throw new InvalidArgumentException('Kode produk terlalu panjang.');if(mb_strlen($identity[2])>255)throw new InvalidArgumentException('PRODUCT NAME terlalu panjang.');
   $record=['gb'=>(string)$gb,'product_code'=>$identity[0],'principal_product_code'=>$identity[1],'product_name'=>$identity[2],'kategori'=>$category];$key=sellingOutRecordKey($record);if(isset($seen[$key]))throw new InvalidArgumentException('Produk ganda pada '.$sheet->getTitle().' '.sellingOutGroupLabel((string)$gb).'.');$seen[$key]=true;
   if(!isset($products[$key]))$products[$key]=$record+['qty'=>array_fill(0,12,null),'rev'=>array_fill(0,12,null),'target_qty'=>array_fill(0,12,null),'target_rev'=>array_fill(0,12,null)];
   if($target){foreach($values as $i=>$value)$products[$key][$i%2?'target_rev':'target_qty'][intdiv($i,2)]=$value;}
   else{$products[$key]['qty'][$m]=$values[0];$products[$key]['rev'][$m]=$values[1];$hasActual=$hasActual||$has;}
  }}return $layouts;
 };
 $target=$book->getSheetByName('TARGET');if(!$target)throw new InvalidArgumentException('Sheet TARGET tidak ditemukan.');$read($target,true);
 foreach(sellingOutMonthlyNames() as $m=>$name){$sheet=$book->getSheetByName($name);if(!$sheet)throw new InvalidArgumentException('Sheet '.$name.' tidak ditemukan.');$layouts=$read($sheet,false,$m);
  if(isset($layouts['ET']))foreach(['existing','new','total'] as $kind){$cell=$sheet->getCell([$layouts['ET']['start']+5,$layouts['ET']['summary'][$kind]]);$hasRevenue=false;foreach($products as $product)if($product['gb']==='ET'&&$product['rev'][$m]!==null){$hasRevenue=true;break;}$manual[$kind]['rev'][$m]=$cell->isFormula()&&!$hasRevenue?null:sellingOutNumericCell($sheet,$layouts['ET']['start']+5,$layouts['ET']['summary'][$kind]);$manual[$kind]['formula_months'][$m]=$cell->isFormula();if(!$cell->isFormula()&&$manual[$kind]['rev'][$m]!==null)$hasActual=true;}
 }
 if(!$hasActual)throw new InvalidArgumentException('Realisasi Selling Out masih kosong. Isi minimal satu nilai UNIT atau REVENUE.');
 $out=array_values($products);foreach($out as &$record){$record['target_schema']='SELLING_OUT_V3';$record['target_only']=!array_filter(array_merge($record['qty'],$record['rev']),static fn($v)=>$v!==null);}unset($record);
 foreach(sellingOutMonthlyGroups() as $gb)$out[]=['__kind'=>'selling_out_target_group','gb'=>$gb,'target_schema'=>'SELLING_OUT_V3'];
 foreach($manual as $kind=>$data)$out[]=['__kind'=>'ethical_revenue','section'=>$kind]+$data;return $out;
}
function sellingOutTargetPeriodValues(array $records): array {
 $values=[];foreach($records as $r)if(!isset($r['__kind'])&&($r['target_schema']??'')==='SELLING_OUT_V3')foreach(['target_qty','target_rev'] as $key)$values[sellingOutRecordKey($r).':'.$key]=$r[$key];return $values;
}

/** Keep cached TARGET subtotals when the fast XLSX writer skips recalculation. */
function cacheSellingOutTargetXlsx(string $bytes,$book): string {
 $sheet=$book->getSheetByName('TARGET');if(!$sheet)return $bytes;
 $values=[];
 // Inspect only the 3 x 24 subtotal cells per group, not the full wide table.
 foreach(sellingOutMonthlyGroups() as $gb){
  $named=$book->getNamedRange('SO_T_'.$gb);if(!$named)continue;
  [$first,$last]=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::rangeBoundaries(str_replace('$','',$named->getRange()));
  for($row=$last[1]-2;$row<=$last[1];$row++)for($column=$first[0]+4;$column<=$last[0];$column++){
   $cell=$sheet->getCell([$column,$row]);$value=$cell->getOldCalculatedValue();
   if($cell->isFormula()&&is_numeric($value)&&is_finite((float)$value))$values[$cell->getCoordinate()]=(float)$value;
  }
 }
 if(!$values)return $bytes;
 $path=tempnam(sys_get_temp_dir(),'selling-out-cache-');
 try{
  file_put_contents($path,$bytes);$zip=new \ZipArchive();if($zip->open($path)!==true)throw new RuntimeException('Template TARGET tidak dapat disiapkan.');
  try{
   $entry='xl/worksheets/sheet'.($book->getIndex($sheet)+1).'.xml';$xml=$zip->getFromName($entry);if($xml===false)throw new RuntimeException('Sheet TARGET tidak ditemukan pada unduhan.');
   // Patch numeric caches in the XML stream without building a large DOM.
   $updated=preg_replace_callback('/<c\b[^>]*?(?:\/>|>[\s\S]*?<\/c>)/',static function($match)use($values){
    $cell=$match[0];if(!preg_match('/\br="([A-Z]+[0-9]+)"/',$cell,$address)||!array_key_exists($address[1],$values)||!str_contains($cell,'<f'))return $cell;
    $cell=preg_replace('/<v\b[^>]*>[\s\S]*?<\/v>|<v\s*\/>/','',$cell);
    $cell=preg_replace('/^(<c\b[^>]*?)\s+t="[^"]*"/','$1',$cell);
    return str_replace('</c>','<v>'.json_encode($values[$address[1]],JSON_THROW_ON_ERROR).'</v></c>',$cell);
   },$xml);
   if($updated===null)throw new RuntimeException('Hasil TARGET tidak dapat disiapkan.');
   if(!$zip->addFromString($entry,$updated))throw new RuntimeException('Hasil TARGET tidak dapat disimpan.');
  }finally{$zip->close();}
  $result=file_get_contents($path);if($result===false)throw new RuntimeException('Template TARGET tidak dapat dibaca.');return $result;
 }finally{@unlink($path);}
}
