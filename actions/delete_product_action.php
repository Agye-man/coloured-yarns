<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once __DIR__ . '/../core/upload.php';
require_once APP_ROOT . '/controllers/ProductController.php';

require_post();
verify_csrf();

$ctrl = new ProductController();
$productId = int_param($_POST, 'product_id');
$product = $productId ? $ctrl->getProductById($productId) : null;

if ($product === null) {
    flash('error', 'Product not found.');
} else {
    // Past orders keep their own copy of the name, price and image name, so they still read correctly.
    $ctrl->deleteProduct($productId);
    flash('success', '"' . $product['product_title'] . '" was deleted.');
}
redirect('views/admin/products.php');
