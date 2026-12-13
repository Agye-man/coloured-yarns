<?php
/**
 * Custom orders, customer side. Posts an "op":
 *   request - send a new request from views/custom_order.php
 *   cancel  - withdraw a request that hasn't been ordered yet (My Account > Custom Orders)
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/CustomOrderController.php';
require_once APP_ROOT . '/controllers/EmailController.php';

require_customer();
require_post();
verify_csrf();

$ctrl = new CustomOrderController();
$customerId = (int) current_customer_id();
$op = (string) ($_POST['op'] ?? '');

if ($op === 'cancel') {
    $ok = $ctrl->cancelRequest(int_param($_POST, 'request_id'), $customerId);
    // Cancelled: the request shows as cancelled in the list, so only a problem needs saying.
    if (!$ok) {
        flash('error', 'That request can no longer be cancelled.', 'custom');
    }
    redirect('views/account/my_account.php?tab=custom');
}

if ($op !== 'request') {
    redirect('index.php');
}

$productId = int_param($_POST, 'product_id');
$input = [
    'colour'    => post_str('colour', 50),
    'size_mode' => post_str('size_mode', 10),
    'size'      => post_str('size', 20),
    'bust'      => post_str('bust', 10),
    'waist'     => post_str('waist', 10),
    'hips'      => post_str('hips', 10),
    'length'    => post_str('length', 10),
    'qty'       => post_str('qty', 3),
    'notes'     => post_str('notes', 500),
];
$result = $ctrl->submitRequest($productId, $input, $customerId);

if (!$result['success']) {
    keep_old($input);
    flash('error', $result['error'], $result['field'] ?? 'customOrderForm');
    redirect('views/custom_order.php?product=' . $productId);
}

clear_old();
EmailController::ownerNewCustomRequest((int) $result['request_id']);   // alert to the shop's inbox

if ($result['auto']) {
    // Priced from the set extras: straight on to pay. It also waits in My Account if they'd rather pay later.
    flash('success', 'Your price is ' . money($result['unit']) . ' per piece, ready in ' . $result['lead']
        . ' once paid. Not ready to pay? It\'s saved in My Account > Custom Orders.', 'checkoutForm');
    redirect('views/checkout.php?custom=' . (int) $result['request_id']);
}

EmailController::customRequestReceived((int) $result['request_id']);   // "we've got it" to the customer
flash('success', 'Request sent. We\'ll reply here with a price and ready-by date.', 'custom');
redirect('views/account/my_account.php?tab=custom');
