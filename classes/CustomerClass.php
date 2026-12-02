<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: customer accounts. SQL only - no HTML, no $_POST, no $_SESSION.
 */
class CustomerClass extends Database
{
    public function emailExists(string $email): bool
    {
        return $this->fetchOne(
            'SELECT customer_id FROM customer WHERE customer_email = ?',
            's', [$email]
        ) !== null;
    }

    /** $passHash must already be hashed with password_hash(). Returns the new customer_id. */
    public function addCustomer(string $name, string $email, string $passHash, string $country, string $city, string $contact, string $address = ''): int
    {
        $this->execute(
            'INSERT INTO customer (customer_name, customer_email, customer_pass, customer_country, customer_city, customer_contact, customer_address)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            'sssssss', [$name, $email, $passHash, $country, $city, $contact, $address]
        );
        return $this->lastId();
    }

    public function getCustomerByEmail(string $email): ?array
    {
        return $this->fetchOne('SELECT * FROM customer WHERE customer_email = ?', 's', [$email]);
    }

    public function getCustomerById(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM customer WHERE customer_id = ?', 'i', [$id]);
    }

    /** Returns the customer row when the password matches, otherwise null. */
    public function login(string $email, string $pass): ?array
    {
        $row = $this->getCustomerByEmail($email);
        if ($row === null || !password_verify($pass, $row['customer_pass'])) {
            return null;
        }
        return $row;
    }

    public function updateProfile(int $id, string $name, string $contact, string $city, string $address): bool
    {
        $this->execute(
            'UPDATE customer SET customer_name = ?, customer_contact = ?, customer_city = ?, customer_address = ? WHERE customer_id = ?',
            'ssssi', [$name, $contact, $city, $address, $id]
        );
        return true;
    }

    public function updateImage(int $id, string $file): bool
    {
        $this->execute('UPDATE customer SET customer_image = ? WHERE customer_id = ?', 'si', [$file, $id]);
        return true;
    }
}
