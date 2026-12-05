<?php
require_once __DIR__ . '/../classes/CustomerClass.php';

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
     * $data keys: first_name, last_name, email, phone_prefix, phone, password, confirm_password
     * @return array{success:bool, error?:string, customer?:array}
     */
    public function register(array $data): array
    {
        $first = $data['first_name'];
        $last = $data['last_name'];
        $email = $data['email'];
        $phone = $data['phone'];
        $pass = $data['password'];

        if (mb_strlen($first) < 2 || mb_strlen($last) < 2) {
            return ['success' => false, 'error' => 'Please enter your first and last name.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            return ['success' => false, 'error' => 'Please enter a valid email address.'];
        }
        if (!preg_match('/^[0-9+\-\s]{7,15}$/', $phone)) {
            return ['success' => false, 'error' => 'Please enter a valid phone number (7 to 15 digits).'];
        }
        if (!in_array($data['phone_prefix'], ['+233', '+1', '+44'], true)) {
            return ['success' => false, 'error' => 'Please choose a country code.'];
        }
        if (!preg_match('/^(?=.*\d).{8,}$/', $pass)) {
            return ['success' => false, 'error' => 'Password must be at least 8 characters and include a number.'];
        }
        if ($pass !== $data['confirm_password']) {
            return ['success' => false, 'error' => 'Passwords do not match.'];
        }
        if ($this->model->emailExists($email)) {
            return ['success' => false, 'error' => 'That email is already registered. Please log in instead.'];
        }

        $country = $data['phone_prefix'] === '+233' ? 'Ghana' : ($data['phone_prefix'] === '+44' ? 'United Kingdom' : 'United States');
        $id = $this->model->addCustomer(
            $first . ' ' . $last,
            $email,
            password_hash($pass, PASSWORD_BCRYPT),
            $country,
            '',
            $data['phone_prefix'] . ' ' . $phone
        );
        return ['success' => true, 'customer' => $this->model->getCustomerById($id)];
    }

    /** @return array{success:bool, error?:string, customer?:array} */
    public function login(string $email, string $pass): array
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
            return ['success' => false, 'error' => 'Please enter your email and password.'];
        }
        $customer = $this->model->login($email, $pass);
        if ($customer === null) {
            return ['success' => false, 'error' => 'Incorrect email or password.'];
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

    /** $data keys: first_name, last_name, phone, region, address */
    public function updateProfile(int $id, array $data): array
    {
        if (mb_strlen($data['first_name']) < 2 || mb_strlen($data['last_name']) < 2) {
            return ['success' => false, 'error' => 'Please enter your first and last name.'];
        }
        if ($data['phone'] !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $data['phone'])) {
            return ['success' => false, 'error' => 'Please enter a valid phone number.'];
        }
        if ($data['region'] !== '' && !array_key_exists($data['region'], DELIVERY_REGIONS)) {
            return ['success' => false, 'error' => 'Please choose a region from the list.'];
        }
        $name = $data['first_name'] . ' ' . $data['last_name'];
        $this->model->updateProfile($id, $name, $data['phone'], $data['region'], $data['address']);
        return ['success' => true, 'name' => $name];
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
