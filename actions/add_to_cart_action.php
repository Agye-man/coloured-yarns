<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/CartController.php';

require_post();
verify_csrf();

$productId = int_param($_POST, 'product_id');
$colorId = int_param($_POST, 'color_id');
$qty = int_param($_POST, 'qty') ?: 1;
$size = post_str('size', 20);

if ($productId === 0) {
    flash('error', 'Please choose a product.', 'purchaseForm');
    redirect_back('views/all_products.php');
}

$result = (new CartController())->addToCart($productId, $size, $colorId, min($qty, 99), current_customer_id(), shopper_key());
// A plain add needs no toast: the open drawer already shows the new piece.
if ($result['type'] !== 'success') {
    // Added (but fewer than asked): say so in the bag that opens. Not added: say so by the Add button.
    flash($result['type'], $result['message'], $result['success'] ? 'bag' : 'purchaseForm');
}

// Re-open the cart drawer on the page the shopper came from.
redirect_back('views/all_products.php', $result['success'] ? 'cart=open' : '');
