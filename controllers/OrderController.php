<?php
require_once __DIR__ . '/../classes/OrderClass.php';
require_once __DIR__ . '/../classes/CartClass.php';
require_once __DIR__ . '/../classes/ProductClass.php';
require_once __DIR__ . '/CartController.php';

/**
 * Controller: checkout and order management.
 */
class OrderController
{
    /** Which status each status may move to (the order workflow). */
    public const NEXT_STATUSES = [
        'pending'    => ['confirmed', 'cancelled'],
        'confirmed'  => ['dispatched', 'cancelled'],
        'dispatched' => ['delivered', 'cancelled'],
        'delivered'  => [],
        'cancelled'  => [],
    ];

    private OrderClass $orders;
    private CartClass $cart;

    public function __construct()
    {
        $this->orders = new OrderClass();
        $this->cart = new CartClass();
    }

    /**
     * Check the checkout form and create the order from the cart.
     * Totals are always worked out here on the server, never taken from the browser.
     * $d keys: name, phone, region, address, notes, payment_method, momo_provider, momo_number
     * @return array{success:bool, error?:string, order_ref?:string}
     */
    public function placeOrder(array $d, ?int $customerId, string $ip): array
    {
        $items = $this->cart->getCartItems($customerId, $ip);
        if (!$items) {
            return ['success' => false, 'error' => 'Your shopping bag is empty.'];
        }

        if (mb_strlen($d['name']) < 2) {
            return ['success' => false, 'error' => 'Please enter your full name.'];
        }
        if (!preg_match('/^[0-9+\-\s]{7,15}$/', $d['phone'])) {
            return ['success' => false, 'error' => 'Please enter a valid phone number.'];
        }
        if (!array_key_exists($d['region'], DELIVERY_REGIONS)) {
            return ['success' => false, 'error' => 'Please choose your region or city.'];
        }
        if (mb_strlen($d['address']) < 5) {
            return ['success' => false, 'error' => 'Please enter your delivery address.'];
        }
        if (!in_array($d['payment_method'], ['momo', 'card'], true)) {
            return ['success' => false, 'error' => 'Please choose a payment method.'];
        }
        if ($d['payment_method'] === 'momo') {
            if (!array_key_exists($d['momo_provider'], MOMO_PROVIDERS)) {
                return ['success' => false, 'error' => 'Please choose your Mobile Money network.'];
            }
            if (!preg_match('/^[0-9+\-\s]{7,15}$/', $d['momo_number'])) {
                return ['success' => false, 'error' => 'Please enter the Mobile Money number to charge.'];
            }
        } else {
            $d['momo_provider'] = null;
            $d['momo_number'] = null;
        }

        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += $item['qty'] * $item['product_price'];
        }
        $fee = CartController::deliveryFee($subtotal);

        try {
            $result = $this->orders->createOrder([
                'ship_name'      => $d['name'],
                'ship_phone'     => $d['phone'],
                'ship_region'    => $d['region'],
                'ship_address'   => $d['address'],
                'ship_notes'     => $d['notes'],
                'payment_method' => $d['payment_method'],
                'momo_provider'  => $d['momo_provider'],
                'momo_number'    => $d['momo_number'],
                'subtotal'       => round($subtotal, 2),
                'delivery_fee'   => $fee,
                'total'          => round($subtotal + $fee, 2),
            ], $items, $customerId, $ip);
        } catch (RuntimeException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
        return ['success' => true, 'order_ref' => $result['order_ref']];
    }

    public function getOrderByRef(string $ref): ?array
    {
        return $this->orders->getOrderByRef($ref);
    }

    public function getOrderById(int $id): ?array
    {
        return $this->orders->getOrderById($id);
    }

    public function getOrderItems(int $orderId): array
    {
        return $this->orders->getOrderItems($orderId);
    }

    public function getCustomerOrders(int $customerId): array
    {
        return $this->orders->getOrdersByCustomer($customerId);
    }

    // ---------------- Admin ----------------
    public function getAllOrders(string $status, string $search): array
    {
        return $this->orders->getAllOrders($status, $search);
    }

    public function countByStatus(): array
    {
        return $this->orders->countByStatus();
    }

    public function getDashboardStats(): array
    {
        $counts = $this->orders->countByStatus();
        return [
            'revenue_today'  => $this->orders->revenueLast24Hours(),
            'pending_orders' => $counts['pending'],
        ];
    }

    /** Move an order to a new status if the workflow allows it. */
    public function changeStatus(int $orderId, string $newStatus): array
    {
        $order = $this->orders->getOrderById($orderId);
        if ($order === null) {
            return ['success' => false, 'error' => 'Order not found.'];
        }
        $allowed = self::NEXT_STATUSES[$order['order_status']] ?? [];
        if (!in_array($newStatus, $allowed, true)) {
            return ['success' => false, 'error' => 'An order that is ' . $order['order_status'] . ' cannot be moved to ' . $newStatus . '.'];
        }
        $this->orders->updateStatus($orderId, $newStatus);
        return ['success' => true, 'order_ref' => $order['order_ref']];
    }
}
