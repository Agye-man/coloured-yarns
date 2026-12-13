<?php
/** "Pay now" on an unpaid order (payment was cancelled or failed): open a fresh Paystack page. */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/PaystackController.php';
require_once APP_ROOT . '/controllers/OrderController.php';

require_post();
verify_csrf();

$ref = post_str('order_ref', 20);
$order = (new OrderController())->getOrderByRef($ref);
if ($order === null || !OrderController::canAccess($order) || !PaystackController::enabled()) {
    redirect(is_logged_in() ? 'views/account/my_account.php?tab=orders' : 'index.php');
}
$start = (new PaystackController())->paymentUrl($order);
if (!$start['success']) {
    flash('error', $start['error'], 'osPay');
    redirect('views/order_success.php?ref=' . urlencode($ref));
}
header('Location: ' . $start['url']);
exit;
