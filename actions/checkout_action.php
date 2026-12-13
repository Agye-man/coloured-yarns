<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/OrderController.php';
require_once APP_ROOT . '/controllers/EmailController.php';
require_once APP_ROOT . '/controllers/PaystackController.php';

require_post();
verify_csrf();
stop_admin_checkout();
$customId = int_param($_POST, 'custom_id');
if ($customId > 0) {
    require_customer();   // a custom order quote belongs to an account
}

$data = [
    'name'           => post_str('name', 100),
    'phone'          => post_str('phone', 20),
    'email'          => is_logged_in() ? '' : post_str('email', 100),
    'fulfilment'     => post_str('fulfilment', 10) === 'pickup' ? 'pickup' : 'delivery',
    'region'         => post_str('region', 50),
    'address'        => post_str('address', 255),
    'notes'          => post_str('notes', 255),
    'payment_method' => post_str('payment_method', 10),
    'momo_provider'  => post_str('momo_provider', 30),
    'momo_number'    => post_str('momo_number', 20),
];

$boxId = int_param($_POST, 'box_id');
$result = (new OrderController())->placeOrder($data, current_customer_id(), shopper_key(), $boxId, $customId);

if (!$result['success']) {
    keep_old($data);
    flash('error', $result['error'], $result['field'] ?? 'checkoutForm');
    redirect('views/checkout.php' . ($customId > 0 ? '?custom=' . $customId : ($boxId > 0 ? '?box=' . $boxId : '')));
}

clear_old();
$_SESSION['last_order_ref'] = $result['order_ref'];

// Online payment: off to Paystack's secure page. The receipt email goes out once the payment is confirmed.
if (PaystackController::enabled()) {
    $order = (new OrderController())->getOrderByRef($result['order_ref']);
    $start = (new PaystackController())->paymentUrl($order);
    if ($start['success']) {
        header('Location: ' . $start['url']);
        exit;
    }
    flash('error', $start['error'], 'osPay');
    redirect('views/order_success.php?ref=' . urlencode($result['order_ref']));
}

EmailController::orderPlaced($result['order_ref']);
EmailController::ownerNewOrder($result['order_ref']);   // alert to the shop's inbox
redirect('views/order_success.php?ref=' . urlencode($result['order_ref']) . '&placed=1');
