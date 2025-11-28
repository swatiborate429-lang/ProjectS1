<?php
// export_report.php
session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit('Not authenticated.');
}

require 'db.php';
$uid = $_SESSION['user_id'];

$type = $_GET['type'] ?? 'pdf'; // 'pdf' or 'excel'
$period = $_GET['period'] ?? 'day'; // day|month|year

// Helper sanitizers
function clean($v){ return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }

// Fetch data based on period and parameters
$dataRows = [];
$total = 0;
$metaTitle = '';

if ($period === 'day') {
    $date = $_GET['date'] ?? date('Y-m-d');
    $metaTitle = "Day-wise Report - $date";

    $stmt = $pdo->prepare("SELECT expense_date, category, description, amount FROM expenses WHERE user_id = ? AND DATE(expense_date) = ? ORDER BY expense_date DESC");
    $stmt->execute([$uid, $date]);
    $dataRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sumStmt = $pdo->prepare("SELECT SUM(amount) AS total FROM expenses WHERE user_id = ? AND DATE(expense_date) = ?");
    $sumStmt->execute([$uid, $date]);
    $total = $sumStmt->fetchColumn() ?: 0;

} elseif ($period === 'month') {
    $month = $_GET['month'] ?? date('Y-m');
    if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');
    $year = substr($month,0,4);
    $mon  = substr($month,5,2);
    $start = "$year-$mon-01";
    $end = date("Y-m-t", strtotime($start));
    $metaTitle = "Month-wise Report - " . date("F Y", strtotime($start));

    $stmt = $pdo->prepare("SELECT expense_date, category, description, amount FROM expenses WHERE user_id = ? AND DATE(expense_date) BETWEEN ? AND ? ORDER BY expense_date DESC");
    $stmt->execute([$uid, $start, $end]);
    $dataRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sumStmt = $pdo->prepare("SELECT SUM(amount) AS total FROM expenses WHERE user_id = ? AND DATE(expense_date) BETWEEN ? AND ?");
    $sumStmt->execute([$uid, $start, $end]);
    $total = $sumStmt->fetchColumn() ?: 0;

} else { // year
    $year = $_GET['year'] ?? date('Y');
    if (!preg_match('/^\d{4}$/', $year)) $year = date('Y');
    $metaTitle = "Year-wise Report - $year";

    $stmt = $pdo->prepare("SELECT expense_date, category, description, amount FROM expenses WHERE user_id = ? AND YEAR(expense_date) = ? ORDER BY expense_date DESC");
    $stmt->execute([$uid, $year]);
    $dataRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sumStmt = $pdo->prepare("SELECT SUM(amount) AS total FROM expenses WHERE user_id = ? AND YEAR(expense_date) = ?");
    $sumStmt->execute([$uid, $year]);
    $total = $sumStmt->fetchColumn() ?: 0;
}

// If Excel requested
if ($type === 'excel') {
    // Try to load PhpSpreadsheet
    if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
        exit('PhpSpreadsheet is not installed. Run: composer require phpoffice/phpspreadsheet');
    }
    require __DIR__ . '/vendor/autoload.php';
    use PhpOffice\PhpSpreadsheet\Spreadsheet;
    use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle($metaTitle);

    // Headers
    $sheet->setCellValue('A1', 'S.No');
    $sheet->setCellValue('B1', 'Date');
    $sheet->setCellValue('C1', 'Category');
    $sheet->setCellValue('D1', 'Description');
    $sheet->setCellValue('E1', 'Amount');

    $row = 2;
    $i = 1;
    foreach ($dataRows as $r) {
        $sheet->setCellValue('A' . $row, $i++);
        $sheet->setCellValue('B' . $row, $r['expense_date']);
        $sheet->setCellValue('C' . $row, $r['category']);
        $sheet->setCellValue('D' . $row, $r['description']);
        $sheet->setCellValue('E' . $row, $r['amount']);
        $row++;
    }

    // Total row
    $sheet->setCellValue('D' . $row, 'Total');
    $sheet->setCellValue('E' . $row, $total);

    // Auto size columns
    foreach(range('A','E') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // Output
    $filename = preg_replace('/[^A-Za-z0-9_\-]/','_', $metaTitle) . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header("Content-Disposition: attachment; filename=\"$filename\"");
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

// Else PDF
if ($type === 'pdf') {
    if (!file_exists(__DIR__ . '/vendor/autoload.php')) {
        exit('dompdf is not installed. Run: composer require dompdf/dompdf');
    }
    require __DIR__ . '/vendor/autoload.php';
    use Dompdf\Dompdf;

    // Build HTML
    $html = '<!doctype html><html><head><meta charset="utf-8"><style>
        body{font-family: DejaVu Sans, sans-serif; font-size:12px}
        table{width:100%; border-collapse:collapse}
        th,td{border:1px solid #ccc; padding:6px; text-align:left}
        h2{text-align:center}
        </style></head><body>';
    $html .= '<h2>' . clean($metaTitle) . '</h2>';
    $html .= '<p>Total: ₹' . number_format($total,2) . '</p>';
    $html .= '<table><thead><tr><th>#</th><th>Date</th><th>Category</th><th>Description</th><th>Amount</th></tr></thead><tbody>';
    $i = 1;
    foreach ($dataRows as $r) {
        $html .= '<tr>';
        $html .= '<td>' . $i++ . '</td>';
        $html .= '<td>' . clean($r['expense_date']) . '</td>';
        $html .= '<td>' . clean($r['category']) . '</td>';
        $html .= '<td>' . clean($r['description']) . '</td>';
        $html .= '<td>₹' . number_format($r['amount'],2) . '</td>';
        $html .= '</tr>';
    }
    $html .= '</tbody></table>';
    $html .= '</body></html>';

    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $filename = preg_replace('/[^A-Za-z0-9_\-]/','_', $metaTitle) . '.pdf';
    $dompdf->stream($filename, ["Attachment" => 1]);
    exit;
}

exit('Invalid export type.');
