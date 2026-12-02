<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: wishlist. Same ownership rule as the cart: customer id, or IP address for guests.
 */
class WishlistClass extends Database
{
    private function owner(?int $customerId, string $ip, string $alias = ''): array
    {
        $a = $alias === '' ? '' : $alias . '.';
        return $customerId !== null
            ? ["{$a}c_id = ?", 'i', [$customerId]]
            : ["{$a}c_id IS NULL AND {$a}ip_add = ?", 's', [$ip]];
    }

    /** @return int[] product ids */
    public function getProductIds(?int $customerId, string $ip): array
    {
        [$where, $t, $p] = $this->owner($customerId, $ip);
        return array_map('intval', array_column($this->fetchAll("SELECT p_id FROM wishlist WHERE $where", $t, $p), 'p_id'));
    }

    public function getProducts(?int $customerId, string $ip): array
    {
        [$where, $t, $p] = $this->owner($customerId, $ip, 'w');
        return $this->fetchAll(
            "SELECT p.*, c.cat_name FROM wishlist w
             JOIN products p ON p.product_id = w.p_id
             JOIN categories c ON c.cat_id = p.product_cat
             WHERE $where ORDER BY w.wishlist_id DESC",
            $t, $p
        );
    }

    public function isInWishlist(int $productId, ?int $customerId, string $ip): bool
    {
        [$where, $t, $p] = $this->owner($customerId, $ip);
        return $this->fetchOne("SELECT wishlist_id FROM wishlist WHERE p_id = ? AND $where", 'i' . $t, array_merge([$productId], $p)) !== null;
    }

    public function add(int $productId, ?int $customerId, string $ip): void
    {
        $this->execute('INSERT INTO wishlist (p_id, ip_add, c_id) VALUES (?, ?, ?)', 'isi', [$productId, $ip, $customerId]);
    }

    public function remove(int $productId, ?int $customerId, string $ip): void
    {
        [$where, $t, $p] = $this->owner($customerId, $ip);
        $this->execute("DELETE FROM wishlist WHERE p_id = ? AND $where", 'i' . $t, array_merge([$productId], $p));
    }

    /** Move a guest's wishlist (by IP) onto the customer's account, skipping duplicates. */
    public function mergeGuest(int $customerId, string $ip): void
    {
        $this->execute(
            'UPDATE wishlist g SET g.c_id = ?
             WHERE g.c_id IS NULL AND g.ip_add = ?
               AND NOT EXISTS (SELECT 1 FROM (SELECT p_id FROM wishlist WHERE c_id = ?) mine WHERE mine.p_id = g.p_id)',
            'isi', [$customerId, $ip, $customerId]
        );
        $this->execute('DELETE FROM wishlist WHERE c_id IS NULL AND ip_add = ?', 's', [$ip]);
    }
}
