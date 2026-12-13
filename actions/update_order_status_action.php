<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/OrderController.php';
require_once APP_ROOT . '/controllers/EmailController.php';

require_post();
verify_csrf();

$orderId = int_param($_POST, 'order_id');
$status = post_str('status', 20);

$result = (new OrderController())->changeStatus($orderId, $status);
if ($result['success']) {
    EmailController::orderStatus($orderId, $status);   // tell the customer by email
    flash('success', 'Order #' . $result['order_ref'] . ' is now ' . $status . '. The customer has been emailed.', 'orderNext');
} else {
    flash('error', $result['error'], 'orderNext');
}
// Buttons on a custom order's page come back to that page.
$customBack = int_param($_POST, 'back_custom');
redirect($customBack > 0 ? 'views/admin/custom_order.php?id=' . $customBack : 'views/admin/order.php?id=' . $orderId);
