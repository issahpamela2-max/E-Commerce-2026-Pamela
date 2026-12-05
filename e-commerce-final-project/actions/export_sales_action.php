<?php

require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/ReportController.php';

/*
 * Downloads every payment received in a date range as a CSV file (opens in
 * Excel): paid shop orders and custom-order deposits/balances. Admin only.
 * Linked from views/admin/analytics.php with the same start_date/end_date.
 */

require_admin();

[$start, $end] = ReportController::dateRange($_GET['start_date'] ?? '', $_GET['end_date'] ?? '');
$lines = (new ReportController())->salesLines($start, $end);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . hm_slug(HM_SITE_NAME) . '-sales-' . $start . '-to-' . $end . '.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
// The byte-order mark makes Excel read the cedi sign and accents correctly.
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['Date', 'Type', 'Number', 'Customer', 'Details', 'Goods (GHS)', 'Delivery (GHS)', 'Amount paid (GHS)', 'Paid by', 'Reference']);

$total = 0.0;
foreach ($lines as $line) {
    $total += (float) $line['amount'];
    $row = [
        $line['date'], $line['type'], $line['number'], $line['customer'], $line['detail'],
        $line['goods'] !== null ? number_format((float) $line['goods'], 2, '.', '') : '',
        $line['delivery'] !== null ? number_format((float) $line['delivery'], 2, '.', '') : '',
        number_format((float) $line['amount'], 2, '.', ''),
        str_replace('_', ' ', (string) $line['method']), $line['reference'],
    ];
    // A cell starting with = + - @ could run as a formula in Excel; prefix it with an apostrophe.
    $row = array_map(function ($cell) {
        $cell = (string) $cell;
        return preg_match('/^[=+\-@]/', $cell) ? "'" . $cell : $cell;
    }, $row);
    fputcsv($out, $row);
}

fputcsv($out, []);
fputcsv($out, ['', '', '', '', 'Total received', '', '', number_format($total, 2, '.', '')]);
fclose($out);
