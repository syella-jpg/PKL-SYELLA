<?php

ini_set('display_errors', '0');
header('Cache-Control: no-store');

// Only these application endpoints may be executed by this function.
$endpoints = [
    'users_api', 'user_access_api', 'users_api', 'user_access_api', 'upload_files_api', 'upload_precheck_api', 'template_settings_api',
    'doi_comparison_chart_api', 'doi_fg_chart_api', 'doi_rm_chart_api', 'chart_data_status_api', 'cost_saving_input_api', 'cost_saving_report_api', 'service_level_input_api',
    'tm_bod_director_notes_api',
     'daftar_input_api', 'launch_input_api', 'near_ed_input_api', 'complaint_input_api', 'complaint_report_api', 'doi_report_api', 'doi_input_api', 'branch_availability_input_api', 'branch_availability_report_api', 'bod_jml_sdm_input_api', 'bod_bi_report_api', 'bod_bi_input_api', 'upload_file_detection_api', 'upb_distr_input_api', 'data_pareto_upb_api', 'upb_distr_report_api', 'upb_non_bj_report_api', 'upb_non_bj_input_api', 'upb_bj_report_api', 'upb_bj_input_api', 'mnj_api', 'report_input_template', 'mtm_appendix_api', 'unit_sell_out_targets_api', 'bod_kx_sell_in_api', 'tm_bod_content_api', 'tm_bod_design_api', 'tm_bod_templates_api', 'tm_bod_analysis_api', 'analysis_locks_api', 'analysis_api', 'biaya_api', 'bod_mnj_api', 'unit_api', 'ethical_api', 'mtm_api', 'revenue_so_api',
    'revenue_so_targets_api', 'revenue_edp_mnj_api',
    'revenue_edp_mnj_target_api', 'revenue_ibfm_api',
    'revenue_kx_si_download', 'tm_bod_download',
];
$endpoint = $_GET['endpoint'] ?? '';
unset($_GET['endpoint']);
if (!is_string($endpoint) || ($endpoint !== 'upload' && !in_array($endpoint, $endpoints, true))) {
    http_response_code(404);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'Endpoint tidak ditemukan.']);
    exit;
}

// Preflight must finish before loading endpoint dependencies or authentication.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (in_array($origin, ['null','http://127.0.0.1:8000','http://localhost:8000'], true)) {
        header('Access-Control-Allow-Origin: '.$origin);
        header('Vary: Origin');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Max-Age: 86400');
    }
    http_response_code(204);
    exit;
}

require_once __DIR__.'/../includes/report_request_diagnostics.php';
$requestId=bin2hex(random_bytes(8));
header('X-Report-Request-ID: '.$requestId);
register_shutdown_function(static function()use($requestId,$endpoint){
    $last=error_get_last();
    $fatal=$last&&in_array($last['type'],[E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR],true)?$last:null;
    if($fatal||http_response_code()>=500)error_log(reportFailureDiagnostic($requestId,$endpoint,500,null,$fatal));
});

try {
    require $endpoint === 'upload'
        ? __DIR__ . '/../upload/upload.php'
        : __DIR__ . '/../dashboard/' . $endpoint . '.php';
} catch (Throwable $error) {
    error_log(reportFailureDiagnostic($requestId,$endpoint,500,$error));
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => 'API laporan gagal. Periksa konfigurasi database dan skema tabel TiDB.']);
}
