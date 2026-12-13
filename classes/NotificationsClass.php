<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: password reset links, back-in-stock alerts and bag reminders.
 */
class NotificationsClass extends Database
{
    // ---- Password resets --------------------------------------------------------

    /** How many reset links this customer asked for in the last hour (to stop floods of emails). */
    public function countRecentResets(int $customerId): int
    {
        $row = $this->fetchOne('SELECT COUNT(*) AS n FROM cy_password_resets WHERE customer_id = ? AND created_at > NOW() - INTERVAL 1 HOUR', 'i', [$customerId]);
        return (int) ($row['n'] ?? 0);
    }

    public function createReset(int $customerId, string $tokenHash, int $minutes): void
    {
        $this->execute('INSERT INTO cy_password_resets (customer_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL ? MINUTE)',
            'isi', [$customerId, $tokenHash, $minutes]);
    }

    /** The reset row for this token, if it is unused and not expired. */
    public function findValidReset(string $tokenHash): ?array
    {
        return $this->fetchOne('SELECT * FROM cy_password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW()', 's', [$tokenHash]);
    }

    /** Set the new password and use up every open reset link of this customer. */
    public function completeReset(int $customerId, string $passHash): void
    {
        $this->conn->begin_transaction();
        try {
            $this->execute('UPDATE cy_customer SET customer_pass = ? WHERE customer_id = ?', 'si', [$passHash, $customerId]);
            $this->execute('UPDATE cy_password_resets SET used_at = NOW() WHERE customer_id = ? AND used_at IS NULL', 'i', [$customerId]);
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    // ---- Back-in-stock alerts ------------------------------------------------------

    /** Add (or re-open) an alert. Returns false if this email is already waiting for this product. */
    public function addStockAlert(int $productId, string $email): bool
    {
        $existing = $this->fetchOne('SELECT alert_id, notified_at FROM cy_stock_alerts WHERE product_id = ? AND email = ?', 'is', [$productId, $email]);
        if ($existing && $existing['notified_at'] === null) {
            return false;
        }
        if ($existing) {   // emailed before and sold out again: wait for the next restock
            $this->execute('UPDATE cy_stock_alerts SET notified_at = NULL, created_at = NOW() WHERE alert_id = ?', 'i', [(int) $existing['alert_id']]);
        } else {
            $this->execute('INSERT INTO cy_stock_alerts (product_id, email) VALUES (?, ?)', 'is', [$productId, $email]);
        }
        return true;
    }

    /** True when this email is waiting for this product to come back. */
    public function isWaiting(int $productId, string $email): bool
    {
        return $this->fetchOne('SELECT 1 FROM cy_stock_alerts WHERE product_id = ? AND email = ? AND notified_at IS NULL', 'is', [$productId, $email]) !== null;
    }

    /** Waiting alerts for products that are back in stock (optionally just one product). */
    public function getDueStockAlerts(int $productId = 0): array
    {
        $sql = 'SELECT a.alert_id, a.email, p.product_id, p.product_title, p.product_image, p.product_price, p.product_stock
                  FROM cy_stock_alerts a
                  JOIN cy_products p ON p.product_id = a.product_id
                 WHERE a.notified_at IS NULL AND p.product_stock > 0';
        return $productId > 0
            ? $this->fetchAll($sql . ' AND p.product_id = ? ORDER BY a.alert_id LIMIT 200', 'i', [$productId])
            : $this->fetchAll($sql . ' ORDER BY a.alert_id LIMIT 200');
    }

    public function markStockAlertSent(int $alertId): void
    {
        $this->execute('UPDATE cy_stock_alerts SET notified_at = NOW() WHERE alert_id = ?', 'i', [$alertId]);
    }

    // ---- Bag reminders ---------------------------------------------------------------

    /**
     * Signed-in customers (not the shop owner) whose bag hasn't changed for $afterHours hours,
     * but not longer than $maxDays days, and who haven't been reminded since they last added something.
     */
    public function getCustomersToRemind(int $afterHours, int $maxDays): array
    {
        return $this->fetchAll(
            'SELECT b.c_id AS customer_id, b.last_added, c.customer_name, c.customer_email
               FROM (SELECT c_id, MAX(added_at) AS last_added FROM cy_cart WHERE c_id IS NOT NULL GROUP BY c_id) b
               JOIN cy_customer c ON c.customer_id = b.c_id AND c.user_role <> 1
               LEFT JOIN cy_bag_reminders r ON r.customer_id = b.c_id
              WHERE b.last_added <= NOW() - INTERVAL ? HOUR
                AND b.last_added >= NOW() - INTERVAL ? DAY
                AND (r.sent_at IS NULL OR r.sent_at < b.last_added)
              LIMIT 50',
            'ii', [$afterHours, $maxDays]
        );
    }

    public function markReminded(int $customerId): void
    {
        $this->execute('INSERT INTO cy_bag_reminders (customer_id, sent_at) VALUES (?, NOW()) ON DUPLICATE KEY UPDATE sent_at = NOW()', 'i', [$customerId]);
    }
}
