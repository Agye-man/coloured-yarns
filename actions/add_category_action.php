<?php
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/ProductController.php';

require_post();
verify_csrf();

$ctrl = new ProductController();
$name = $ctrl->cleanCategoryName((string) ($_POST['cat_name'] ?? ''));

if ($error = $ctrl->validateCategory($name)) {
    keep_old(['cat_name' => $name]);
    flash('error', $error, 'catNameInput');
    redirect('views/admin/categories.php');
}

$ctrl->addCategory($name);
flash('success', 'Category "' . $name . '" was added.');
redirect('views/admin/categories.php');
