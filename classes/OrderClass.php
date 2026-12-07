<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: orders and order lines (lab Task 13). SQL only.
 */
class OrderClass extends Database
{
    public const STATUSES = ['pending', 'confirmed', 'dispatched', 'delivered', 'cancelled'];

    /**
     * Create an order from the shopper's cart in one transaction:
     * insert the order, copy each cart line into orderdetails, reduce stock, empty the cart.
     *
     * $o keys: ship_name, ship_phone, ship_region, ship_address, ship_notes, payment_method,
     *          momo_provider, momo_number, subtotal, gift_wrap_total, delivery_fee, total
     * Gift box rows (box_id set) keep their box on the order line, and the box is linked to the order.
     * Custom order lines (custom_id set) are made to order: no stock is taken, and the request is marked ordered.
     * $items: rows from CartClass::getCartItems(), or CustomOrderController::checkoutItems()
     *
     * @return array{order_id:int, order_ref:string}
     * @throws RuntimeException when a product no longer has enough stock
     */
    public function createOrder(array $o, array $items, ?int $customerId, string $ip): array
    {
        $this->conn->begin_transaction();
        try {
            $invoiceNo = mt_rand(100000, 999999);
            $ref = $this->newReference();

            $this->execute(
                'INSERT INTO orders (customer_id, invoice_no, order_ref, order_status, ship_name, ship_phone, ship_region, ship_address,
                                     ship_notes, payment_method, momo_provider, momo_number, subtotal, gift_wrap_total, delivery_fee, total)
                 VALUES (?, ?, ?, \'pending\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'iisssssssssdddd',
                [$customerId, $invoiceNo, $ref, $o['ship_name'], $o['ship_phone'], $o['ship_region'], $o['ship_address'],
                 $o['ship_notes'], $o['payment_method'], $o['momo_provider'], $o['momo_number'],
                 $o['subtotal'], $o['gift_wrap_total'], $o['delivery_fee'], $o['total']]
            );
            $orderId = $this->lastId();

            foreach ($items as $item) {
                $customId = !empty($item['custom_id']) ? (int) $item['custom_id'] : null;
                if ($customId !== null) {
                    // Only a quote that is still open can be ordered, and only once.
                    $claimed = $this->execute(
                        "UPDATE custom_requests SET status = 'ordered', order_id = ? WHERE request_id = ? AND status = 'quoted'",
                        'ii', [$orderId, $customId]
                    );
                    if ($claimed === 0) {
                        throw new RuntimeException('This custom order quote is no longer open.');
                    }
                } else {
                    $taken = $this->execute(
                        'UPDATE products SET product_stock = product_stock - ? WHERE product_id = ? AND product_stock >= ?',
                        'iii', [$item['qty'], $item['p_id'], $item['qty']]
                    );
                    if ($taken === 0) {
                        throw new RuntimeException('Sorry, "' . $item['product_title'] . '" no longer has enough stock. Please update your bag.');
                    }
                }

                $this->execute(
                    'INSERT INTO orderdetails (order_id, product_id, product_title, product_image, size, color_name, color_hex, unit_price, qty, gift_box_id, custom_id)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    'iisssssdiii',
                    [$orderId, $item['p_id'], $item['product_title'], $item['product_image'], $item['size'],
                     $item['color_name'], $item['color_hex'], $item['product_price'], $item['qty'], $item['box_id'] ?? null, $customId]
                );
            }

            $boxIds = array_values(array_unique(array_filter(array_map('intval', array_column($items, 'box_id')))));
            if ($boxIds) {
                $marks = implode(',', array_fill(0, count($boxIds), '?'));
                $this->execute(
                    "UPDATE gift_boxes SET order_id = ? WHERE box_id IN ($marks)",
                    'i' . str_repeat('i', count($boxIds)), array_merge([$orderId], $boxIds)
                );
            }

            // Take only the ordered rows out of the bag (a single gift box can be checked out on its own).
            // Custom order lines never sat in the bag, so they have no cart_id.
            $cartIds = array_values(array_filter(array_map('intval', array_column($items, 'cart_id'))));
            if ($cartIds) {
                $marks = implode(',', array_fill(0, count($cartIds), '?'));
                $this->execute("DELETE FROM cart WHERE cart_id IN ($marks)", str_repeat('i', count($cartIds)), $cartIds);
            }

            $this->conn->commit();
            return ['order_id' => $orderId, 'order_ref' => $ref];
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    /** A short reference customers can read out on the phone, e.g. CY-48213. */
    private function newReference(): string
    {
        do {
            $ref = 'CY-' . mt_rand(10000, 99999);
        } while ($this->fetchOne('SELECT order_id FROM orders WHERE order_ref = ?', 's', [$ref]) !== null);
        return $ref;
    }

    public function getOrderById(int $orderId): ?array
    {
        return $this->fetchOne('SELECT * FROM orders WHERE order_id = ?', 'i', [$orderId]);
    }

    public function getOrderByRef(string $ref): ?array
    {
        return $this->fetchOne('SELECT * FROM orders WHERE order_ref = ?', 's', [$ref]);
    }

    public function getOrderItems(int $orderId): array
    {
        // Custom order lines carry what was asked for (fabric, colour, size or measurements).
        return $this->fetchAll(
            'SELECT d.*, r.want_fabric, r.want_colour, r.want_size, r.bust_cm, r.waist_cm, r.hips_cm, r.length_cm, r.lead_time,
                    t.tailor_name
               FROM orderdetails d
               LEFT JOIN custom_requests r ON r.request_id = d.custom_id
               LEFT JOIN tailors t ON t.tailor_id = r.tailor_id
              WHERE d.order_id = ? ORDER BY d.detail_id',
            'i', [$orderId]
        );
    }

    public function getOrderGiftBoxes(int $orderId): array
    {
        return $this->fetchAll('SELECT * FROM gift_boxes WHERE order_id = ? ORDER BY box_id', 'i', [$orderId]);
    }

    /** Every gift box in this customer's orders, newest order first, with the order's reference, status and date. */
    public function getGiftBoxesByCustomer(int $customerId): array
    {
        return $this->fetchAll(
            'SELECT g.*, o.order_ref, o.order_status, o.order_date
               FROM gift_boxes g JOIN orders o ON o.order_id = g.order_id
              WHERE o.customer_id = ?
              ORDER BY o.order_date DESC, g.box_id',
            'i', [$customerId]
        );
    }

    /** The ordered pieces of the given gift boxes. */
    public function getGiftBoxPieces(array $boxIds): array
    {
        if (!$boxIds) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($boxIds), '?'));
        return $this->fetchAll(
            "SELECT * FROM orderdetails WHERE gift_box_id IN ($marks) ORDER BY detail_id",
            str_repeat('i', count($boxIds)), array_map('intval', $boxIds)
        );
    }

    public function getOrdersByCustomer(int $customerId): array
    {
        return $this->fetchAll('SELECT * FROM orders WHERE customer_id = ? ORDER BY order_date DESC', 'i', [$customerId]);
    }

    /** Admin list. $status '' or 'all' means every status; $search matches reference or customer name. */
    public function getAllOrders(string $status = '', string $search = ''): array
    {
        $sql = 'SELECT o.*, (SELECT COALESCE(SUM(qty), 0) FROM orderdetails d WHERE d.order_id = o.order_id) AS item_count
                FROM orders o WHERE 1 = 1';
        $types = '';
        $params = [];
        if (in_array($status, self::STATUSES, true)) {
            $sql .= ' AND o.order_status = ?';
            $types .= 's';
            $params[] = $status;
        }
        if ($search !== '') {
            $sql .= ' AND (o.order_ref LIKE ? OR o.ship_name LIKE ?)';
            $types .= 'ss';
            $like = '%' . $search . '%';
            array_push($params, $like, $like);
        }
        $sql .= ' ORDER BY o.order_date DESC';
        return $this->fetchAll($sql, $types, $params);
    }

    /** [status => count] for every status, plus 'all'. */
    public function countByStatus(): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach ($this->fetchAll('SELECT order_status, COUNT(*) AS n FROM orders GROUP BY order_status') as $row) {
            $counts[$row['order_status']] = (int) $row['n'];
        }
        $counts['all'] = array_sum($counts);
        return $counts;
    }

    /** Revenue from orders placed in the last 24 hours that were not cancelled. */
    public function revenueLast24Hours(): float
    {
        $row = $this->fetchOne(
            "SELECT COALESCE(SUM(total), 0) AS revenue FROM orders
             WHERE order_date >= NOW() - INTERVAL 1 DAY AND order_status <> 'cancelled'"
        );
        return (float) $row['revenue'];
    }

    /**
     * Change an order's status. When an order is cancelled its stock is put back.
     */
    public function updateStatus(int $orderId, string $newStatus): void
    {
        $this->conn->begin_transaction();
        try {
            $this->execute('UPDATE orders SET order_status = ? WHERE order_id = ?', 'si', [$newStatus, $orderId]);
            if ($newStatus === 'cancelled') {
                $this->restock($orderId);
            }
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    /**
     * Cancel an order only while it is still in one of $allowedStatuses (the customer's own cancel).
     * The status check and the change happen in one statement, so an order the shop dispatches at the
     * same moment is never cancelled. Returns false when the order had already moved on.
     */
    public function cancelIfStatus(int $orderId, array $allowedStatuses): bool
    {
        $marks = implode(',', array_fill(0, count($allowedStatuses), '?'));
        $this->conn->begin_transaction();
        try {
            $changed = $this->execute(
                "UPDATE orders SET order_status = 'cancelled' WHERE order_id = ? AND order_status IN ($marks)",
                'i' . str_repeat('s', count($allowedStatuses)), array_merge([$orderId], $allowedStatuses)
            );
            if ($changed !== 1) {
                $this->conn->rollback();
                return false;
            }
            $this->restock($orderId);
            $this->conn->commit();
            return true;
        } catch (Throwable $e) {
            $this->conn->rollback();
            throw $e;
        }
    }

    /** Put a cancelled order's pieces back in stock. Made-to-order pieces were never taken from stock. */
    private function restock(int $orderId): void
    {
        foreach ($this->getOrderItems($orderId) as $item) {
            if ($item['product_id'] !== null && $item['custom_id'] === null) {
                $this->execute(
                    'UPDATE products SET product_stock = product_stock + ? WHERE product_id = ?',
                    'ii', [$item['qty'], $item['product_id']]
                );
            }
        }
    }
}
