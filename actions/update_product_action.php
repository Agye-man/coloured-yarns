<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once __DIR__ . '/../core/upload.php';
require_once __DIR__ . '/product_form_input.php';
require_once APP_ROOT . '/controllers/ProductController.php';
require_once APP_ROOT . '/controllers/NotificationsController.php';

require_post();
reject_oversized_upload();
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
$fail = function (string $message, string $field = 'adminProductForm') use ($data, $back, $fromCats): void {
    keep_old(array_merge($data, ['from' => $fromCats ? 'categories' : '', 'price' => (string) $data['price'], 'old_price' => (string) $data['old_price'], 'stock' => (string) $data['stock'], 'cat' => (string) $data['cat']]));
    flash('error', $message, $field);
    redirect($back);
};

if ($error = $ctrl->validateProduct($data)) {
    $fail($error['error'], $error['field']);
}

// A new image replaces the old one; otherwise the saved file name is kept.
$main = save_uploaded_image('main_image', 'products');
if (!$main['ok']) {
    $fail($main['error'], 'mainImageInput');
}
$hover = save_uploaded_image('hover_image', 'products');
if (!$hover['ok']) {
    delete_uploaded_image($main['file'], 'products');
    $fail($hover['error'], 'hoverImageInput');
}

// Extra photos: the ticked ones are removed, new ones are added after the rest (up to the limit).
$removeIds = array_values(array_filter(array_map('intval', (array) ($_POST['remove_images'] ?? []))));
$keeping = count(array_filter($existing['gallery'], fn ($img) => !in_array((int) $img['image_id'], $removeIds, true)));
$extras = save_uploaded_images('extra_images', 'products', max(0, ProductController::MAX_EXTRA_IMAGES - $keeping));
if (!$extras['ok']) {
    delete_uploaded_image($main['file'], 'products');
    delete_uploaded_image($hover['file'], 'products');
    $fail($extras['error'], 'extraImagesInput');
}

$data['image'] = $main['file'] ?? $existing['product_image'];
$data['hover_image'] = $hover['file'] ?? $existing['product_hover_image'];
$ctrl->updateProduct($productId, $data);
foreach ($ctrl->removeGalleryImages($productId, $removeIds) as $file) {
    delete_uploaded_image($file, 'products');
}
$ctrl->addGalleryImages($productId, $extras['files']);

if ($main['file'] !== null) {
    delete_uploaded_image($existing['product_image'], 'products');
}
if ($hover['file'] !== null) {
    delete_uploaded_image($existing['product_hover_image'], 'products');
}

clear_old();
$alerted = (int) $data['stock'] > 0 ? NotificationsController::sendBackInStock($productId) : 0;
flash('success', '"' . $data['title'] . '" was updated.' . ($alerted ? ' ' . $alerted . ' waiting customer' . ($alerted === 1 ? ' was' : 's were') . ' emailed that it\'s back.' : ''));
redirect($fromCats ? 'views/admin/categories.php?open=' . $data['cat'] . '#product-' . $productId : 'views/admin/products.php');
