<?php
/**
 * Background jobs: bag reminders and back-in-stock emails.
 *
 * Best: run it from cron every 30-60 minutes, e.g.
 *   30 * * * * php /home/kofi.agyeman/public_html/colouredyarns/jobs/run_jobs.php
 * Without cron the site runs the same jobs by itself (see NotificationsController::runIfDue).
 *
 * Command line only: opening this file in a browser does nothing.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
// core.php expects a web request; give it enough to work out paths.
$_SERVER['DOCUMENT_ROOT'] = $_SERVER['DOCUMENT_ROOT'] ?? '';
$_SERVER['SCRIPT_FILENAME'] = $root . '/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $root . '/core/core.php';
require_once APP_ROOT . '/controllers/NotificationsController.php';

$report = NotificationsController::runJobs();
echo date('Y-m-d H:i:s') . ' bag reminders: ' . $report['bag_reminders'] . ', back-in-stock emails: ' . $report['back_in_stock'] . PHP_EOL;
