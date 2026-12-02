<?php
// Ends the session and returns to the home page.
require_once __DIR__ . '/core/core.php';

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();

session_start();
flash('info', 'You have been signed out.');
redirect('index.php');
