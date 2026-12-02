<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: shopping cart (lab Tasks 11 and 12). SQL only.
 * A cart belongs to a logged-in customer (c_id) or, for guests, to an IP address (ip_add, c_id NULL).
 */
class CartClass extends Database
{
    /** WHERE clause + params that select the current shopper's rows. */
    private function owner(?int $customerId, string $ip, string $alias = ''): array
    {
        $a = $alias === '' ? '' : $alias . '.';
        return $customerId !== null
            ? ["{$a}c_id = ?", 'i', [$customerId]]
            : ["{$a}c_id IS NULL AND {$a}ip_add = ?", 's', [$ip]];
    }

    /** Returns the matching cart row (same product, size and colour) or null. */
    public function findLine(int $productId, string $size, ?int $colorId, ?int $customerId, string $ip): ?array
    {
        [$where, $t, $p] = $this->owner($customerId, $ip);
        return $this->fetchOne(
            "SELECT * FROM cart WHERE p_id = ? AND size = ? AND color_id <=> ? AND $where",
            'isi' . $t, array_merge([$productId, $size, $colorId], $p)
        );
    }

    public function isInCart(int $productId, ?int $customerId, string $ip): bool
    {
        [$where, $t, $p] = $this->owner($customerId, $ip);
        return $this->fetchOne("SELECT cart_id FROM cart WHERE p_id = ? AND $where", 'i' . $t, array_merge([$productId], $p)) !== null;
    }

    public function addToCart(int $productId, int $qty, string $size, ?int $colorId, string $ip, ?int $customerId = null): int
    {
        $this->execute(
            'INSERT INTO cart (p_id, ip_add, c_id, qty, size, color_id) VALUES (?, ?, ?, ?, ?, ?)',
            'isiisi', [$productId, $ip, $customerId, $qty, $size, $colorId]
        );
        return $this->lastId();
    }

    /** Cart rows joined with product and colour details. */
    public function getCartItems(?int $customerId, string $ip): array
    {
        [$where, $t, $p] = $this->owner($customerId, $ip, 'cart');
        return $this->fetchAll(
            "SELECT cart.*, products.product_title, products.product_price, products.product_image, products.product_stock,
                    product_colors.color_name, product_colors.color_hex
             FROM cart
             JOIN products ON cart.p_id = products.product_id
             LEFT JOIN product_colors ON product_colors.color_id = cart.color_id
             WHERE $where
             ORDER BY cart.cart_id ASC",
            $t, $p
        );
    }

    /** Total number of pieces in the cart (sum of quantities). */
    public function getCartCount(?int $customerId, string $ip): int
    {
        [$where, $t, $p] = $this->owner($customerId, $ip);
        $row = $this->fetchOne("SELECT COALESCE(SUM(qty), 0) AS n FROM cart WHERE $where", $t, $p);
        return (int) $row['n'];
    }

    public function getCartTotal(?int $customerId, string $ip): float
    {
        $total = 0.0;
        foreach ($this->getCartItems($customerId, $ip) as $item) {
            $total += $item['qty'] * $item['product_price'];
        }
        return $total;
    }

    /** One cart line, only if it belongs to this shopper. */
    public function getLine(int $cartId, ?int $customerId, string $ip): ?array
    {
        [$where, $t, $p] = $this->owner($customerId, $ip, 'cart');
        return $this->fetchOne(
            "SELECT cart.*, products.product_stock FROM cart JOIN products ON products.product_id = cart.p_id
             WHERE cart.cart_id = ? AND $where",
            'i' . $t, array_merge([$cartId], $p)
        );
    }

    public function updateQty(int $cartId, int $newQty, ?int $customerId, string $ip): bool
    {
        if ($newQty < 1) {
            return false;
        }
        [$where, $t, $p] = $this->owner($customerId, $ip);
        $this->execute("UPDATE cart SET qty = ? WHERE cart_id = ? AND $where", 'ii' . $t, array_merge([$newQty, $cartId], $p));
        return true;
    }

    public function removeFromCart(int $cartId, ?int $customerId, string $ip): bool
    {
        [$where, $t, $p] = $this->owner($customerId, $ip);
        return $this->execute("DELETE FROM cart WHERE cart_id = ? AND $where", 'i' . $t, array_merge([$cartId], $p)) > 0;
    }

    /** Guest rows for this IP (used when a guest logs in). */
    public function getGuestLines(string $ip): array
    {
        return $this->fetchAll('SELECT * FROM cart WHERE c_id IS NULL AND ip_add = ?', 's', [$ip]);
    }

    public function deleteGuestLines(string $ip): void
    {
        $this->execute('DELETE FROM cart WHERE c_id IS NULL AND ip_add = ?', 's', [$ip]);
    }
}
