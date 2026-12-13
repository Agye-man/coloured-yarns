<?php
/**
 * Sign up, step 2: check the emailed code (or send a new one). The right code creates the account,
 * then the shopper signs in on the login page with the email filled in.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/SignupController.php';

require_post();
verify_csrf();

$signup = new SignupController();

if (($_POST['do'] ?? '') === 'resend') {
    $result = $signup->resend();
    flash($result['success'] ? 'success' : 'error', $result['success'] ? 'We sent you a new code.' : $result['error'], 'signupCode');
    redirect(SignupController::pending() ? 'views/register_verify.php' : 'views/register.php');
}

$digits = is_array($_POST['digits'] ?? null) ? implode('', array_map('strval', array_slice($_POST['digits'], 0, 6))) : '';
$result = $signup->verify($digits !== '' ? $digits : post_str('code', 20));
if (!$result['success']) {
    flash('error', $result['error'], !empty($result['restart']) ? 'registerForm' : 'signupCode');
    redirect(!empty($result['restart']) ? 'views/register.php' : 'views/register_verify.php');
}

$customer = $result['customer'];
EmailController::welcome($customer);
keep_old(['email' => $customer['customer_email']]);

flash('success', 'Account created. Please sign in to continue.', 'loginForm');
redirect('views/login.php');
