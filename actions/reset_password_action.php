<?php
/**
 * Forgot password: save the new password from the emailed link.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/PasswordResetController.php';

require_post();
verify_csrf();

$token = (string) ($_POST['token'] ?? '');
$result = (new PasswordResetController())->reset(
    $token,
    (string) ($_POST['password'] ?? ''),
    (string) ($_POST['confirm_password'] ?? '')
);

if (!$result['success']) {
    flash('error', $result['error'], $result['field'] ?? 'resetForm');
    redirect(!empty($result['expired']) ? 'views/forgot_password.php' : 'views/reset_password.php?token=' . urlencode($token));
}
flash('success', 'Your password was changed. Log in with your new password.', 'loginForm');
redirect('views/login.php');
