<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: wishlist. Same ownership rule as the cart: customer id, or the shopper key for guests.
 */
class WishlistClass extends Database
{
    private function owner(?int $customerId, string $ip): array
    {
        return $customerId !== null
            ? ['c_id = ?', 'i', [$customerId]]
            : ['c_id IS NULL AND ip_add = ?', 's', [$ip]];
    }

    /** @return int[] product ids */
    public function getProductIds(?int $customerId, string $ip): array
    {
        [$where, $t, $p] = $this->owner($customerId, $ip);
        return array_map('intval', array_column($this->fetchAll("SELECT p_id FROM cy_wishlist WHERE $where", $t, $p), 'p_id'));
    }

    public function isInWishlist(int $productId, ?int $customerId, string $ip): bool
    {
        [$where, $t, $p] = $this->owner($customerId, $ip);
        return $this->fetchOne("SELECT wishlist_id FROM cy_wishlist WHERE p_id = ? AND $where", 'i' . $t, array_merge([$productId], $p)) !== null;
    }

    public function add(int $productId, ?int $customerId, string $ip): void
    {
        $this->execute('INSERT INTO cy_wishlist (p_id, ip_add, c_id) VALUES (?, ?, ?)', 'isi', [$productId, $ip, $customerId]);
    }

    public function remove(int $productId, ?int $customerId, string $ip): void
    {
        [$where, $t, $p] = $this->owner($customerId, $ip);
        $this->execute("DELETE FROM cy_wishlist WHERE p_id = ? AND $where", 'i' . $t, array_merge([$productId], $p));
    }

    /** Move a guest's wishlist onto the customer's account, skipping duplicates. */
    public function mergeGuest(int $customerId, string $ip): void
    {
        $this->execute(
            'UPDATE cy_wishlist g SET g.c_id = ?
             WHERE g.c_id IS NULL AND g.ip_add = ?
               AND NOT EXISTS (SELECT 1 FROM (SELECT p_id FROM cy_wishlist WHERE c_id = ?) mine WHERE mine.p_id = g.p_id)',
            'isi', [$customerId, $ip, $customerId]
        );
        $this->execute('DELETE FROM cy_wishlist WHERE c_id IS NULL AND ip_add = ?', 's', [$ip]);
    }
}
