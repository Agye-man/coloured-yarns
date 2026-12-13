<?php
/**
 * Add / remove a product from the wishlist (toggle).
 * The heart buttons send this in the background (header "Accept: application/json") and get JSON back,
 * so the page doesn't reload. Without JavaScript it is a normal form post that redirects back.
 * Signed-in customers only: guests are sent to sign in first.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/CartController.php';

$wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
$reply = function (bool $ok, string $type, string $message, array $extra = []) use ($wantsJson): void {
    if ($wantsJson) {
        http_response_code($ok ? 200 : 400);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => $ok, 'type' => $type, 'message' => $message] + $extra);
        exit;
    }
    flash($type, $message);
    redirect_back('views/all_products.php');
};

if ($wantsJson) {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $reply(false, 'error', 'Please try again.');
    }
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf_token'] ?? ''))) {
        $reply(false, 'error', 'Your session expired. Please refresh the page and try again.');
    }
} else {
    require_post();
    verify_csrf();
}

$cart = new CartController();
$productId = int_param($_POST, 'product_id');

// The wishlist is for signed-in customers. A guest is sent to the "Save to wishlist" page
// (create an account or log in); the product is saved for them once they do, and they come
// back to the page they were on.
if (!is_logged_in()) {
    remember_wishlist_intent($productId);
    if ($wantsJson) {
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['ok' => false, 'login' => true, 'url' => url('views/wishlist.php'), 'type' => 'info', 'message' => 'Create an account or log in to save pieces to your wishlist.']);
        exit;
    }
    redirect('views/wishlist.php');
}
$added = $productId ? $cart->toggleWishlist($productId, current_customer_id(), shopper_key()) : null;

if ($added === null) {
    $reply(false, 'error', 'That product could not be found.');
}
$count = count($cart->getWishlistIds(current_customer_id(), shopper_key()));
$reply(true, $added ? 'success' : 'info', $added ? 'Added to your wishlist.' : 'Removed from your wishlist.', [
    'added' => $added,
    'count' => $count,
]);
