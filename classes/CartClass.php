<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: shopping cart (lab Tasks 11 and 12). SQL only.
 * A cart belongs to a logged-in customer (c_id) or, for guests, to an IP address (ip_add, c_id NULL).
 * Rows with a box_id are the pieces of a gift box: they are added and removed together with the box.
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

    /** Returns the matching loose cart row (same product, size and colour, not in a gift box) or null. */
    public function findLine(int $productId, string $size, ?int $colorId, ?int $customerId, string $ip): ?array
    {
        [$where, $t, $p] = $this->owner($customerId, $ip);
        return $this->fetchOne(
            "SELECT * FROM cart WHERE p_id = ? AND size = ? AND color_id <=> ? AND box_id IS NULL AND $where",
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

    /** Cart rows joined with product and colour details, plus gift box details for rows in a box. */
    public function getCartItems(?int $customerId, string $ip): array
    {
        [$where, $t, $p] = $this->owner($customerId, $ip, 'cart');
        return $this->fetchAll(
            "SELECT cart.*, products.product_title, products.product_price, products.product_image, products.product_stock,
                    product_colors.color_name, product_colors.color_hex,
                    gift_boxes.box_size, gift_boxes.gift_to, gift_boxes.gift_from, gift_boxes.gift_message, gift_boxes.hide_prices, gift_boxes.wrap_fee
             FROM cart
             JOIN products ON cart.p_id = products.product_id
             LEFT JOIN product_colors ON product_colors.color_id = cart.color_id
             LEFT JOIN gift_boxes ON gift_boxes.box_id = cart.box_id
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

    /** Loose guest rows for this IP (used when a guest logs in). Gift box rows are moved by moveGuestBoxes(). */
    public function getGuestLines(string $ip): array
    {
        return $this->fetchAll('SELECT * FROM cart WHERE c_id IS NULL AND ip_add = ? AND box_id IS NULL', 's', [$ip]);
    }

    public function deleteGuestLines(string $ip): void
    {
        $this->execute('DELETE FROM cart WHERE c_id IS NULL AND ip_add = ?', 's', [$ip]);
    }

    // ---------------- Gift boxes ----------------
    /**
     * Put a finished gift box in the cart: one gift_boxes row plus one cart row per piece, all or nothing.
     * $pieces: list of ['p_id' => int, 'size' => string, 'color_id' => int|null]
     */
    public function addGiftBox(int $size, ?string $to, ?string $from, ?string $message, bool $hidePrices, float $wrapFee, array $pieces, ?int $customerId, string $ip): int
    {
        $this->conn->begin_transaction();
        try {
            $this->execute(
                'INSERT INTO gift_boxes (c_id, ip_add, box_size, gift_to, gift_from, gift_message, hide_prices, wrap_fee) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                'isisssid', [$customerId, $ip, $size, $to, $from, $message, $hidePrices ? 1 : 0, $wrapFee]
            );
            $boxId = $this->lastId();
            foreach ($pieces as $piece) {
                $this->execute(
                    'INSERT INTO cart (p_id, ip_add, c_id, qty, size, color_id, box_id) VALUES (?, ?, ?, 1, ?, ?, ?)',
                    'isisii', [$piece['p_id'], $ip, $customerId, $piece['size'], $piece['color_id'], $boxId]
                );
            }
            $this->conn->commit();
            return $boxId;
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    /** Remove a gift box that is still in this shopper's cart. Its cart rows go with it (ON DELETE CASCADE). */
    public function removeGiftBox(int $boxId, ?int $customerId, string $ip): bool
    {
        [$where, $t, $p] = $this->owner($customerId, $ip);
        return $this->execute(
            "DELETE FROM gift_boxes WHERE box_id = ? AND order_id IS NULL AND $where",
            'i' . $t, array_merge([$boxId], $p)
        ) > 0;
    }

    /** When a guest logs in, their unordered gift boxes (and the rows inside them) move to the account as they are. */
    public function moveGuestBoxes(int $customerId, string $ip): void
    {
        $this->execute(
            'UPDATE cart SET c_id = ? WHERE c_id IS NULL AND ip_add = ? AND box_id IS NOT NULL',
            'is', [$customerId, $ip]
        );
        $this->execute(
            'UPDATE gift_boxes SET c_id = ? WHERE c_id IS NULL AND ip_add = ? AND order_id IS NULL',
            'is', [$customerId, $ip]
        );
    }
}
