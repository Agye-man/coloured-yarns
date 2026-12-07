<?php
/**
 * CSV download for Admin > Reports: ?type=orders|lines|products plus the page's period
 * (period=30d, or period=custom&from=YYYY-MM-DD&to=YYYY-MM-DD). Read-only, admins only.
 */
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/ReportsController.php';

$w = ReportsController::readPeriod($_GET);
$csv = (new ReportsController())->export((string) ($_GET['type'] ?? ''), $w);
if ($csv === null || $w['error'] !== null) {
    flash('error', $w['error'] ?? 'Unknown report.');
    redirect('views/admin/reports.php?' . ReportsController::periodQuery($w));
}
[$fileName, $header, $rows] = $csv;

/**
 * A cell that starts with = + - @ (or a tab / return) would run as a formula when the file is opened
 * in Excel or Sheets, so text cells like that get a leading apostrophe. Numbers are left alone.
 */
$safe = function ($cell) {
    if (is_int($cell) || is_float($cell) || (is_string($cell) && preg_match('/^\d+(\.\d+)?$/', $cell))) {
        return $cell;
    }
    $cell = (string) $cell;
    return preg_match('/^[=+\-@\t\r]/', $cell) ? "'" . $cell : $cell;
};

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // so Excel reads accents and the ₵ / – characters correctly
fputcsv($out, $header);
foreach ($rows as $row) {
    fputcsv($out, array_map($safe, $row));
}
fclose($out);
exit;
