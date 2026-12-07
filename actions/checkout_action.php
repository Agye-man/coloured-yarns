<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/OrderController.php';

require_customer();
require_post();
verify_csrf();

$data = [
    'name'           => post_str('name', 100),
    'phone'          => post_str('phone', 20),
    'region'         => post_str('region', 50),
    'address'        => post_str('address', 255),
    'notes'          => post_str('notes', 255),
    'payment_method' => post_str('payment_method', 10),
    'momo_provider'  => post_str('momo_provider', 30),
    'momo_number'    => post_str('momo_number', 20),
];

$boxId = int_param($_POST, 'box_id');
$customId = int_param($_POST, 'custom_id');
$result = (new OrderController())->placeOrder($data, current_customer_id(), get_ip(), $boxId, $customId);

if (!$result['success']) {
    keep_old($data);
    flash('error', $result['error']);
    redirect('views/checkout.php' . ($customId > 0 ? '?custom=' . $customId : ($boxId > 0 ? '?box=' . $boxId : '')));
}

clear_old();
$_SESSION['last_order_ref'] = $result['order_ref'];
redirect('views/order_success.php?ref=' . urlencode($result['order_ref']) . '&placed=1');
