<?php
require_once __DIR__ . '/../core/db_class.php';

/**
 * Model: figures for the admin dashboard. SQL only.
 * Sales and order counts leave out cancelled orders. Date windows are [from, to).
 */
class DashboardClass extends Database
{
    /** @return array{sales: float, orders: int} */
    public function salesBetween(string $from, string $to): array
    {
        $row = $this->fetchOne(
            "SELECT COALESCE(SUM(total), 0) AS sales, COUNT(*) AS orders FROM cy_orders
              WHERE order_status <> 'cancelled' AND order_date >= ? AND order_date < ?",
            'ss', [$from, $to]
        );
        return ['sales' => (float) $row['sales'], 'orders' => (int) $row['orders']];
    }

    /** [Y-m-d => sales] for each day in the window that had sales. */
    public function dailySales(string $from, string $to): array
    {
        $out = [];
        foreach ($this->fetchAll(
            "SELECT DATE(order_date) AS d, SUM(total) AS sales FROM cy_orders
              WHERE order_status <> 'cancelled' AND order_date >= ? AND order_date < ?
              GROUP BY DATE(order_date)",
            'ss', [$from, $to]
        ) as $row) {
            $out[$row['d']] = (float) $row['sales'];
        }
        return $out;
    }

    public function countCustomers(): int
    {
        return (int) $this->fetchOne('SELECT COUNT(*) AS n FROM cy_customer WHERE user_role = 2')['n'];
    }

    public function newCustomersBetween(string $from, string $to): int
    {
        return (int) $this->fetchOne(
            'SELECT COUNT(*) AS n FROM cy_customer WHERE user_role = 2 AND created_at >= ? AND created_at < ?',
            'ss', [$from, $to]
        )['n'];
    }

    public function countProducts(): int
    {
        return (int) $this->fetchOne('SELECT COUNT(*) AS n FROM cy_products')['n'];
    }

    /** Best sellers in the window by pieces sold, with revenue. Uses the shop's current photo when the product still exists. */
    public function popularProducts(string $from, string $to, int $limit): array
    {
        return $this->fetchAll(
            "SELECT MAX(d.product_id) AS product_id, MAX(d.product_title) AS product_title,
                    COALESCE(MAX(p.product_image), MAX(d.product_image)) AS product_image,
                    SUM(d.qty) AS pieces, SUM(d.qty * d.unit_price) AS revenue
               FROM cy_orderdetails d
               JOIN cy_orders o ON o.order_id = d.order_id
               LEFT JOIN cy_products p ON p.product_id = d.product_id
              WHERE o.order_status <> 'cancelled' AND o.order_date >= ? AND o.order_date < ?
              GROUP BY COALESCE(d.product_id, d.product_title)
              ORDER BY pieces DESC, revenue DESC
              LIMIT ?",
            'ssi', [$from, $to, $limit]
        );
    }

    /** Newest orders of any status, with how many pieces each has. */
    public function recentOrders(int $limit): array
    {
        return $this->fetchAll(
            'SELECT o.*, (SELECT COALESCE(SUM(qty), 0) FROM cy_orderdetails d WHERE d.order_id = o.order_id) AS item_count
               FROM cy_orders o ORDER BY o.order_date DESC LIMIT ?',
            'i', [$limit]
        );
    }
}
