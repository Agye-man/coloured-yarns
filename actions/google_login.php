<?php
/** "Continue with Google": send the shopper to Google's sign-in page. */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/GoogleAuthController.php';

if (is_logged_in()) {
    redirect('index.php');
}
if (!GoogleAuthController::enabled()) {
    flash('error', 'Google sign-in isn\'t available yet. Please use your email.', 'loginForm');
    redirect('views/login.php');
}
header('Location: ' . (new GoogleAuthController())->startUrl());
exit;
