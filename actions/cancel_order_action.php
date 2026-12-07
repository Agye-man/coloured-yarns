<?php
/**
 * The customer cancels their own order (button on views/order_success.php).
 * Allowed until the order is dispatched. The same people who may view the order may cancel it:
 * the shopper who placed it (same session) or the signed-in account owner.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/OrderController.php';

require_post();
verify_csrf();

$orderCtrl = new OrderController();
$ref = post_str('ref', 20);
$order = $ref !== '' ? $orderCtrl->getOrderByRef($ref) : null;
$isOwner = $order !== null && (
    ($_SESSION['last_order_ref'] ?? '') === $order['order_ref']
    || (is_logged_in() && (int) $order['customer_id'] === current_customer_id())
);
if (!$isOwner) {
    flash('error', 'Order not found.');
    redirect('index.php');
}

$result = $orderCtrl->cancelByCustomer($order);
if ($result['success']) {
    flash('success', 'Order #' . $order['order_ref'] . ' is cancelled.' . ($order['order_status'] === 'confirmed' ? ' We will refund your payment.' : ''));
} else {
    flash('error', $result['error']);
}
redirect('views/order_success.php?ref=' . urlencode($order['order_ref']));
