<?php
require_once __DIR__.'/../includes/report_access.php';
enforceReportAccess('revenue_edp_mnj_api');
require_once __DIR__ . '/../includes/database.php';
require_once __DIR__ . '/../includes/unit_revenue_template_history.php';

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin === 'null') {
    header('Access-Control-Allow-Origin: null');
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: GET, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Access-Control-Max-Age: 600');
    if (($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_PRIVATE_NETWORK'] ?? '') === 'true') {
        header('Access-Control-Allow-Private-Network: true');
    }
} elseif ($origin === 'http://127.0.0.1:8000' || $origin === 'http://localhost:8000') {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: GET, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Access-Control-Max-Age: 600');
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$conn = openReportConnection();
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database gagal terhubung: ' . $conn->connect_error]);
    exit;
}
$conn->set_charset('utf8mb4');

if (!$conn->query("CREATE TABLE IF NOT EXISTS `revenue_edp_mnj` (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    report_period CHAR(7) NULL,
    gb VARCHAR(50) NULL,
    product_code VARCHAR(100) NULL,
    principal_product_code VARCHAR(100) NULL,
    product_name VARCHAR(255) NULL,
    kategori VARCHAR(100) NULL,
    qty_jan DECIMAL(15,2) NOT NULL DEFAULT 0, qty_feb DECIMAL(15,2) NOT NULL DEFAULT 0,
    qty_mar DECIMAL(15,2) NOT NULL DEFAULT 0, qty_apr DECIMAL(15,2) NOT NULL DEFAULT 0,
    qty_mei DECIMAL(15,2) NOT NULL DEFAULT 0, qty_jun DECIMAL(15,2) NOT NULL DEFAULT 0,
    qty_jul DECIMAL(15,2) NOT NULL DEFAULT 0, qty_agt DECIMAL(15,2) NOT NULL DEFAULT 0,
    qty_sep DECIMAL(15,2) NOT NULL DEFAULT 0, qty_okt DECIMAL(15,2) NOT NULL DEFAULT 0,
    qty_nov DECIMAL(15,2) NOT NULL DEFAULT 0, qty_des DECIMAL(15,2) NOT NULL DEFAULT 0,
    qty_total DECIMAL(15,2) NOT NULL DEFAULT 0,
    rev_jan DECIMAL(18,2) NOT NULL DEFAULT 0, rev_feb DECIMAL(18,2) NOT NULL DEFAULT 0,
    rev_mar DECIMAL(18,2) NOT NULL DEFAULT 0, rev_apr DECIMAL(18,2) NOT NULL DEFAULT 0,
    rev_mei DECIMAL(18,2) NOT NULL DEFAULT 0, rev_jun DECIMAL(18,2) NOT NULL DEFAULT 0,
    rev_jul DECIMAL(18,2) NOT NULL DEFAULT 0, rev_agt DECIMAL(18,2) NOT NULL DEFAULT 0,
    rev_sep DECIMAL(18,2) NOT NULL DEFAULT 0, rev_okt DECIMAL(18,2) NOT NULL DEFAULT 0,
    rev_nov DECIMAL(18,2) NOT NULL DEFAULT 0, rev_des DECIMAL(18,2) NOT NULL DEFAULT 0,
    rev_total DECIMAL(18,2) NOT NULL DEFAULT 0,
    KEY idx_revenue_edp_period (report_period)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Tabel revenue_edp_mnj gagal disiapkan: ' . $conn->error]);
    $conn->close();
    exit;
}
// Endpoint ekspor UNIT juga dipakai saat halaman dibuka langsung dari file://.
// Pastikan tabel QTY tersedia di sini, bukan hanya setelah proses upload.
if (!$conn->query("CREATE TABLE IF NOT EXISTS `UNIT` (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    report_period CHAR(7) NULL, gb VARCHAR(50) NULL, product_code VARCHAR(100) NULL,
    principal_product_code VARCHAR(100) NULL, product_name VARCHAR(255) NULL, kategori VARCHAR(100) NULL,
    unit_jan DECIMAL(15,2) NOT NULL DEFAULT 0, unit_feb DECIMAL(15,2) NOT NULL DEFAULT 0,
    unit_mar DECIMAL(15,2) NOT NULL DEFAULT 0, unit_apr DECIMAL(15,2) NOT NULL DEFAULT 0,
    unit_mei DECIMAL(15,2) NOT NULL DEFAULT 0, unit_jun DECIMAL(15,2) NOT NULL DEFAULT 0,
    unit_jul DECIMAL(15,2) NOT NULL DEFAULT 0, unit_agt DECIMAL(15,2) NOT NULL DEFAULT 0,
    unit_sep DECIMAL(15,2) NOT NULL DEFAULT 0, unit_okt DECIMAL(15,2) NOT NULL DEFAULT 0,
    unit_nov DECIMAL(15,2) NOT NULL DEFAULT 0, unit_des DECIMAL(15,2) NOT NULL DEFAULT 0,
    unit_total DECIMAL(15,2) NOT NULL DEFAULT 0,
    KEY idx_unit_report_period (report_period)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Tabel UNIT gagal disiapkan: ' . $conn->error]);
    $conn->close();
    exit;
}
$periodColumn = $conn->query("SHOW COLUMNS FROM `revenue_edp_mnj` LIKE 'report_period'");
if (!$periodColumn || $periodColumn->num_rows === 0) {
    if (!$conn->query('ALTER TABLE `revenue_edp_mnj` ADD COLUMN report_period CHAR(7) NULL')) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Kolom report_period gagal ditambahkan ke revenue_edp_mnj: ' . $conn->error]);
        $conn->close();
        exit;
    }
}

$period = trim((string)($_GET['period'] ?? ''));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Periode harus berformat YYYY-MM.']);
    $conn->close();
    exit;
}

// Baris yang sudah ada sebelum kolom periode ditambahkan merupakan upload
// EDP lama; kaitkan dengan periode yang sedang diminta.
$tagLegacy = $conn->prepare('UPDATE revenue_edp_mnj SET report_period = ? WHERE report_period IS NULL');
if ($tagLegacy) {
    $tagLegacy->bind_param('s', $period);
    $tagLegacy->execute();
    $tagLegacy->close();
}

// Catat periode untuk baris EDP lama yang sudah ada sebelum report_period dibuat.
$periodCheck = $conn->prepare('SELECT COUNT(*) FROM revenue_edp_mnj WHERE report_period = ?');
if (!$periodCheck) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Pengecekan periode EDP gagal: ' . $conn->error]);
    $conn->close();
    exit;
}
$periodCheck->bind_param('s', $period);
$periodCheck->execute();
$periodCheck->bind_result($existingRows);
$periodCheck->fetch();
$periodCheck->close();
$sql = "SELECT r.id, r.gb, r.product_code, r.principal_product_code, r.product_name, r.kategori,
        COALESCE(u.unit_jan, r.qty_jan) AS qty_jan, COALESCE(u.unit_feb, r.qty_feb) AS qty_feb,
        COALESCE(u.unit_mar, r.qty_mar) AS qty_mar, COALESCE(u.unit_apr, r.qty_apr) AS qty_apr,
        COALESCE(u.unit_mei, r.qty_mei) AS qty_mei, COALESCE(u.unit_jun, r.qty_jun) AS qty_jun,
        COALESCE(u.unit_jul, r.qty_jul) AS qty_jul, COALESCE(u.unit_agt, r.qty_agt) AS qty_agt,
        COALESCE(u.unit_sep, r.qty_sep) AS qty_sep, COALESCE(u.unit_okt, r.qty_okt) AS qty_okt,
        COALESCE(u.unit_nov, r.qty_nov) AS qty_nov, COALESCE(u.unit_des, r.qty_des) AS qty_des,
        COALESCE(u.unit_total, r.qty_total) AS qty_total,
        r.rev_jan, r.rev_feb, r.rev_mar, r.rev_apr, r.rev_mei, r.rev_jun, r.rev_jul, r.rev_agt,
        r.rev_sep, r.rev_okt, r.rev_nov, r.rev_des, r.rev_total
        FROM revenue_edp_mnj r
        LEFT JOIN `UNIT` u ON u.report_period = r.report_period
            AND u.gb <=> r.gb AND u.product_code <=> r.product_code
            AND u.principal_product_code <=> r.principal_product_code
            AND u.product_name <=> r.product_name AND u.kategori <=> r.kategori
        WHERE r.report_period = ? ORDER BY r.id ASC";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Query EDP MNJ gagal: ' . $conn->error]);
    $conn->close();
    exit;
}
$stmt->bind_param('s', $period);
$stmt->execute();
$result = $stmt->get_result();
$data = [];
while ($row = $result->fetch_assoc()) $data[] = $row;

// Build report summaries from the same monthly snapshot overlay used by the
// downloadable raw template. A later upload can revise an earlier month, so
// reading only this period's stored snapshot would otherwise return stale data.
$reportRows = null;
try {
    $history = loadUnitRevenueTemplateHistory($conn, $period);
    if (is_array($history['records'] ?? null)) {
        $sums = [];
        $manualEthical = [];
        $addMonths = static function (string $code, array $values) use (&$sums): void {
            $current = $sums[$code] ?? array_fill(0, 12, 0.0);
            for ($i = 0; $i < 12; $i++) $current[$i] += is_numeric($values[$i] ?? null) ? (float)$values[$i] : 0.0;
            $sums[$code] = $current;
        };
        foreach ($history['records'] as $record) {
            if (($record['__kind'] ?? '') === 'ethical_revenue') {
                $kind = strtolower(trim((string)($record['section'] ?? '')));
                if (in_array($kind, ['existing', 'new', 'total'], true)) $manualEthical[$kind] = $record['rev'] ?? [];
                continue;
            }
            if (!is_array($record)) continue;
            $group = strtoupper(trim((string)($record['gb'] ?? '')));
            if (preg_match('/^(?:GB\s*)?([1-6])$/', $group, $match)) $group = $match[1];
            elseif (in_array($group, ['ET', 'ETH', 'ETHICAL'], true)) $group = 'ET';
            else continue;
            $category = strtoupper(trim((string)($record['kategori'] ?? '')));
            $kind = in_array($category, ['D', 'NP'], true) ? 'new' : 'existing';
            $values = is_array($record['rev'] ?? null) ? $record['rev'] : [];
            if ($group === 'ET') $addMonths($kind === 'new' ? 'ethicalNew' : 'ethicalExisting', $values);
            else $addMonths($kind . $group, $values);
        }
        foreach (['existing' => 'ethicalExisting', 'new' => 'ethicalNew'] as $kind => $code) {
            if (array_key_exists($kind, $manualEthical)) $sums[$code] = array_pad(array_slice($manualEthical[$kind], 0, 12), 12, null);
        }
        if (array_key_exists('total', $manualEthical)) {
            $sums['ethicalTotal'] = array_pad(array_slice($manualEthical['total'], 0, 12), 12, null);
        } elseif (isset($sums['ethicalExisting']) || isset($sums['ethicalNew'])) {
            $existing = $sums['ethicalExisting'] ?? array_fill(0, 12, 0.0);
            $new = $sums['ethicalNew'] ?? array_fill(0, 12, 0.0);
            $sums['ethicalTotal'] = array_map(static fn($a, $b) => $a + $b, $existing, $new);
        }
        foreach (range(1, 6) as $group) {
            $existing = $sums['existing' . $group] ?? null;
            $new = $sums['new' . $group] ?? null;
            if ($existing !== null || $new !== null) {
                $sums['gb' . $group] = array_map(static fn($a, $b) => $a + $b,
                    $existing ?? array_fill(0, 12, 0.0), $new ?? array_fill(0, 12, 0.0));
            }
        }
        $reportRows = [];
        foreach ($sums as $code => $values) $reportRows[] = ['code' => $code, 'revMonths' => $values];
    }
} catch (Throwable $historyError) {
    error_log('Revenue EDP report history unavailable for ' . $period . ': ' . get_class($historyError));
}

echo json_encode(['success' => true, 'total' => count($data), 'data' => $data, 'report_rows' => $reportRows]);
$stmt->close();
$conn->close();
