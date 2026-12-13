<?php
require_once __DIR__ . '/../classes/NotificationsClass.php';
require_once __DIR__ . '/../classes/CustomerClass.php';
require_once __DIR__ . '/EmailController.php';

/**
 * Controller: "Forgot password".
 *   1. requestLink(): emails a one-time link (valid LINK_MINUTES) if the email has an account.
 *   2. findToken():   checks the link when the reset page opens.
 *   3. reset():       sets the new password and uses up the link.
 * The link holds a random secret; only its sha256 hash is stored, so a database leak can't be used to reset passwords.
 */
class PasswordResetController
{
    public const LINK_MINUTES = 60;
    public const MAX_PER_HOUR = 3;   // reset emails one account can ask for per hour

    private NotificationsClass $model;
    private CustomerClass $customers;

    public function __construct()
    {
        $this->model = new NotificationsClass();
        $this->customers = new CustomerClass();
    }

    /**
     * Always reports success when the email looks valid, so nobody can find out which emails have accounts.
     * @return array{success:bool, error?:string}
     */
    public function requestLink(string $email): array
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'field' => 'forgotEmail', 'error' => 'Please enter a valid email address.'];
        }
        $customer = $this->customers->getCustomerByEmail($email);
        if ($customer === null || $this->model->countRecentResets((int) $customer['customer_id']) >= self::MAX_PER_HOUR) {
            return ['success' => true];
        }
        $token = bin2hex(random_bytes(32));
        $this->model->createReset((int) $customer['customer_id'], hash('sha256', $token), self::LINK_MINUTES);
        EmailController::passwordReset($customer, absolute_url('views/reset_password.php?token=' . $token), self::LINK_MINUTES);
        return ['success' => true];
    }

    /** The open reset for this link, or null if it is wrong, used or expired. */
    public function findToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return $this->model->findValidReset(hash('sha256', $token));
    }

    /** @return array{success:bool, error?:string, expired?:bool} */
    public function reset(string $token, string $password, string $confirm): array
    {
        $row = $this->findToken($token);
        if ($row === null) {
            return ['success' => false, 'expired' => true, 'field' => 'forgotForm', 'error' => 'This reset link has expired or was already used. Please ask for a new one.'];
        }
        if (!preg_match('/^(?=.*\d).{8,}$/', $password)) {
            return ['success' => false, 'field' => 'resetPassword', 'error' => 'Password must be at least 8 characters and include a number.'];
        }
        if ($password !== $confirm) {
            return ['success' => false, 'field' => 'resetConfirm', 'error' => 'Passwords do not match.'];
        }
        $customerId = (int) $row['customer_id'];
        $this->model->completeReset($customerId, password_hash($password, PASSWORD_BCRYPT));
        $customer = $this->customers->getCustomerById($customerId);
        if ($customer) {
            EmailController::passwordChanged($customer);
        }
        return ['success' => true];
    }
}
