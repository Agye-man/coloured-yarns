<?php
/**
 * Sign up, step 1: check the form and email a 6-digit code. The account is made in signup_verify_action.php.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/SignupController.php';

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

$result = (new SignupController())->start($data);
keep_old(array_diff_key($data, ['password' => 1, 'confirm_password' => 1]));

if (!$result['success']) {
    flash('error', $result['error'], $result['field'] ?? 'registerForm');
    redirect('views/register.php');
}
redirect('views/register_verify.php');
