<?php
require_once __DIR__.'/../includes/raw_native_period.php';
require_once __DIR__.'/../includes/report_access.php';
enforceReportAccess('report_input_template');
require_once __DIR__.'/../vendor/autoload.php';
require_once __DIR__.'/../includes/report_input_templates.php';
require_once __DIR__.'/../includes/mtm_template_history.php';
require_once __DIR__.'/../includes/ib_template_history.php';
require_once __DIR__.'/../includes/biaya_template_history.php';
require_once __DIR__.'/../includes/unit_revenue_template_history.php';
require_once __DIR__.'/../includes/unit_sell_out_input_template.php';
require_once __DIR__.'/../includes/ethical_source_template.php';
require_once __DIR__.'/../includes/bod_kx_sell_in_input_store.php';

require_once __DIR__.'/../includes/target_revenue_input_template.php';

// Match the upload page's file:// and local-server access.
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array($origin, ['null', 'http://127.0.0.1:8000', 'http://localhost:8000'], true)) {
    header('Access-Control-Allow-Origin: '.$origin);
    header('Vary: Origin');
}

try {
    $rawData=($_GET['mode']??'')==='raw_data';
    if($rawData){assertReportPermission('files:manage');if(reportRestricted())throw new InvalidArgumentException('Unduhan gabungan tidak tersedia untuk akun dengan batasan bagian.');}
    // Load the shared editing password once for all generated sheets in this download.
    require_once __DIR__.'/../includes/database.php';
    $passwordDb=openReportConnection();
    try{$GLOBALS['rawTemplateSheetPassword']=readTemplatePassword($passwordDb);}finally{$passwordDb->close();}
    $section = is_string($_GET['section'] ?? null) ? $_GET['section'] : '';
    $period = is_string($_GET['period'] ?? null) ? $_GET['period'] : '';
    if($rawData){
        reportInputTemplateSpec($section,$period);
        require_once __DIR__.'/../includes/raw_uploaded_file.php';
        if(isset(rawUploadedFileTables()[$section])){
            $conn=openReportConnection();try{$bytes=rawUploadedFile($conn,$section,$period);}finally{$conn->close();}
            $extension=rawUploadedFileExtension($bytes);
            header('Content-Type: '.($extension==='ods'?'application/vnd.oasis.opendocument.spreadsheet':'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'));
            header('Content-Disposition: attachment; filename="Raw_Data_'.$section.'_'.$period.'.'.$extension.'"');header('Cache-Control: no-store');echo $bytes;return;
        }
    }
    if($section==='BOD MNJ'){
        require_once __DIR__.'/../includes/bod_mnj_input_template.php';
        require_once __DIR__.'/../includes/database.php';
        $conn=openReportConnection();
        $bodMonthly=($_GET['mode']??'')!=='cumulative_input';
        try{$bytes=$bodMonthly?loadBodMnjMonthlyDownloadOds($conn,$period):loadBodMnjInputTemplateOds($conn,$period);}finally{$conn->close();}
        header('Content-Type: application/vnd.oasis.opendocument.spreadsheet');
        header('Content-Disposition: attachment; filename="'.($bodMonthly?'Raw_Data_Bulanan_':'Template_Input_Kumulatif_').'BOD MNJ_'.$period.'.ods"');
        header('Cache-Control: no-store');echo protectRawNativePeriod($bytes,$period);return;
    }
    if($section==='BOD JML SDM'){
        require_once __DIR__.'/../includes/bod_jml_sdm_input_store.php';
        require_once __DIR__.'/../includes/database.php';
        $conn=openReportConnection();try{$bytes=loadBodJmlSdmInputOds($conn,$period);}finally{$conn->close();}
        header('Content-Type: application/vnd.oasis.opendocument.spreadsheet');
        header('Content-Disposition: attachment; filename="Template_BOD JML SDM_'.$period.'.ods"');
        header('Cache-Control: no-store');echo protectRawNativePeriod($bytes,$period);return;
    }
    reportInputTemplateSpec($section, $period);
    if($section==='complaint - Accident'){
        require_once __DIR__.'/../includes/complaint_input.php';
        $conn=openReportConnection();try{$book=buildComplaintInput($period,$conn);}finally{$conn->close();}
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="Template_COMPLAINT_'.$period.'.xlsx"');header('Cache-Control: no-store');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');$book->disconnectWorksheets();return;
    }
    if($section==='SERVICE LEVEL'){
        require_once __DIR__.'/../includes/service_level_input_store.php';require_once __DIR__.'/../includes/database.php';
        $conn=openReportConnection();try{$bytes=loadServiceLevelInputOds($conn,$period,true);}finally{$conn->close();}
        header('Content-Type: application/vnd.oasis.opendocument.spreadsheet');header('Content-Disposition: attachment; filename="Template_SERVICE LEVEL_'.$period.'.ods"');header('Cache-Control: no-store');echo protectRawNativePeriod($bytes,$period);return;
    }
    if($section==='DAFTAR'){
        require_once __DIR__.'/../includes/daftar_input_store.php';
        require_once __DIR__.'/../includes/database.php';
        $conn=openReportConnection();
        try{$bytes=loadDaftarInputTemplateOds($conn,$period);}finally{$conn->close();}
        header('Content-Type: application/vnd.oasis.opendocument.spreadsheet');
        header('Content-Disposition: attachment; filename="Template_DAFTAR_'.$period.'.ods"');
        header('Cache-Control: no-store');echo protectRawNativePeriod($bytes,$period);return;
    }
    if($section==='LAUNCH'){
        require_once __DIR__.'/../includes/launch_input_store.php';
        require_once __DIR__.'/../includes/database.php';
        $conn=openReportConnection();try{$bytes=loadLaunchInputOds($conn,$period);}finally{$conn->close();}
        header('Content-Type: application/vnd.oasis.opendocument.spreadsheet');
        header('Content-Disposition: attachment; filename="Template_LAUNCH_'.$period.'.ods"');
        header('Cache-Control: no-store');echo protectRawNativePeriod($bytes,$period);return;
    }
    if(in_array($section,['BOD BI.Opr & BOD BI.SDM'],true)){
        require_once __DIR__.'/../includes/bod_bi_input_store.php';
        require_once __DIR__.'/../includes/database.php';
        $conn=openReportConnection();try{$record=findBodBiInput($conn,$period);$prior=findBodBiInput($conn,((int)substr($period,0,4)-1).'-12');}finally{$conn->close();}
        $bytes=buildBodBiStoredInputTemplateOds($period,$record?base64_decode($record['base64'],true):null);
        require_once __DIR__.'/../includes/bod_bi_prior_year.php';
        $bytes=bodBiAddPriorYear($bytes,$period,$prior?base64_decode($prior['base64'],true):null);
        header('Content-Type: application/vnd.oasis.opendocument.spreadsheet');
        header('Content-Disposition: attachment; filename="Template_'.$section.'_'.$period.'.ods"');
        header('Cache-Control: no-store');echo protectRawNativePeriod($bytes,$period);return;
    }

    if (in_array($section,['UPB DISTR','DATA PARETO UPB'],true)) {
        require_once __DIR__.'/../includes/upb_distr_input_store.php';
        require_once __DIR__.'/../includes/database.php';
        $conn=openReportConnection();
        try{$record=findUpbDistrInput($conn,$period,$section);}finally{$conn->close();}
        $saved=$record?base64_decode($record['base64'],true):null;
        $bytes=loadUpbDistrDownloadArtifact($period,$section,$saved?:null);
        header('Content-Type: application/vnd.oasis.opendocument.spreadsheet');
        header('Content-Disposition: attachment; filename="Template_'.$section.'_'.$period.'.ods"');
        header('Cache-Control: no-store');echo $bytes;return;
    }
    if ($section === 'UPB non BJ') {
        require_once __DIR__.'/../includes/upb_non_bj_input_template.php';
        require_once __DIR__.'/../includes/database.php';
        require_once __DIR__.'/../includes/upb_non_bj_input_store.php';
        $conn=openReportConnection();
        try{$record=findUpbNonBjTemplate($conn,$period);}finally{$conn->close();}
        $saved=$record?base64_decode($record['base64'],true):null;
        if($record&&$record['report_period']===$period)$bytes=$saved;
        else $bytes=buildUpbNonBjInputTemplateOds($period,$saved?:null,$saved!==null&&$saved!==false);
        header('Content-Type: application/vnd.oasis.opendocument.spreadsheet');
        header('Content-Disposition: attachment; filename="Template_UPB non BJ_'.$period.'.ods"');
        header('Cache-Control: no-store');
        echo freezeUpbNonBjLabelColumns(protectRawNativePeriod(addUpbNonBjTotalYtd($bytes,$period),$period));
        return;
    }
    if ($section === 'UPB BJ kx') {
        require_once __DIR__.'/../includes/upb_bj_input_template.php';
        $historyBytes=null;$priorBytes=null;
        $blankTemplate=($_GET['blank_template']??'')==='1';
        if(!$blankTemplate){
            require_once __DIR__.'/../includes/database.php';$conn=openReportConnection();
            try{$record=findUpbBjTemplate($conn,$period);if($record)$historyBytes=base64_decode($record['base64'],true)?:null;$prior=findUpbBjTemplate($conn,((int)substr($period,0,4)-1).'-12');if($prior)$priorBytes=base64_decode($prior['base64'],true)?:null;}finally{$conn->close();}
        }
        require_once __DIR__.'/../includes/report_artifact_cache.php';
        $key=reportArtifactKey([$period,$historyBytes??'',$priorBytes??''],[
            __DIR__.'/../includes/upb_bj_input_template.php',__DIR__.'/../includes/upb_bj_template_history.php',__DIR__.'/../includes/upb_bj_group_tables.php',__DIR__.'/../includes/raw_template_protection.php',
            __DIR__.'/assets/input-templates/upb-bj-kx.ods'
        ]);
        $bytes=cachedReportArtifact('upb-bj-input',$key,static fn()=>buildUpbBjInputTemplateOds($period,$historyBytes,$priorBytes));
        header('Content-Type: application/vnd.oasis.opendocument.spreadsheet');
        header('Content-Disposition: attachment; filename="Template_UPB BJ kx_'.$period.'.ods"');
        header('Cache-Control: no-store');
        echo buildUpbBjGroupTables($bytes,$period);
        return;
    }

    $rebuildFromHistory = in_array($section,['TARGET REVENUE','BIAYA','UNIT & Revenue','REVENUE VERSI EDP MNJ','TARGET UNIT SELL OUT','ETHICAL','BOD KX Sell In'],true) && (substr($period,5,2) !== '01' || in_array($section,['TARGET UNIT SELL OUT','BOD KX Sell In','BIAYA','ETHICAL','UNIT & Revenue','REVENUE VERSI EDP MNJ'],true));
    $book = $rebuildFromHistory ? null : buildReportInputTemplate($section, $period);
    if ($section === 'NEAR ED') {
        require_once __DIR__.'/../includes/near_ed_input_store.php';
        $conn=openReportConnection();
        try {$record=findNearEdInput($conn,$period);} finally {$conn->close();}
        if($record){
            $bytes=base64_decode($record['base64'],true);
            if($bytes===false)throw new RuntimeException('File NEAR ED tersimpan tidak valid.');
            $book->disconnectWorksheets();
            $book=buildNearEdTemplateWithHistory($period,$bytes);
        }
    }

    // Always restore Selling Out and BIAYA history, including January downloads.
    if ($rebuildFromHistory || $rawData || $section === 'MTM' || ($section === 'IB' && substr($period,5,2) !== '01')) {
        require_once __DIR__.'/../includes/database.php';
        $conn = openReportConnection();
        try {
            if ($conn->connect_error) throw new RuntimeException('Database laporan tidak dapat dihubungkan.');
            $conn->set_charset('utf8mb4');
            if ($section === 'TARGET REVENUE') {
                $book=buildTargetRevenueInputTemplate($period,loadTargetRevenueInputHistory($conn,$period));
            } elseif ($section === 'BOD KX Sell In') {
                $book=buildBodKxInputTemplate($period,loadBodKxInputHistory($conn,$period));
            } elseif ($section === 'ETHICAL') {
                ensureEthicalSourceStore($conn);$year=(int)substr($period,0,4);
                $query=$conn->prepare('SELECT report_year,payload FROM `template ethical` WHERE report_year=?');
                $query->bind_param('i',$year);$query->execute();$record=$query->get_result()->fetch_assoc();$query->close();
                $book=buildEthicalSourceWithHistory($period,$record?:null);
            } elseif ($section === 'TARGET UNIT SELL OUT') {

                ensureUnitSellOutInputStore($conn);
                $year=(int)substr($period,0,4);
                $query=$conn->prepare('SELECT report_year,product,payload FROM unit_sell_out_target_inputs WHERE report_year=?');
                $query->bind_param('i',$year);$query->execute();
                $history=$query->get_result()->fetch_all(MYSQLI_ASSOC);$query->close();
                if(reportIsPharma())$history=reportPharmaRows($history,'product');
                $master=reportIsPharma()?[]:loadEthicalSourceMonthly($conn,$year);
                if($master){
                    $history=array_values(array_filter($history,fn($r)=>$r['product']!=='ethical'));
                    $history[]=['report_year'=>$year,'product'=>'ethical','payload'=>json_encode(ethicalSourceUnitInputs($master),JSON_THROW_ON_ERROR)];
                }
                $book=buildUnitSellOutProductWithHistory($period,$history);
                if($master){$ethical=$book->getSheetByName('ETHICAL');foreach(['existing'=>6,'new'=>7] as $kind=>$row)foreach(ethicalSourceUnitInputs($master)[$kind] as $m=>$v)$ethical->setCellValue([$m+3,$row],$v);$ethical->setCellValue('A4','Terisi otomatis dari upload ETHICAL. Untuk memperbarui angka, upload kembali di bagian ETHICAL.');$ethical->getStyle('C6:N7')->getFill()->getStartColor()->setARGB('FFEAF1FF');}
            } elseif ($section === 'MTM') {
                fillMtmTemplateHistory($book,$period,loadMtmTemplateHistory($conn,$period));
                require_once __DIR__.'/../includes/mtm_gb_full_year.php';
                fillMtmGbFullYear($book,loadMtmGbFullYear($conn,$period));
            }
            elseif (in_array($section,['UNIT & Revenue','REVENUE VERSI EDP MNJ'],true)) {
                $history=loadUnitRevenueTemplateHistory($conn,$period,$rawData);
                require_once __DIR__.'/../includes/selling_out_combined_targets.php';
                $history['records']=mergeSellingOutTargetHistory($history['records']??[],loadSellingOutTargetBaseline($conn,(int)substr($period,0,4)));
                $book?->disconnectWorksheets();
                $book=buildUnitRevenueTemplateWithHistory($period,$history,$rawData);
            } elseif ($section === 'BIAYA') {
                $records=loadBiayaTemplateHistory($conn,$period);
                $book?->disconnectWorksheets();
                $book=buildBiayaTemplateWithHistory($period,$records);
            } else {
                $records=loadIbPeriodHistory($conn,$period,true);
                $source=$records[0]['report_period']??null;
                fillIbTemplateHistory($book,$period,$records,loadIbEditableCumulativeHistory($conn,$period));
                $unitParts=loadIbUnitHistory($conn,(int)substr($period,0,4),false,$period);if($unitParts)fillIbUnitTable(getIbInputSheet($book,'GM IB'),true,$unitParts,$period);
            }
        } finally { $conn->close(); }
    }
    if ($section === 'MNJ' && substr($period,5,2) !== '01') {
        require_once __DIR__.'/../includes/database.php';
        $conn=openReportConnection();
        try {
            $record=findMnjInput($conn,$period);
            if($record){$old=readMnjInput($record['base64'],$record['report_period']);$from=$old->getSheetByName('MNJ');$to=$book->getSheetByName('MNJ');
                foreach([5,6,7,9,10,11,13,14,15] as $r)foreach(range(4,15) as $c){$cell=$from->getCell([$c,$r]);$to->setCellValue([$c,$r],$cell->isFormula()?$cell->getCalculatedValue():$cell->getValue());}
                $old->disconnectWorksheets();
            }
        } finally { $conn->close(); }
    }
    if(reportIsPharma()&&$section==='TARGET UNIT SELL OUT'){foreach($book->getAllSheets() as $sheet){$name=$sheet->getTitle();if(preg_match('/^GB ([1-6])$/D',$name,$scopeGb)&&!in_array((int)$scopeGb[1],reportInputGbs(),true))$book->removeSheetByIndex($book->getIndex($sheet));elseif(in_array($name,['ETHICAL','IB'],true))$sheet->setSheetState('veryHidden');}}
    require_once __DIR__.'/../includes/raw_template_protection.php';
    if($section==='MNJ')applyMnjCostFormulas($book);
    protectRawTemplate($book, $period, $section);
    addRawTemplateInstructions($book);
    $stream = fopen('php://temp', 'w+b');
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book);
    if (in_array($section,['NEAR ED','MNJ','TARGET REVENUE','TARGET UNIT SELL OUT','ETHICAL','UNIT & Revenue','REVENUE VERSI EDP MNJ','BOD KX Sell In'],true)) {
        // Excel/Calc recalculates the visible summaries on open and on edits.
        $writer->setPreCalculateFormulas(false)->setForceFullCalc(true);
    }
    $writer->save($stream);
    rewind($stream);
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="Template_'.$section.'_'.$period.'.xlsx"');
    header('Cache-Control: no-store');
    if(in_array($section,['UNIT & Revenue','REVENUE VERSI EDP MNJ'],true)&&function_exists('cacheSellingOutTargetXlsx')){
        $downloadBytes=stream_get_contents($stream);
        try{$downloadBytes=cacheSellingOutTargetXlsx($downloadBytes,$book);}
        catch(Throwable $cacheError){error_log('TARGET subtotal cache: '.get_class($cacheError).' code '.(int)$cacheError->getCode());}
        echo $downloadBytes;
    }else fpassthru($stream);
    fclose($stream);
    $book->disconnectWorksheets();
} catch (InvalidArgumentException $error) {
    http_response_code(400);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success'=>false,'message'=>$error->getMessage()]);
} catch (Throwable $error) {
    error_log('Input template: '.$error->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success'=>false,'message'=>'Template belum dapat dibuat. Periksa koneksi database agar data tersimpan dapat dimuat.']);
}
