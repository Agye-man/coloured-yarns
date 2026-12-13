<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/CartController.php';

require_post();
verify_csrf();

$cartId = int_param($_POST, 'cart_id');

// "Move to wishlist" from the remove dialog in the bag.
if (post_str('move', 10) === 'wishlist' && $cartId > 0 && is_logged_in()) {
    $moved = (new CartController())->moveToWishlist($cartId, current_customer_id(), shopper_key());
    flash($moved !== null ? 'success' : 'error', $moved !== null ? $moved . ' moved to your wishlist.' : 'That item could not be moved.', 'bag');
    redirect_back('views/all_products.php', 'cart=open');
}

// No message: the piece (or box) is simply gone from the bag.
if ($cartId > 0) {
    (new CartController())->removeFromCart($cartId, current_customer_id(), shopper_key());
}
if (post_str('from', 10) === 'gifts') {
    redirect('views/account/my_account.php?tab=gifts'); // removed from "My gift boxes"
}
redirect_back('views/all_products.php', 'cart=open');
