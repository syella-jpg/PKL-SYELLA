<?php
require_once __DIR__."/ib_sheet_names.php";
require_once __DIR__."/ib_history_merge.php";
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

function ibHistoryPeriod(string $period): array
{
    if (!preg_match('/^(20\d{2})-(0[1-9]|1[0-2])$/D',$period,$parts)) throw new InvalidArgumentException('Periode IB tidak valid.');
    return [$parts[1],(int)$parts[2]];
}

/** Prefer an existing historical snapshot; otherwise use the earliest later upload, limited to the requested months. */
function loadIbPeriodHistory(mysqli $conn,string $period,bool $annualTargets=false): array
{
    [$year] = ibHistoryPeriod($period);
    try {
        $stmt=$conn->prepare('SELECT month_number,target_ib_fm,actual_ib_fm,target_ib_fd,actual_ib_fd,target_new_ib_fm,actual_new_ib_fm,target_new_ib_fd,actual_new_ib_fd,target_mcm,actual_mcm,report_period
            FROM revenue_ibfm WHERE report_period=(SELECT COALESCE(MAX(CASE WHEN report_period<=? THEN report_period END),MIN(report_period)) FROM revenue_ibfm
                WHERE report_period LIKE CONCAT(?,"-%")) ORDER BY month_number');
        $stmt->bind_param('ss',$period,$year);$stmt->execute();
        $records=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();
        // Missing cells in one upload must not hide values already supplied in earlier uploads.
        $fields='month_number,target_ib_fm,actual_ib_fm,target_ib_fd,actual_ib_fd,target_new_ib_fm,actual_new_ib_fm,target_new_ib_fd,actual_new_ib_fd,target_mcm,actual_mcm,report_period';
        $historyQuery=$conn->prepare('SELECT '.$fields.' FROM revenue_ibfm WHERE report_period LIKE CONCAT(?,"-%") AND report_period<=? ORDER BY report_period DESC,month_number');
        $historyQuery->bind_param('ss',$year,$period);$historyQuery->execute();
        $history=$historyQuery->get_result()->fetch_all(MYSQLI_ASSOC);$historyQuery->close();
        $records=mergeIbMonthlyHistory($records,$history,$period);
        try{
            $rawQuery=$conn->prepare('SELECT report_period,month_number,metric_code,business_unit,value_type,amount FROM ib_monthly_values WHERE report_period LIKE CONCAT(?,"-%") AND (report_period<=? OR value_type="TARGET") AND metric_code IN ("revenue_exist_cum","revenue_new_cum","mcm_cum") ORDER BY report_period DESC,month_number');
            $rawQuery->bind_param('ss',$year,$period);$rawQuery->execute();
            $raw=$rawQuery->get_result()->fetch_all(MYSQLI_ASSOC);$rawQuery->close();
            $records=repairIbMonthlyFromCumulative($records,$raw,$period);
        }catch(mysqli_sql_exception $error){if($error->getCode()!==1146)throw $error;}
        if ($annualTargets) {
            // Annual targets remain visible even when an earlier report uses a later upload.
            // Actuals stop at the report period, independently of the source snapshot.
            $month=(int)substr($period,5,2);
            $byMonth=[];
            foreach ($records as $record) $byMonth[(int)$record['month_number']]=$record;
            $targetFields=['target_ib_fm','target_ib_fd','target_new_ib_fm','target_new_ib_fd','target_mcm'];
            $missingTargets=false;
            for($m=1;$m<=12&&!$missingTargets;$m++)foreach($targetFields as $field)if(($byMonth[$m][$field]??null)===null){$missingTargets=true;break;}
            if($missingTargets) {
                // A historical upload may only have targets through its own month.
                // Complete every target series from same-year annual plans; never copy later actuals.
                $targetQuery=$conn->prepare('SELECT report_period,month_number,'.implode(',',$targetFields).' FROM revenue_ibfm WHERE report_period LIKE CONCAT(?,"-%") AND ('.implode(' OR ',array_map(static fn($field)=>$field.' IS NOT NULL',$targetFields)).') ORDER BY report_period DESC,month_number');
                $targetQuery->bind_param('s',$year);$targetQuery->execute();
                $annual=$targetQuery->get_result()->fetch_all(MYSQLI_ASSOC);$targetQuery->close();
                $sourcePeriod=$records[0]['report_period']??$period;
                $fields=['target_ib_fm','actual_ib_fm','target_ib_fd','actual_ib_fd','target_new_ib_fm','actual_new_ib_fm','target_new_ib_fd','actual_new_ib_fd','target_mcm','actual_mcm'];
                foreach($annual as $target) {
                    $m=(int)$target['month_number'];
                    if($m<1||$m>12||substr((string)$target['report_period'],0,4)!==$year)continue;
                    if(!isset($byMonth[$m]))$byMonth[$m]=array_merge(array_fill_keys($fields,null),['report_period'=>$sourcePeriod,'month_number'=>$m]);
                    foreach($targetFields as $field)if(($byMonth[$m][$field]??null)===null&&($target[$field]??null)!==null)$byMonth[$m][$field]=$target[$field];
                }
                ksort($byMonth);$records=array_values($byMonth);
            }
            // Raw uploads store full-year plans as cumulative TARGET cells. Recover
            // missing future monthly targets from those plans without importing actuals.
            try{
                $q=$conn->prepare('SELECT report_period,month_number,metric_code,business_unit,value_type,amount FROM ib_monthly_values WHERE report_period LIKE CONCAT(?,"-%") AND value_type="TARGET" AND metric_code IN ("revenue_exist_cum","revenue_new_cum","mcm_cum") ORDER BY report_period DESC,month_number');
                $q->bind_param('s',$year);$q->execute();$rawTargets=$q->get_result()->fetch_all(MYSQLI_ASSOC);$q->close();
                $rawTargets=array_values(array_filter($rawTargets,static fn($r)=>($r['value_type']??null)==='TARGET'&&isset($r['metric_code'],$r['business_unit'])));
                if($rawTargets){
                    $byMonth=[];foreach($records as $r)$byMonth[(int)$r['month_number']]=$r;
                    for($m=1;$m<=12;$m++)if(!isset($byMonth[$m]))$byMonth[$m]=array_merge(array_fill_keys(['target_ib_fm','actual_ib_fm','target_ib_fd','actual_ib_fd','target_new_ib_fm','actual_new_ib_fm','target_new_ib_fd','actual_new_ib_fd','target_mcm','actual_mcm'],null),['report_period'=>$period,'month_number'=>$m]);
                    ksort($byMonth);$records=repairIbMonthlyFromCumulative(array_values($byMonth),$rawTargets,$year.'-12');
                }
            }catch(mysqli_sql_exception $error){if($error->getCode()!==1146)throw $error;}
            foreach ($records as &$record) if ((int)$record['month_number']>$month) {
                foreach (array_keys($record) as $key) if (str_starts_with($key,'actual_')) $record[$key]=null;
            }
            unset($record);
            return $records;
        }
        return array_values(array_filter($records,static fn($r)=>$r['report_period']<=$period || (int)$r['month_number']<=(int)substr($period,5,2)));
    } catch(mysqli_sql_exception $error) {
        if($error->getCode()===1146)return [];
        throw $error;
    }
}

/** Original cumulative cells preserve gaps that cannot be reconstructed from differences. */
function loadIbCumulativeHistory(mysqli $conn,string $sourcePeriod): array
{
    try {
        $stmt=$conn->prepare('SELECT report_period,month_number,metric_code,business_unit,value_type,amount FROM ib_monthly_values
            WHERE report_period=? AND metric_code IN ("revenue_exist_cum","revenue_new_cum","mcm_cum")');
        $stmt->bind_param('s',$sourcePeriod);$stmt->execute();
        $records=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);$stmt->close();return $records;
    } catch(mysqli_sql_exception $error) {
        if($error->getCode()===1146)return [];
        throw $error;
    }
}

/** For editable downloads, a month's own upload is authoritative, including explicit blanks. */
function loadIbEditableCumulativeHistory(mysqli $conn,string $period): array {
    [$year]=ibHistoryPeriod($period);
    try {
        $q=$conn->prepare('SELECT report_period,month_number,metric_code,business_unit,value_type,amount FROM ib_monthly_values WHERE report_period LIKE CONCAT(?,"-%") AND report_period<=? AND metric_code IN ("revenue_exist_cum","revenue_new_cum","mcm_cum") ORDER BY report_period DESC,month_number');
        $q->bind_param('ss',$year,$period);$q->execute();$rows=$q->get_result()->fetch_all(MYSQLI_ASSOC);$q->close();return $rows;
    }catch(mysqli_sql_exception $e){if($e->getCode()===1146)return [];throw $e;}
}
function ibEditableCumulativeValues(array $rows,string $period): array {
    $chosen=[];
    foreach($rows as $row){
        $p=(string)($row['report_period']??'');$m=(int)$row['month_number'];$type=$row['value_type'];
        if(substr($p,0,4)!==substr($period,0,4)||($p>$period&&$type!=='TARGET')||$m<1||$m>12)continue;
        if($type==='ACTUAL'&&$m>(int)substr($p,5,2))continue;
        $key=$row['metric_code'].'|'.$row['business_unit'].'|'.$type.'|'.$m;
        $owner=$type==='ACTUAL'&&$m===(int)substr($p,5,2);
        $old=$chosen[$key]??null;
        if($old===null||($owner&&!$old['owner'])||($owner===$old['owner']&&$p>$old['row']['report_period']))$chosen[$key]=['owner'=>$owner,'row'=>$row];
    }
    $out=[];foreach($chosen as $item){$r=$item['row'];$out[$r['metric_code']][$r['business_unit']][$r['value_type']][(int)$r['month_number']]=$r['amount'];}return $out;
}

function fillIbTemplateHistory(Spreadsheet $book,string $period,array $records,array $cumulative=[]): ?string
{
    [$year,$month]=ibHistoryPeriod($period);
    if($month===1)return null;
    $eligible=array_filter($records,static fn($row)=>preg_match('/^'.preg_quote($year,'/').'-(0[1-9]|1[0-2])$/D',(string)($row['report_period']??'')));
    if(!$eligible)return null;
    $past=array_filter($eligible,static fn($r)=>$r['report_period']<=$period);
    $source=$past?max(array_column($past,'report_period')):min(array_column($eligible,'report_period'));$byMonth=[];
    foreach($eligible as $row)if($row['report_period']===$source)$byMonth[(int)$row['month_number']]=$row;
    $raw=ibEditableCumulativeValues($cumulative,$period);
    $mapping=[
        ['YFR - IBFM',6,'target_ib_fm','revenue_exist_cum','IB_FM','TARGET'],['YFR - IBFM',7,'actual_ib_fm','revenue_exist_cum','IB_FM','ACTUAL'],
        ['YFR - IBFM',9,'target_new_ib_fm','revenue_new_cum','IB_FM','TARGET'],['YFR - IBFM',10,'actual_new_ib_fm','revenue_new_cum','IB_FM','ACTUAL'],
        ['IAP',6,'target_ib_fd','revenue_exist_cum','IB_FD','TARGET'],['IAP',7,'actual_ib_fd','revenue_exist_cum','IB_FD','ACTUAL'],
        ['IAP',9,'target_new_ib_fd','revenue_new_cum','IB_FD','TARGET'],['IAP',10,'actual_new_ib_fd','revenue_new_cum','IB_FD','ACTUAL'],
        ['HRU',6,'target_mcm','mcm_cum','GROUP','TARGET'],['HRU',7,'actual_mcm','mcm_cum','GROUP','ACTUAL']
    ];
    foreach($mapping as [$name,$row,$key,$metric,$unit,$type]){
        $sheet=getIbInputSheet($book,$name);if(!$sheet)continue;
        $exact=$raw[$metric][$unit][$type]??null;
        $sum=0.0;$complete=true;
        for($m=1;$m<=12;$m++){
            if($type==='ACTUAL' && $source>$period && $m>$month)continue;
            // A source uploaded in October cannot supply November/December actuals.
            if($type==='ACTUAL' && $m>min($month,(int)substr($source,5,2))){
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($m+4).$row,null);continue;
            }
            $value=$byMonth[$m][$key]??null;
            if($value===null||$value==='')$complete=false;
            elseif(!is_numeric($value)||!is_finite((float)$value))throw new RuntimeException('Nilai IB tersimpan tidak valid.');
            else $sum+=(float)$value;
            $total=$exact!==null&&array_key_exists($m,$exact)?$exact[$m]:($complete?$sum:null);
            if($total!==null&&$total!==''&&is_numeric($total))$sheet->setCellValue(Coordinate::stringFromColumnIndex($m+4).$row,(float)$total);
        }
    }
    $book->getSheetByName('_TEMPLATE')?->setCellValue('A6',$source);
    return $source;
}
