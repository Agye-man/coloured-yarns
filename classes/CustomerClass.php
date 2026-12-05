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

    /**
     * Admin list of customer accounts (not staff), newest first, with how many orders each placed,
     * what they spent (cancelled orders left out) and when they last ordered. $search matches name, email or phone.
     */
    public function getCustomersForAdmin(string $search = ''): array
    {
        $sql = "SELECT c.customer_id, c.customer_name, c.customer_email, c.customer_contact, c.customer_city, c.customer_image, c.created_at,
                       COUNT(o.order_id) AS order_count,
                       COALESCE(SUM(CASE WHEN o.order_status <> 'cancelled' THEN o.total END), 0) AS spent,
                       MAX(o.order_date) AS last_order
                  FROM customer c
                  LEFT JOIN orders o ON o.customer_id = c.customer_id
                 WHERE c.user_role = 2";
        $types = '';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (c.customer_name LIKE ? OR c.customer_email LIKE ? OR c.customer_contact LIKE ?)';
            $like = '%' . $search . '%';
            $types = 'sss';
            $params = [$like, $like, $like];
        }
        $sql .= ' GROUP BY c.customer_id ORDER BY c.created_at DESC';
        return $this->fetchAll($sql, $types, $params);
    }
}
