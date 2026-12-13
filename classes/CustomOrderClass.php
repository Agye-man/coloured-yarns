<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: custom order requests (F4). SQL only.
 * A request moves requested -> quoted -> ordered, or ends as declined (by the shop) / cancelled (by the customer).
 */
class CustomOrderClass extends Database
{
    public const STATUSES = ['requested', 'quoted', 'ordered', 'declined', 'cancelled'];

    /** $d keys: product_id, product_title, product_image, base_price, fabric, colour, size, bust, waist, hips, length, qty, notes */
    public function create(int $customerId, array $d): int
    {
        $this->execute(
            'INSERT INTO cy_custom_requests (customer_id, product_id, product_title, product_image, base_price, want_fabric, want_colour,
                                          want_size, bust_cm, waist_cm, hips_cm, length_cm, qty, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'iissdsssddddis',
            [$customerId, $d['product_id'], $d['product_title'], $d['product_image'], $d['base_price'], $d['fabric'], $d['colour'],
             $d['size'], $d['bust'], $d['waist'], $d['hips'], $d['length'], $d['qty'], $d['notes']]
        );
        return $this->lastId();
    }

    public function getById(int $requestId): ?array
    {
        return $this->fetchOne(
            'SELECT r.*, c.customer_name, c.customer_email, c.customer_contact, o.order_ref, o.order_status,
                    p.product_cat, cat.cat_name, t.tailor_name, t.tailor_phone, t.tailor_photo, t.is_active AS tailor_active
               FROM cy_custom_requests r
               JOIN cy_customer c ON c.customer_id = r.customer_id
               LEFT JOIN cy_orders o ON o.order_id = r.order_id
               LEFT JOIN cy_products p ON p.product_id = r.product_id
               LEFT JOIN cy_categories cat ON cat.cat_id = p.product_cat
               LEFT JOIN cy_tailors t ON t.tailor_id = r.tailor_id
              WHERE r.request_id = ?',
            'i', [$requestId]
        );
    }

    /** One request, only if it belongs to this customer. */
    public function getForCustomer(int $requestId, int $customerId): ?array
    {
        $row = $this->getById($requestId);
        return $row !== null && (int) $row['customer_id'] === $customerId ? $row : null;
    }

    public function getByCustomer(int $customerId): array
    {
        return $this->fetchAll(
            'SELECT r.*, o.order_ref, o.order_status
               FROM cy_custom_requests r LEFT JOIN cy_orders o ON o.order_id = r.order_id
              WHERE r.customer_id = ?
              ORDER BY r.created_at DESC, r.request_id DESC',
            'i', [$customerId]
        );
    }

    /** Admin list. $status '' or 'all' means every status; $tailorId > 0 shows one tailor's jobs. Newest first, but open requests on top. */
    public function getAll(string $status = '', int $tailorId = 0): array
    {
        $sql = 'SELECT r.*, c.customer_name, o.order_ref, o.order_status, t.tailor_name
                  FROM cy_custom_requests r
                  JOIN cy_customer c ON c.customer_id = r.customer_id
                  LEFT JOIN cy_orders o ON o.order_id = r.order_id
                  LEFT JOIN cy_tailors t ON t.tailor_id = r.tailor_id
                 WHERE 1 = 1';
        $types = '';
        $params = [];
        if (in_array($status, self::STATUSES, true)) {
            $sql .= ' AND r.status = ?';
            $types .= 's';
            $params[] = $status;
        }
        if ($tailorId > 0) {
            $sql .= ' AND r.tailor_id = ?';
            $types .= 'i';
            $params[] = $tailorId;
        }
        $sql .= " ORDER BY (r.status = 'requested') DESC, r.created_at DESC, r.request_id DESC";
        return $this->fetchAll($sql, $types, $params);
    }

    /** [status => count] for every status, plus 'all'. */
    public function countByStatus(): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        foreach ($this->fetchAll('SELECT status, COUNT(*) AS n FROM cy_custom_requests GROUP BY status') as $row) {
            $counts[$row['status']] = (int) $row['n'];
        }
        $counts['all'] = array_sum($counts);
        return $counts;
    }

    /** Send (or change) the quote. Only open requests can be quoted. */
    public function quote(int $requestId, float $price, string $leadTime, ?string $note): bool
    {
        return $this->execute(
            "UPDATE cy_custom_requests SET status = 'quoted', quote_price = ?, lead_time = ?, shop_note = ?
              WHERE request_id = ? AND status IN ('requested', 'quoted')",
            'dssi', [$price, $leadTime, $note, $requestId]
        ) > 0;
    }

    public function decline(int $requestId, ?string $note): bool
    {
        return $this->execute(
            "UPDATE cy_custom_requests SET status = 'declined', shop_note = ?
              WHERE request_id = ? AND status IN ('requested', 'quoted')",
            'si', [$note, $requestId]
        ) > 0;
    }

    /** The customer withdraws a request that hasn't been ordered yet. */
    public function cancel(int $requestId, int $customerId): bool
    {
        return $this->execute(
            "UPDATE cy_custom_requests SET status = 'cancelled'
              WHERE request_id = ? AND customer_id = ? AND status IN ('requested', 'quoted')",
            'ii', [$requestId, $customerId]
        ) > 0;
    }
}
