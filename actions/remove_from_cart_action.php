<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/CartController.php';

require_post();
verify_csrf();

$cartId = int_param($_POST, 'cart_id');
$removed = $cartId > 0 ? (new CartController())->removeFromCart($cartId, current_customer_id(), get_ip()) : null;
if ($removed === 'box') {
    flash('info', 'Gift box removed from your bag.');
} elseif ($removed === 'item') {
    flash('info', 'Item removed from your bag.');
}
redirect_back('views/all_products.php', 'cart=open');
