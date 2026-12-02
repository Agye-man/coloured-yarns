<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/OrderController.php';

require_post();
verify_csrf();

$orderId = int_param($_POST, 'order_id');
$status = post_str('status', 20);

$result = (new OrderController())->changeStatus($orderId, $status);
if ($result['success']) {
    flash('success', 'Order #' . $result['order_ref'] . ' is now ' . $status . '.');
} else {
    flash('error', $result['error']);
}
redirect('views/admin/order.php?id=' . $orderId);
