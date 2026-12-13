<?php
require_once __DIR__ . '/EmailController.php';
require_once __DIR__ . '/../classes/CustomerClass.php';
require_once __DIR__ . '/StoreListsController.php';

/**
 * Controller: customer accounts. Calls CustomerClass and returns result arrays.
 * No SQL, no HTML, no redirects.
 */
class CustomerController
{
    private CustomerClass $model;

    public function __construct()
    {
        $this->model = new CustomerClass();
    }

    /**
     * Check a sign-up form before we email the code. Nothing is saved yet.
     * $data keys: first_name, last_name, email, phone_prefix, phone, password, confirm_password
     * @return array{field:string, error:string}|null the problem and the form field it belongs to, or null when all is fine
     */
    public function validateRegistration(array $data): ?array
    {
        $problem = fn (string $field, string $error) => ['field' => $field, 'error' => $error];
        foreach (['first_name' => 'registerFirstName', 'last_name' => 'registerLastName'] as $key => $field) {
            if (mb_strlen($data[$key]) < 2) {
                return $problem($field, 'Please enter your ' . ($key === 'first_name' ? 'first' : 'last') . ' name.');
            }
            if (!valid_person_name($data[$key])) {
                return $problem($field, 'Names can only have letters, spaces, hyphens and apostrophes.');
            }
        }
        if (!preg_match('/^[0-9+\-\s]{7,15}$/', $data['phone'])) {
            return $problem('registerPhone', 'Please enter a valid phone number (7 to 15 digits).');
        }
        if (!in_array($data['phone_prefix'], ['+233', '+1', '+44'], true)) {
            return $problem('registerPhone', 'Please choose a country code.');
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 100) {
            return $problem('registerEmail', 'Please enter a valid email address.');
        }
        if ($this->model->emailExists($data['email'])) {
            return $problem('registerEmail', 'That email is already registered. Please log in instead.');
        }
        require_once APP_ROOT . '/core/email_check.php';
        $emailProblem = email_problem($data['email']);
        if ($emailProblem !== null) {
            return $problem('registerEmail', $emailProblem);
        }
        if (!preg_match('/^(?=.*\d).{8,}$/', $data['password'])) {
            return $problem('registerPassword', 'Password must be at least 8 characters and include a number.');
        }
        if ($data['password'] !== $data['confirm_password']) {
            return $problem('registerConfirmPassword', 'Passwords do not match.');
        }
        return null;
    }

    /**
     * Create the account once the sign-up code was entered (SignupController).
     * $p keys: first_name, last_name, email, phone_prefix, phone, pass_hash
     * @return array{success:bool, error?:string, customer?:array}
     */
    public function createAccount(array $p): array
    {
        if ($this->model->emailExists($p['email'])) {
            return ['success' => false, 'error' => 'That email is already registered. Please log in instead.'];
        }
        $country = $p['phone_prefix'] === '+233' ? 'Ghana' : ($p['phone_prefix'] === '+44' ? 'United Kingdom' : 'United States');
        $id = $this->model->addCustomer(
            $p['first_name'] . ' ' . $p['last_name'],
            $p['email'],
            $p['pass_hash'],
            $country,
            '',
            $p['phone_prefix'] . ' ' . $p['phone']
        );
        return ['success' => true, 'customer' => $this->model->getCustomerById($id)];
    }

    /** Sign this customer in on this device (after sign-up or Google), moving any guest bag onto the account. */
    public static function startSession(array $customer): void
    {
        session_regenerate_id(true);
        $_SESSION['customer_id'] = (int) $customer['customer_id'];
        $_SESSION['customer_name'] = $customer['customer_name'];
        $_SESSION['customer_email'] = $customer['customer_email'];
        $_SESSION['user_role'] = (int) $customer['user_role'];
        require_once APP_ROOT . '/controllers/CartController.php';
        (new CartController())->mergeGuestData((int) $customer['customer_id'], shopper_key());
    }

    /** @return array{success:bool, error?:string, customer?:array} */
    public function login(string $email, string $pass): array
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'field' => 'loginEmail', 'error' => $email === '' ? 'Please enter your email address.' : 'Please enter a valid email address.'];
        }
        if ($pass === '') {
            return ['success' => false, 'field' => 'loginPassword', 'error' => 'Please enter your password.'];
        }
        $customer = $this->model->login($email, $pass);
        if ($customer === null) {
            return ['success' => false, 'field' => 'loginPassword', 'error' => 'Incorrect email or password.'];
        }
        return ['success' => true, 'customer' => $customer];
    }

    public function getCustomer(int $id): ?array
    {
        return $this->model->getCustomerById($id);
    }

    /** Admin: customer accounts with their order count and spend. */
    public function getCustomersForAdmin(string $search): array
    {
        return $this->model->getCustomersForAdmin($search);
    }

    /** $data keys: first_name, last_name, phone, region, address. An error names its form field ('field'). */
    public function updateProfile(int $id, array $data): array
    {
        foreach (['first_name' => 'profileFirstName', 'last_name' => 'profileLastName'] as $key => $field) {
            if (mb_strlen($data[$key]) < 2) {
                return ['success' => false, 'field' => $field, 'error' => 'Please enter your ' . ($key === 'first_name' ? 'first' : 'last') . ' name.'];
            }
            if (!valid_person_name($data[$key])) {
                return ['success' => false, 'field' => $field, 'error' => 'Names can only have letters, spaces, hyphens and apostrophes.'];
            }
        }
        if ($data['phone'] !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $data['phone'])) {
            return ['success' => false, 'field' => 'profilePhone', 'error' => 'Please enter a valid phone number.'];
        }
        if ($data['region'] !== '' && StoreListsController::zone($data['region']) === null) {
            return ['success' => false, 'field' => 'profileRegion', 'error' => 'Please choose a delivery location from the list.'];
        }
        $name = $data['first_name'] . ' ' . $data['last_name'];
        $this->model->updateProfile($id, $name, $data['phone'], $data['region'], $data['address']);
        return ['success' => true, 'name' => $name];
    }

    /**
     * Change password from My Account: the current password must match.
     * @return array{success:bool, error?:string, field?:string}
     */
    public function changePassword(int $id, string $current, string $new, string $confirm): array
    {
        $me = $this->model->getCustomerById($id);
        if ($me === null) {
            return ['success' => false, 'error' => 'Please log in again.'];
        }
        if (!password_verify($current, $me['customer_pass'])) {
            return ['success' => false, 'field' => 'currentPassword', 'error' => 'Your current password is not right.'];
        }
        if (!preg_match('/^(?=.*\d).{8,}$/', $new)) {
            return ['success' => false, 'field' => 'newPassword', 'error' => 'New password must be at least 8 characters and include a number.'];
        }
        if ($new !== $confirm) {
            return ['success' => false, 'field' => 'confirmNewPassword', 'error' => 'The new passwords do not match.'];
        }
        if (password_verify($new, $me['customer_pass'])) {
            return ['success' => false, 'field' => 'newPassword', 'error' => 'That is already your password. Choose a new one.'];
        }
        $this->model->updatePassword($id, password_hash($new, PASSWORD_BCRYPT));
        EmailController::passwordChanged($me);
        return ['success' => true];
    }

    /**
     * Delete my account. Confirmed with the password, or for accounts made with Google, by typing the email.
     * Refused while an order is still on its way, and for staff accounts.
     * @return array{success:bool, error?:string, image?:?string}
     */
    public function deleteAccount(int $id, string $confirm): array
    {
        $me = $this->model->getCustomerById($id);
        if ($me === null) {
            return ['success' => false, 'error' => 'Please log in again.'];
        }
        if ((int) $me['user_role'] !== 2) {
            return ['success' => false, 'error' => 'Staff accounts can\'t be deleted here.'];
        }
        $ok = self::confirmsWithEmail($me)
            ? strcasecmp(trim($confirm), $me['customer_email']) === 0
            : password_verify($confirm, $me['customer_pass']);
        if (!$ok) {
            return ['success' => false, 'error' => self::confirmsWithEmail($me)
                ? 'Type your email address exactly as shown to confirm.'
                : 'Your password is not right.'];
        }
        $open = $this->model->countOpenOrders($id);
        if ($open > 0) {
            return ['success' => false, 'error' => 'You have ' . ($open === 1 ? 'an order' : $open . ' orders')
                . ' on the way. You can delete your account once ' . ($open === 1 ? 'it has' : 'they have') . ' arrived.'];
        }
        if (!$this->model->deleteCustomer($id, $me['customer_email'])) {
            return ['success' => false, 'error' => 'Your account could not be deleted. Please try again.'];
        }
        return ['success' => true, 'image' => $me['customer_image']];
    }

    /** Accounts made with Google never chose a password, so they confirm big changes by typing their email. */
    public static function confirmsWithEmail(array $customer): bool
    {
        return !empty($customer['google_id']);
    }

    public function updateImage(int $id, string $file): void
    {
        $this->model->updateImage($id, $file);
    }

    /** Split a stored full name into first and last name for the profile form. */
    public static function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName), 2);
        return [$parts[0] ?? '', $parts[1] ?? ''];
    }
}
