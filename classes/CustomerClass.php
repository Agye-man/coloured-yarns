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
            'SELECT customer_id FROM cy_customer WHERE customer_email = ?',
            's', [$email]
        ) !== null;
    }

    /** $passHash must already be hashed with password_hash(). Returns the new customer_id. */
    public function addCustomer(string $name, string $email, string $passHash, string $country, string $city, string $contact, string $address = ''): int
    {
        $this->execute(
            'INSERT INTO cy_customer (customer_name, customer_email, customer_pass, customer_country, customer_city, customer_contact, customer_address)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            'sssssss', [$name, $email, $passHash, $country, $city, $contact, $address]
        );
        return $this->lastId();
    }

    public function getCustomerByEmail(string $email): ?array
    {
        return $this->fetchOne('SELECT * FROM cy_customer WHERE customer_email = ?', 's', [$email]);
    }

    public function getCustomerById(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM cy_customer WHERE customer_id = ?', 'i', [$id]);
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
            'UPDATE cy_customer SET customer_name = ?, customer_contact = ?, customer_city = ?, customer_address = ? WHERE customer_id = ?',
            'ssssi', [$name, $contact, $city, $address, $id]
        );
        return true;
    }

    public function updatePassword(int $id, string $passHash): void
    {
        $this->execute('UPDATE cy_customer SET customer_pass = ? WHERE customer_id = ?', 'si', [$passHash, $id]);
    }

    /** Orders still being handled: paid and not yet delivered or cancelled. */
    public function countOpenOrders(int $id): int
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS n FROM cy_orders
              WHERE customer_id = ? AND (order_status IN ('confirmed', 'dispatched') OR (order_status = 'pending' AND payment_status = 'paid'))",
            'i', [$id]
        );
        return (int) ($row['n'] ?? 0);
    }

    /**
     * Removes a customer account. Bag, wishlist, custom requests and reset links go with it (ON DELETE CASCADE);
     * past orders and gift boxes stay for the shop's records with the customer link cleared (ON DELETE SET NULL).
     * Back-in-stock alerts and sign-up codes are kept by email, so those are removed here too. Staff accounts are never removed.
     */
    public function deleteCustomer(int $id, string $email): bool
    {
        $this->conn->begin_transaction();
        try {
            $this->execute('DELETE FROM cy_stock_alerts WHERE email = ?', 's', [$email]);
            $this->execute('DELETE FROM cy_signup_codes WHERE email = ?', 's', [$email]);
            $deleted = $this->execute('DELETE FROM cy_customer WHERE customer_id = ? AND user_role = 2', 'i', [$id]) === 1;
            if (!$deleted) {
                $this->conn->rollback();
                return false;
            }
            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    public function updateImage(int $id, string $file): bool
    {
        $this->execute('UPDATE cy_customer SET customer_image = ? WHERE customer_id = ?', 'si', [$file, $id]);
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
                  FROM cy_customer c
                  LEFT JOIN cy_orders o ON o.customer_id = c.customer_id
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
