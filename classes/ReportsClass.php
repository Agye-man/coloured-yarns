<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: sales reports and CSV exports (Admin > Reports). SQL only.
 * Date windows are [from, to). Sales figures leave out cancelled orders;
 * the order and line exports include every status so the books can be checked against them.
 */
class ReportsClass extends Database
{
    private const SOLD = "o.order_status <> 'cancelled' AND o.order_date >= ? AND o.order_date < ?";

    /** Totals for the window: orders, sales and what they are made of, pieces, customers. */
    public function summary(string $from, string $to): array
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS orders, COALESCE(SUM(o.total), 0) AS sales, COALESCE(SUM(o.subtotal), 0) AS pieces_value,
                    COALESCE(SUM(o.gift_wrap_total), 0) AS gift_wrap, COALESCE(SUM(o.delivery_fee), 0) AS delivery,
                    COUNT(DISTINCT COALESCE(CAST(o.customer_id AS CHAR), o.ship_phone)) AS customers
               FROM orders o WHERE ' . self::SOLD,
            'ss', [$from, $to]
        );
        $pieces = $this->fetchOne(
            'SELECT COALESCE(SUM(d.qty), 0) AS n FROM orderdetails d JOIN orders o ON o.order_id = d.order_id WHERE ' . self::SOLD,
            'ss', [$from, $to]
        );
        return [
            'orders'       => (int) $row['orders'],
            'sales'        => (float) $row['sales'],
            'pieces_value' => (float) $row['pieces_value'],
            'gift_wrap'    => (float) $row['gift_wrap'],
            'delivery'     => (float) $row['delivery'],
            'customers'    => (int) $row['customers'],
            'pieces'       => (int) $pieces['n'],
        ];
    }

    /** Piece sales per category: [name, pieces, revenue]. Products deleted since are grouped as "Removed products". */
    public function byCategory(string $from, string $to): array
    {
        return $this->fetchAll(
            "SELECT COALESCE(c.cat_name, 'Removed products') AS name, SUM(d.qty) AS pieces, SUM(d.qty * d.unit_price) AS revenue
               FROM orderdetails d
               JOIN orders o ON o.order_id = d.order_id
               LEFT JOIN products p ON p.product_id = d.product_id
               LEFT JOIN categories c ON c.cat_id = p.product_cat
              WHERE " . self::SOLD . '
              GROUP BY name ORDER BY revenue DESC',
            'ss', [$from, $to]
        );
    }

    /** Piece sales by kind: ready-made, in a gift box, or made to order. */
    public function byKind(string $from, string $to): array
    {
        return $this->fetchAll(
            "SELECT CASE WHEN d.custom_id IS NOT NULL THEN 'Made to order'
                         WHEN d.gift_box_id IS NOT NULL THEN 'In a gift box'
                         ELSE 'Ready-made' END AS name,
                    SUM(d.qty) AS pieces, SUM(d.qty * d.unit_price) AS revenue
               FROM orderdetails d JOIN orders o ON o.order_id = d.order_id
              WHERE " . self::SOLD . '
              GROUP BY name ORDER BY revenue DESC',
            'ss', [$from, $to]
        );
    }

    /** Orders and sales per payment method. */
    public function byPayment(string $from, string $to): array
    {
        return $this->fetchAll(
            'SELECT o.payment_method AS name, COUNT(*) AS orders, SUM(o.total) AS revenue
               FROM orders o WHERE ' . self::SOLD . '
              GROUP BY o.payment_method ORDER BY revenue DESC',
            'ss', [$from, $to]
        );
    }

    /** Orders and sales per delivery region. */
    public function byRegion(string $from, string $to): array
    {
        return $this->fetchAll(
            'SELECT o.ship_region AS name, COUNT(*) AS orders, SUM(o.total) AS revenue
               FROM orders o WHERE ' . self::SOLD . '
              GROUP BY o.ship_region ORDER BY revenue DESC, orders DESC',
            'ss', [$from, $to]
        );
    }

    /** Orders per status (every status, cancelled included). */
    public function statusCounts(string $from, string $to): array
    {
        $out = [];
        foreach ($this->fetchAll(
            'SELECT order_status, COUNT(*) AS n, COALESCE(SUM(total), 0) AS value FROM orders
              WHERE order_date >= ? AND order_date < ? GROUP BY order_status',
            'ss', [$from, $to]
        ) as $row) {
            $out[$row['order_status']] = ['n' => (int) $row['n'], 'value' => (float) $row['value']];
        }
        return $out;
    }

    /** Products by revenue: title, category, pieces, revenue. $limit 0 = all. */
    public function products(string $from, string $to, int $limit = 0): array
    {
        $sql = "SELECT d.product_id, MAX(d.product_title) AS product_title,
                       COALESCE(MAX(p.product_image), MAX(d.product_image)) AS product_image,
                       COALESCE(MAX(c.cat_name), 'Removed products') AS cat_name,
                       SUM(d.qty) AS pieces, SUM(d.qty * d.unit_price) AS revenue, COUNT(DISTINCT d.order_id) AS orders
                  FROM orderdetails d
                  JOIN orders o ON o.order_id = d.order_id
                  LEFT JOIN products p ON p.product_id = d.product_id
                  LEFT JOIN categories c ON c.cat_id = p.product_cat
                 WHERE " . self::SOLD . '
                 GROUP BY COALESCE(d.product_id, d.product_title)
                 ORDER BY revenue DESC, pieces DESC';
        if ($limit > 0) {
            return $this->fetchAll($sql . ' LIMIT ?', 'ssi', [$from, $to, $limit]);
        }
        return $this->fetchAll($sql, 'ss', [$from, $to]);
    }

    // ---------------- CSV exports (every status) ----------------
    public function ordersForExport(string $from, string $to): array
    {
        return $this->fetchAll(
            'SELECT o.order_ref, o.invoice_no, o.order_date, o.order_status, o.ship_name, o.ship_phone, o.ship_region,
                    o.payment_method, o.momo_provider, o.subtotal, o.gift_wrap_total, o.delivery_fee, o.total,
                    (SELECT COALESCE(SUM(qty), 0) FROM orderdetails d WHERE d.order_id = o.order_id) AS pieces,
                    c.customer_email
               FROM orders o LEFT JOIN customer c ON c.customer_id = o.customer_id
              WHERE o.order_date >= ? AND o.order_date < ?
              ORDER BY o.order_date',
            'ss', [$from, $to]
        );
    }

    public function linesForExport(string $from, string $to): array
    {
        return $this->fetchAll(
            "SELECT o.order_ref, o.order_date, o.order_status, d.product_title, COALESCE(c.cat_name, 'Removed products') AS cat_name,
                    d.size, d.color_name,
                    CASE WHEN d.custom_id IS NOT NULL THEN 'Made to order' WHEN d.gift_box_id IS NOT NULL THEN 'In a gift box' ELSE 'Ready-made' END AS kind,
                    d.qty, d.unit_price, d.qty * d.unit_price AS line_total
               FROM orderdetails d
               JOIN orders o ON o.order_id = d.order_id
               LEFT JOIN products p ON p.product_id = d.product_id
               LEFT JOIN categories c ON c.cat_id = p.product_cat
              WHERE o.order_date >= ? AND o.order_date < ?
              ORDER BY o.order_date, d.detail_id",
            'ss', [$from, $to]
        );
    }
}
