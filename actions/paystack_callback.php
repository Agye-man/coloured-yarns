<?php
/**
 * Paystack sends the customer back here after the payment page (?reference=...).
 * We check the payment with Paystack ourselves before marking the order paid.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/PaystackController.php';

$reference = (string) ($_GET['reference'] ?? $_GET['trxref'] ?? '');
if (!PaystackController::enabled() || $reference === '') {
    redirect('index.php');
}
$result = (new PaystackController())->confirm($reference);
if (empty($result['order_ref'])) {
    flash('error', $result['error']);
    redirect('index.php');
}
$_SESSION['last_order_ref'] = $result['order_ref'];
if (!$result['success']) {
    flash('error', $result['error'], 'osPay');
    redirect('views/order_success.php?ref=' . urlencode($result['order_ref']));
}
redirect('views/order_success.php?ref=' . urlencode($result['order_ref']) . '&placed=1');
