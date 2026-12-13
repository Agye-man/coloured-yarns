<?php
/**
 * Forgot password: email a reset link. The reply is the same whether or not the email
 * has an account, so the form can't be used to find out who shops here.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/PasswordResetController.php';

require_post();
verify_csrf();

$email = strtolower(post_str('email', 150));
$result = (new PasswordResetController())->requestLink($email);

keep_old(['email' => $email]);
if (!$result['success']) {
    flash('error', $result['error'], $result['field'] ?? 'forgotForm');
    redirect('views/forgot_password.php');
}
redirect('views/forgot_password.php?sent=1');
