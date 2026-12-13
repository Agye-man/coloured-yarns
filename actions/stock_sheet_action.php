<?php
/**
 * Save the stock sheet (Admin > Products > Stock). Each cell is stock[product][size][shown] = new count,
 * where "shown" is the number the page showed; only changed cells are saved. (The page only sends
 * the cells that changed, which keeps big catalogues under PHP's max_input_vars.)
 */
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/ProductController.php';
require_once APP_ROOT . '/controllers/NotificationsController.php';

require_post();
verify_csrf();

$new = [];
$was = [];
foreach ((is_array($_POST['stock'] ?? null) ? $_POST['stock'] : []) as $pid => $sizes) {
    foreach (is_array($sizes) ? $sizes : [] as $size => $cell) {
        if (is_array($cell) && count($cell) === 1) {
            $was[$pid][$size] = (string) array_key_first($cell);
            $new[$pid][$size] = (string) reset($cell);
        }
    }
}
$result = (new ProductController())->saveStockSheet($new, $was);

if ($result['error'] !== null) {
    flash('error', $result['error'] . ' Nothing was saved.', 'stockSheetForm');
    redirect('views/admin/stock.php');
}
if ($result['cells'] === 0) {
    flash('info', 'No changes to save.', 'stockSheetForm');
    redirect('views/admin/stock.php');
}

// Pieces that were sold out and now have stock: email anyone waiting for them.
$alerted = 0;
foreach ($result['restocked'] as $productId) {
    $alerted += NotificationsController::sendBackInStock($productId);
}

$message = 'Stock saved: ' . $result['cells'] . ' size' . ($result['cells'] === 1 ? '' : 's') . ' across '
    . $result['products'] . ' product' . ($result['products'] === 1 ? '' : 's') . '.';
if ($alerted > 0) {
    $message .= ' ' . $alerted . ' waiting customer' . ($alerted === 1 ? ' was' : 's were') . ' emailed that it\'s back.';
}
flash('success', $message, 'stockSheetForm');
redirect('views/admin/stock.php');
