<?php
/**
 * My Account > Profile, "Password" and "Delete account" cards.
 *   do=password  change password (current password required)
 *   do=reset     email a reset link to the signed-in customer (forgot the current password)
 *   do=delete    delete the account, then sign out
 */
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/upload.php';
require_once APP_ROOT . '/controllers/CustomerController.php';
require_once APP_ROOT . '/controllers/PasswordResetController.php';

require_post();
require_login();
verify_csrf();

$customerId = (int) current_customer_id();
$ctrl = new CustomerController();
$back = 'views/account/my_account.php#security';

switch ($_POST['do'] ?? '') {
    case 'password':
        $result = $ctrl->changePassword(
            $customerId,
            (string) ($_POST['current_password'] ?? ''),
            (string) ($_POST['new_password'] ?? ''),
            (string) ($_POST['confirm_password'] ?? '')
        );
        if (!$result['success']) {
            $_SESSION['security_error'] = ['field' => $result['field'] ?? '', 'message' => $result['error']];
            redirect($back);
        }
        session_regenerate_id(true);
        flash('success', 'Password changed. We\'ve emailed you to let you know.', 'passwordForm');
        redirect($back);

    case 'reset':
        $me = $ctrl->getCustomer($customerId);
        (new PasswordResetController())->requestLink($me['customer_email'] ?? '');
        flash('success', 'We\'ve emailed a link to ' . ($me['customer_email'] ?? 'you') . ' to set a new password. It works for an hour.', 'passwordForm');
        redirect($back);

    case 'delete':
        $result = $ctrl->deleteAccount($customerId, (string) ($_POST['confirm_delete'] ?? ''));
        if (!$result['success']) {
            $_SESSION['security_error'] = ['field' => 'confirmDelete', 'message' => $result['error']];
            redirect('views/account/my_account.php#delete');
        }
        delete_uploaded_image($result['image'], 'customers');
        // Sign out completely, then start a fresh session for the goodbye message.
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        session_start();
        flash('info', 'Your account has been deleted. Thank you for shopping with us.');
        redirect('index.php');

    default:
        redirect('views/account/my_account.php');
}
