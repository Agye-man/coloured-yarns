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
    redirect('views/admin/categories.php');
}

$name = $ctrl->cleanCategoryName((string) ($_POST['cat_name'] ?? ''));

if ($error = $ctrl->validateCategory($name, $catId)) {
    keep_old(['cat_name' => $name]);
    flash('error', $error, 'catNameInput');
    redirect('views/admin/categories.php?edit_id=' . $catId);
}

$ctrl->updateCategory($catId, $name);
flash('success', $name === $category['cat_name']
    ? 'No changes to "' . $name . '".'
    : '"' . $category['cat_name'] . '" was renamed to "' . $name . '".');
redirect('views/admin/categories.php');
