<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/CartController.php';

require_post();
verify_csrf();

$productId = int_param($_POST, 'product_id');
$added = $productId ? (new CartController())->toggleWishlist($productId, current_customer_id(), get_ip()) : null;

if ($added === true) {
    flash('success', 'Added to your wishlist.');
} elseif ($added === false) {
    flash('info', 'Removed from your wishlist.');
} else {
    flash('error', 'That product could not be found.');
}
redirect_back('views/all_products.php');
