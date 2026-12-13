<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/CartController.php';

require_post();
verify_csrf();

$cartId = int_param($_POST, 'cart_id');
$delta = (int) ($_POST['delta'] ?? 0);

if ($cartId > 0 && in_array($delta, [-1, 1], true)) {
    $result = (new CartController())->changeQty($cartId, $delta, current_customer_id(), shopper_key());
    if ($result['message'] !== '') {
        flash($result['type'], $result['message'], 'bag');
    }
}
redirect_back('views/all_products.php', 'cart=open');
