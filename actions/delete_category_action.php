<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/ProductController.php';

require_post();
verify_csrf();

$ctrl = new ProductController();
$catId = int_param($_POST, 'cat_id');
$category = $catId ? $ctrl->getCategoryById($catId) : null;

if ($category === null) {
    flash('error', 'Category not found.');
} elseif ($error = $ctrl->deleteCategory($catId)) {
    flash('error', $error);
} else {
    flash('success', 'Category "' . $category['cat_name'] . '" was deleted.');
}
redirect('views/admin/categories.php');
