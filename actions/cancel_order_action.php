<?php
/**
 * The customer cancels their own order (button on views/order_success.php).
 * Allowed until the order is dispatched. The same people who may view the order may cancel it:
 * the shopper who placed it (same session), the signed-in account owner, or a guest who opened
 * the private link from their order email (see OrderController::canAccess()).
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/OrderController.php';

require_post();
verify_csrf();

$orderCtrl = new OrderController();
$ref = post_str('ref', 20);
$order = $ref !== '' ? $orderCtrl->getOrderByRef($ref) : null;
if ($order === null || !OrderController::canAccess($order)) {
    flash('error', 'Order not found.');
    redirect('index.php');
}

$result = $orderCtrl->cancelByCustomer($order);
if ($result['success']) {
    require_once APP_ROOT . '/controllers/EmailController.php';
    EmailController::ownerOrderCancelled((int) $order['order_id']);   // tells the shop, with "refund due" if paid
    flash('success', 'Order #' . $order['order_ref'] . ' is cancelled.' . (($order['payment_status'] ?? '') === 'paid' ? ' We will refund your payment.' : ''));
} else {
    flash('error', $result['error'], 'osCancel');
}
redirect('views/order_success.php?ref=' . urlencode($order['order_ref']));
