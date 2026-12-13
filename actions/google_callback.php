<?php
/** Google sends the shopper back here after they pick their account. */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/GoogleAuthController.php';
require_once APP_ROOT . '/controllers/CustomerController.php';

if (!GoogleAuthController::enabled()) {
    redirect('views/login.php');
}
$result = (new GoogleAuthController())->finish($_GET);
if (!$result['success']) {
    flash('error', $result['error']);
    redirect('views/login.php');
}

$customer = $result['customer'];
CustomerController::startSession($customer);
if (!empty($result['isNew'])) {
    EmailController::welcome($customer);
}
clear_old();

$first = explode(' ', $customer['customer_name'])[0];
flash('success', !empty($result['isNew']) ? 'Account created. Welcome, ' . $first . '!' : 'Signed in. Welcome back, ' . $first . '!');
redirect(after_auth_url());
