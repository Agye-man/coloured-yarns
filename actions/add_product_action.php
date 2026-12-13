<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once __DIR__ . '/../core/upload.php';
require_once __DIR__ . '/product_form_input.php';
require_once APP_ROOT . '/controllers/ProductController.php';

require_post();
reject_oversized_upload();
verify_csrf();

$ctrl = new ProductController();
$data = read_product_form();

$fromCats = ($_POST['from'] ?? '') === 'categories';
$fail = function (string $message, string $field = 'adminProductForm') use ($data, $fromCats): void {
    keep_old(array_merge($data, ['from' => $fromCats ? 'categories' : '', 'price' => (string) $data['price'], 'old_price' => (string) $data['old_price'], 'stock' => (string) $data['stock'], 'cat' => (string) $data['cat']]));
    flash('error', $message, $field);
    redirect('views/admin/product.php');
};

if ($error = $ctrl->validateProduct($data)) {
    $fail($error['error'], $error['field']);
}

$main = save_uploaded_image('main_image', 'products');
if (!$main['ok']) {
    $fail($main['error'], 'mainImageInput');
}
if ($main['file'] === null) {
    $fail('Please choose a main image for the product.', 'mainImageInput');
}
$hover = save_uploaded_image('hover_image', 'products');
if (!$hover['ok']) {
    delete_uploaded_image($main['file'], 'products');
    $fail($hover['error'], 'hoverImageInput');
}

$extras = save_uploaded_images('extra_images', 'products', ProductController::MAX_EXTRA_IMAGES);
if (!$extras['ok']) {
    delete_uploaded_image($main['file'], 'products');
    delete_uploaded_image($hover['file'], 'products');
    $fail($extras['error'], 'extraImagesInput');
}

$data['image'] = $main['file'];
$data['hover_image'] = $hover['file'];
$newId = $ctrl->addProduct($data);
$ctrl->addGalleryImages($newId, $extras['files']);

clear_old();
flash('success', '"' . $data['title'] . '" was added to the catalog.');
redirect($fromCats ? 'views/admin/categories.php?open=' . $data['cat'] . '#product-' . $newId : 'views/admin/products.php');
