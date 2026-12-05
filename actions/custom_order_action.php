<?php
/**
 * Custom orders, customer side. Posts an "op":
 *   request - send a new request from views/custom_order.php
 *   cancel  - withdraw a request that hasn't been ordered yet (My Account > Custom Orders)
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/CustomOrderController.php';

require_customer();
require_post();
verify_csrf();

$ctrl = new CustomOrderController();
$customerId = (int) current_customer_id();
$op = (string) ($_POST['op'] ?? '');

if ($op === 'cancel') {
    $ok = $ctrl->cancelRequest(int_param($_POST, 'request_id'), $customerId);
    flash($ok ? 'info' : 'error', $ok ? 'Your request was cancelled.' : 'That request can no longer be cancelled.');
    redirect('views/account/my_account.php?tab=custom');
}

if ($op !== 'request') {
    redirect('index.php');
}

$productId = int_param($_POST, 'product_id');
$input = [
    'fabric'    => post_str('fabric', 100),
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
    flash('error', $result['error']);
    redirect('views/custom_order.php?product=' . $productId);
}

clear_old();
flash('success', 'Request sent. We\'ll reply here with a price and ready-by date.');
redirect('views/account/my_account.php?tab=custom');
