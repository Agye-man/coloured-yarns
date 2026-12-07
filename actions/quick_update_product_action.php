<?php
/**
 * Quick edit of one product from Admin > Categories: price, "was" price, stock and category.
 * The page saves it in the background (Accept: application/json) and gets JSON back;
 * without JavaScript it is a normal form post that flashes a message and returns to the page.
 */
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/ProductController.php';

$wantsJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
$reply = function (bool $ok, string $message, array $extra = [], string $back = 'views/admin/categories.php') use ($wantsJson): void {
    if ($wantsJson) {
        header('Content-Type: application/json');
        if (!$ok) {
            http_response_code(422);
        }
        echo json_encode(['ok' => $ok, 'type' => $ok ? 'success' : 'error', 'message' => $message] + $extra);
        exit;
    }
    flash($ok ? 'success' : 'error', $message);
    redirect($back);
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/admin/categories.php');
}
if (!hash_equals(csrf_token(), (string) ($_POST['csrf_token'] ?? ''))) {
    $reply(false, 'Your session expired. Please refresh the page and try again.');
}

$ctrl = new ProductController();
$productId = int_param($_POST, 'product_id');
$product = $productId ? $ctrl->getProductById($productId) : null;
if ($product === null) {
    $reply(false, 'Product not found.');
}

$price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
$oldRaw = trim((string) ($_POST['old_price'] ?? ''));
$old = $oldRaw === '' ? null : filter_var($oldRaw, FILTER_VALIDATE_FLOAT);
$stock = filter_var($_POST['stock'] ?? '', FILTER_VALIDATE_INT);
$data = [
    'cat'       => int_param($_POST, 'cat'),
    'price'     => $price === false ? null : round($price, 2),
    'old_price' => $old === null || $old === false || $old <= 0 ? null : round($old, 2),
    'stock'     => $stock === false ? null : $stock,
];
$oldCat = (int) $product['product_cat'];
$back = 'views/admin/categories.php?open=' . $oldCat . '#cat-' . $oldCat;

if ($error = $ctrl->quickUpdate($productId, $data)) {
    $reply(false, '"' . $product['product_title'] . '": ' . $error, [], $back);
}

$moved = $data['cat'] !== $oldCat;
$message = '"' . $product['product_title'] . '" was updated.';
if ($moved) {
    $newCat = $ctrl->getCategoryById($data['cat']);
    $message = '"' . $product['product_title'] . '" moved to ' . $newCat['cat_name'] . '.';
    $back = 'views/admin/categories.php?open=' . $data['cat'] . '#product-' . $productId;
}
$reply(true, $message, [
    'moved'     => $moved,
    'reload'    => url($back),
    'price'     => money($data['price']),
    'old_price' => $data['old_price'] === null ? '' : money($data['old_price']),
    'stock'     => $data['stock'],
    'low'       => $data['stock'] < LOW_STOCK_LIMIT,
], $back);
