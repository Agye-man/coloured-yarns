<?php
/**
 * Sign up, step 2: check the emailed code (or send a new one). The right code creates the account and signs in.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/SignupController.php';

require_post();
verify_csrf();

$signup = new SignupController();

if (($_POST['do'] ?? '') === 'resend') {
    $result = $signup->resend();
    flash($result['success'] ? 'success' : 'error', $result['success'] ? 'We sent you a new code.' : $result['error']);
    redirect(SignupController::pending() ? 'views/register_verify.php' : 'views/register.php');
}

$digits = is_array($_POST['digits'] ?? null) ? implode('', array_map('strval', array_slice($_POST['digits'], 0, 6))) : '';
$result = $signup->verify($digits !== '' ? $digits : post_str('code', 20));
if (!$result['success']) {
    flash('error', $result['error']);
    redirect(!empty($result['restart']) ? 'views/register.php' : 'views/register_verify.php');
}

$customer = $result['customer'];
CustomerController::startSession($customer);
EmailController::welcome($customer);
clear_old();

flash('success', 'Account created. Welcome, ' . explode(' ', $customer['customer_name'])[0] . '!');
redirect(after_auth_url());
