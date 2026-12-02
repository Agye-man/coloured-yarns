<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/CustomerController.php';
require_once APP_ROOT . '/controllers/CartController.php';

require_post();
verify_csrf();

$data = [
    'first_name'       => post_str('first_name', 50),
    'last_name'        => post_str('last_name', 50),
    'email'            => strtolower(post_str('email', 150)),
    'phone_prefix'     => post_str('phone_prefix', 5),
    'phone'            => post_str('phone', 20),
    'password'         => (string) ($_POST['password'] ?? ''),
    'confirm_password' => (string) ($_POST['confirm_password'] ?? ''),
];

$result = (new CustomerController())->register($data);

if (!$result['success']) {
    keep_old(array_diff_key($data, ['password' => 1, 'confirm_password' => 1]));
    flash('error', $result['error']);
    redirect('views/register.php');
}

$customer = $result['customer'];
session_regenerate_id(true);
$_SESSION['customer_id'] = (int) $customer['customer_id'];
$_SESSION['customer_name'] = $customer['customer_name'];
$_SESSION['customer_email'] = $customer['customer_email'];
$_SESSION['user_role'] = (int) $customer['user_role'];

(new CartController())->mergeGuestData((int) $customer['customer_id'], get_ip());
clear_old();

flash('success', 'Account created. Welcome, ' . $data['first_name'] . '!');
redirect(after_auth_url());
