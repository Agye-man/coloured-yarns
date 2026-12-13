<?php
/**
 * CSV download of the stock sheet (Admin > Products > Stock): every product's stock per size,
 * grouped by category, with category and overall totals. Read-only, admins only.
 */
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once APP_ROOT . '/core/csv.php';
require_once APP_ROOT . '/controllers/ProductController.php';

[$fileName, $header, $rows] = (new ProductController())->stockSheetCsv();
send_csv($fileName, $header, $rows);
