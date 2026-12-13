<?php
/**
 * "Email me when it's back" on a sold-out product (views/single_product.php).
 * The page sends it in the background (Accept: application/json) and gets JSON back;
 * without JavaScript it is a normal form post with a redirect.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/NotificationsController.php';

require_post();
$wantsJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
$productId = int_param($_POST, 'product_id');

$sent = (string) ($_POST['csrf_token'] ?? '');
if ($sent === '' || !hash_equals(csrf_token(), $sent)) {
    $result = ['success' => false, 'error' => 'Your session expired. Please refresh the page and try again.'];
} else {
    $result = NotificationsController::subscribe($productId, post_str('email', 150));
}

if ($wantsJson) {
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($result);
    exit;
}
if (!$result['success']) {
    flash('error', $result['error'], 'notifyForm');
}
redirect('views/single_product.php?id=' . $productId);
