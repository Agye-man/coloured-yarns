<?php
/**
 * CSV download for Admin > Reports: ?type=orders|lines|products plus the page's period
 * (period=30d, or period=custom&from=YYYY-MM-DD&to=YYYY-MM-DD). Read-only, admins only.
 */
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once APP_ROOT . '/core/csv.php';
require_once APP_ROOT . '/controllers/ReportsController.php';

$w = ReportsController::readPeriod($_GET);
$csv = (new ReportsController())->export((string) ($_GET['type'] ?? ''), $w);
if ($csv === null || $w['error'] !== null) {
    flash('error', $w['error'] ?? 'Unknown report.');
    redirect('views/admin/reports.php?' . ReportsController::periodQuery($w));
}
[$fileName, $header, $rows] = $csv;
send_csv($fileName, $header, $rows);
