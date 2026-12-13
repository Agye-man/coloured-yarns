<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/CustomerController.php';
require_once APP_ROOT . '/controllers/CartController.php';

require_post();
verify_csrf();

$email = strtolower(post_str('email', 150));
$password = (string) ($_POST['password'] ?? '');

$result = (new CustomerController())->login($email, $password);

if (!$result['success']) {
    keep_old(['email' => $email]);
    flash('error', $result['error'], $result['field'] ?? 'loginForm');
    redirect('views/login.php');
}

$customer = $result['customer'];
session_regenerate_id(true);
$_SESSION['customer_id'] = (int) $customer['customer_id'];
$_SESSION['customer_name'] = $customer['customer_name'];
$_SESSION['customer_email'] = $customer['customer_email'];
$_SESSION['user_role'] = (int) $customer['user_role'];

// Anything the shopper added as a guest moves onto their account.
(new CartController())->mergeGuestData((int) $customer['customer_id'], shopper_key());
clear_old();

// No "welcome back" message: the account icon in the header already shows they are signed in.
redirect(after_auth_url());
