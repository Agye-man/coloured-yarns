<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/upload.php';
require_once APP_ROOT . '/controllers/CustomerController.php';

require_post();
require_login();
verify_csrf();

$customerId = (int) current_customer_id();
$ctrl = new CustomerController();

$result = $ctrl->updateProfile($customerId, [
    'first_name' => post_str('first_name', 50),
    'last_name'  => post_str('last_name', 50),
    'phone'      => post_str('phone', 20),
    'region'     => post_str('region', 50),
    'address'    => post_str('address', 255),
]);
if (!$result['success']) {
    flash('error', $result['error'], $result['field'] ?? 'profileForm');
    redirect('views/account/my_account.php');
}
$_SESSION['customer_name'] = $result['name'];

// Optional new profile photo.
$upload = save_uploaded_image('avatar', 'customers');
if (!$upload['ok']) {
    flash('error', 'Your details were saved, but the photo was not: ' . $upload['error'], 'avatarFileInput');
    redirect('views/account/my_account.php');
}
if ($upload['file'] !== null) {
    $old = $ctrl->getCustomer($customerId)['customer_image'] ?? null;
    $ctrl->updateImage($customerId, $upload['file']);
    delete_uploaded_image($old, 'customers');
}

flash('success', 'Account details updated.', 'profileForm');
redirect('views/account/my_account.php');
