<?php
/**
 * Refund a cancelled, paid order (admin order page and the custom order page). Posts an "op":
 *   paystack - ask Paystack to give the whole payment back to the card or MoMo wallet that paid
 *   manual   - the shop refunded another way (e.g. sent MoMo by hand): just record it
 * Either way the customer is emailed. Works the same for guest and member orders.
 */
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/OrderController.php';
require_once APP_ROOT . '/controllers/PaystackController.php';
require_once APP_ROOT . '/controllers/EmailController.php';

require_post();
verify_csrf();

$orderId = int_param($_POST, 'order_id');
$customBack = int_param($_POST, 'back_custom');
$back = $customBack > 0 ? 'views/admin/custom_order.php?id=' . $customBack : 'views/admin/order.php?id=' . $orderId;

$order = (new OrderController())->getOrderById($orderId);
if ($order === null || !OrderController::refundDue($order)) {
    flash('error', 'This order has nothing to refund. Only a cancelled order that was paid can be refunded, once.', 'orderNext');
    redirect($back);
}

if (post_str('op', 10) === 'manual') {
    (new OrderClass())->recordRefund($orderId, 'refunded', (float) $order['total'], 'manual');
    EmailController::refundIssued($orderId);
    flash('success', 'Marked as refunded (' . money($order['total']) . '). The customer has been emailed.', 'orderNext');
    redirect($back);
}

$result = (new PaystackController())->refund($order);
if (!$result['success']) {
    flash('error', $result['error'], 'orderNext');
    redirect($back);
}
EmailController::refundIssued($orderId);
flash('success', 'Refund of ' . money($order['total']) . ' sent to Paystack. It goes back to the customer\'s card or MoMo wallet; they have been emailed.', 'orderNext');
redirect($back);
