<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: shopping cart (lab Tasks 11 and 12). SQL only.
 * A cart belongs to a logged-in customer (c_id) or, for guests, to their shopper key (ip_add, c_id NULL; see shopper_key()).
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
            "SELECT * FROM cy_cart WHERE p_id = ? AND size = ? AND color_id <=> ? AND box_id IS NULL AND $where",
            'isi' . $t, array_merge([$productId, $size, $colorId], $p)
        );
    }

    public function addToCart(int $productId, int $qty, string $size, ?int $colorId, string $ip, ?int $customerId = null): int
    {
        $this->execute(
            'INSERT INTO cy_cart (p_id, ip_add, c_id, qty, size, color_id) VALUES (?, ?, ?, ?, ?, ?)',
            'isiisi', [$productId, $ip, $customerId, $qty, $size, $colorId]
        );
        return $this->lastId();
    }

    /** Cart rows joined with product and colour details, plus gift box details for rows in a box. */
    public function getCartItems(?int $customerId, string $ip): array
    {
        [$where, $t, $p] = $this->owner($customerId, $ip, 'cy_cart');
        return $this->fetchAll(
            "SELECT cy_cart.*, cy_products.product_title, cy_products.product_price, cy_products.product_image, cy_products.product_badge,
                    COALESCE(cy_product_sizes.stock, cy_products.product_stock) AS product_stock,
                    cy_product_colors.color_name, cy_product_colors.color_hex,
                    cy_gift_boxes.box_size, cy_gift_boxes.gift_to, cy_gift_boxes.gift_from, cy_gift_boxes.gift_message, cy_gift_boxes.hide_prices, cy_gift_boxes.wrap_fee
             FROM cy_cart
             JOIN cy_products ON cy_cart.p_id = cy_products.product_id
             LEFT JOIN cy_product_sizes ON cy_product_sizes.product_id = cy_cart.p_id AND cy_product_sizes.size_label = cy_cart.size
             LEFT JOIN cy_product_colors ON cy_product_colors.color_id = cy_cart.color_id
             LEFT JOIN cy_gift_boxes ON cy_gift_boxes.box_id = cy_cart.box_id
             WHERE $where
             ORDER BY cy_cart.cart_id ASC",
            $t, $p
        );
    }

    /** One cart line, only if it belongs to this shopper. */
    public function getLine(int $cartId, ?int $customerId, string $ip): ?array
    {
        [$where, $t, $p] = $this->owner($customerId, $ip, 'cy_cart');
        return $this->fetchOne(
            "SELECT cy_cart.*, COALESCE(cy_product_sizes.stock, cy_products.product_stock) AS product_stock
             FROM cy_cart JOIN cy_products ON cy_products.product_id = cy_cart.p_id
             LEFT JOIN cy_product_sizes ON cy_product_sizes.product_id = cy_cart.p_id AND cy_product_sizes.size_label = cy_cart.size
             WHERE cy_cart.cart_id = ? AND $where",
            'i' . $t, array_merge([$cartId], $p)
        );
    }

    public function updateQty(int $cartId, int $newQty, ?int $customerId, string $ip): bool
    {
        if ($newQty < 1) {
            return false;
        }
        [$where, $t, $p] = $this->owner($customerId, $ip);
        $this->execute("UPDATE cy_cart SET qty = ? WHERE cart_id = ? AND $where", 'ii' . $t, array_merge([$newQty, $cartId], $p));
        return true;
    }

    public function removeFromCart(int $cartId, ?int $customerId, string $ip): bool
    {
        [$where, $t, $p] = $this->owner($customerId, $ip);
        return $this->execute("DELETE FROM cy_cart WHERE cart_id = ? AND $where", 'i' . $t, array_merge([$cartId], $p)) > 0;
    }

    /** Loose guest rows for this shopper key (used when a guest logs in). Gift box rows are moved by moveGuestBoxes(). */
    public function getGuestLines(string $ip): array
    {
        return $this->fetchAll('SELECT * FROM cy_cart WHERE c_id IS NULL AND ip_add = ? AND box_id IS NULL', 's', [$ip]);
    }

    public function deleteGuestLines(string $ip): void
    {
        $this->execute('DELETE FROM cy_cart WHERE c_id IS NULL AND ip_add = ?', 's', [$ip]);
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
                'INSERT INTO cy_gift_boxes (c_id, ip_add, box_size, gift_to, gift_from, gift_message, hide_prices, wrap_fee) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                'isisssid', [$customerId, $ip, $size, $to, $from, $message, $hidePrices ? 1 : 0, $wrapFee]
            );
            $boxId = $this->lastId();
            foreach ($pieces as $piece) {
                $this->execute(
                    'INSERT INTO cy_cart (p_id, ip_add, c_id, qty, size, color_id, box_id) VALUES (?, ?, ?, 1, ?, ?, ?)',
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

    /**
     * A gift box still in this shopper's cart, with its pieces, so it can be opened again in the builder.
     * @return array{box: array, pieces: list<array{p_id:int, size:string, color_id:?int}>}|null
     */
    public function getGiftBox(int $boxId, ?int $customerId, string $ip): ?array
    {
        [$where, $t, $p] = $this->owner($customerId, $ip);
        $box = $this->fetchOne(
            "SELECT * FROM cy_gift_boxes WHERE box_id = ? AND order_id IS NULL AND $where",
            'i' . $t, array_merge([$boxId], $p)
        );
        if ($box === null) {
            return null;
        }
        $rows = $this->fetchAll('SELECT p_id, size, color_id FROM cy_cart WHERE box_id = ? ORDER BY cart_id', 'i', [$boxId]);
        $pieces = array_map(fn ($r) => [
            'p_id'     => (int) $r['p_id'],
            'size'     => (string) $r['size'],
            'color_id' => $r['color_id'] === null ? null : (int) $r['color_id'],
        ], $rows);
        return ['box' => $box, 'pieces' => $pieces];
    }

    /** Remove a gift box that is still in this shopper's cart. Its cart rows go with it (ON DELETE CASCADE). */
    public function removeGiftBox(int $boxId, ?int $customerId, string $ip): bool
    {
        [$where, $t, $p] = $this->owner($customerId, $ip);
        return $this->execute(
            "DELETE FROM cy_gift_boxes WHERE box_id = ? AND order_id IS NULL AND $where",
            'i' . $t, array_merge([$boxId], $p)
        ) > 0;
    }

    /** When a guest logs in, their unordered gift boxes (and the rows inside them) move to the account as they are. */
    public function moveGuestBoxes(int $customerId, string $ip): void
    {
        $this->execute(
            'UPDATE cy_cart SET c_id = ? WHERE c_id IS NULL AND ip_add = ? AND box_id IS NOT NULL',
            'is', [$customerId, $ip]
        );
        $this->execute(
            'UPDATE cy_gift_boxes SET c_id = ? WHERE c_id IS NULL AND ip_add = ? AND order_id IS NULL',
            'is', [$customerId, $ip]
        );
    }
}
