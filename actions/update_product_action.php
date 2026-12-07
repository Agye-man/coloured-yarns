<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once __DIR__ . '/../core/upload.php';
require_once __DIR__ . '/product_form_input.php';
require_once APP_ROOT . '/controllers/ProductController.php';

require_post();
verify_csrf();

$ctrl = new ProductController();
$productId = int_param($_POST, 'product_id');
$existing = $productId ? $ctrl->getProductById($productId) : null;
if ($existing === null) {
    flash('error', 'Product not found.');
    redirect('views/admin/products.php');
}

$data = read_product_form();
$fromCats = ($_POST['from'] ?? '') === 'categories';
$back = 'views/admin/product.php?edit_id=' . $productId;
$fail = function (string $message) use ($data, $back, $fromCats): void {
    keep_old(array_merge($data, ['from' => $fromCats ? 'categories' : '', 'price' => (string) $data['price'], 'old_price' => (string) $data['old_price'], 'stock' => (string) $data['stock'], 'cat' => (string) $data['cat']]));
    flash('error', $message);
    redirect($back);
};

if ($error = $ctrl->validateProduct($data)) {
    $fail($error);
}

// A new image replaces the old one; otherwise the saved file name is kept.
$main = save_uploaded_image('main_image', 'products');
if (!$main['ok']) {
    $fail($main['error']);
}
$hover = save_uploaded_image('hover_image', 'products');
if (!$hover['ok']) {
    delete_uploaded_image($main['file'], 'products');
    $fail($hover['error']);
}

$data['image'] = $main['file'] ?? $existing['product_image'];
$data['hover_image'] = $hover['file'] ?? $existing['product_hover_image'];
$ctrl->updateProduct($productId, $data);

if ($main['file'] !== null) {
    delete_uploaded_image($existing['product_image'], 'products');
}
if ($hover['file'] !== null) {
    delete_uploaded_image($existing['product_hover_image'], 'products');
}

clear_old();
flash('success', '"' . $data['title'] . '" was updated.');
redirect($fromCats ? 'views/admin/categories.php?open=' . $data['cat'] . '#product-' . $productId : 'views/admin/products.php');
