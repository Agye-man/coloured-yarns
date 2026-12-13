<?php
require_once __DIR__ . '/../classes/OrderClass.php';
require_once __DIR__ . '/../classes/CartClass.php';
require_once __DIR__ . '/../classes/CustomerClass.php';
require_once __DIR__ . '/CartController.php';
require_once __DIR__ . '/CustomOrderController.php';
require_once __DIR__ . '/PaystackController.php';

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

    /** The statuses this order may move to next. Pickup orders skip "dispatched": ready, then collected. */
    public static function nextStatuses(array $order): array
    {
        $next = self::NEXT_STATUSES[$order['order_status']] ?? [];
        if (is_pickup($order) && $order['order_status'] === 'confirmed') {
            $next = ['delivered', 'cancelled'];
        }
        return $next;
    }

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
     * $d keys: name, phone, email (guests only), region, address, notes, payment_method, momo_provider, momo_number
     * $boxId > 0 orders just that gift box; $customId > 0 pays for that quoted custom order; otherwise the whole bag.
     * @return array{success:bool, error?:string, order_ref?:string}
     */
    public function placeOrder(array $d, ?int $customerId, string $ip, int $boxId = 0, int $customId = 0): array
    {
        if ($customId > 0) {
            // A quoted custom order is paid on its own; the bag is not touched.
            $request = $customerId !== null ? (new CustomOrderController())->getQuotedRequest($customId, $customerId) : null;
            if ($request === null) {
                return ['success' => false, 'error' => 'That custom order quote is no longer open.'];
            }
            $items = CustomOrderController::checkoutItems($request);
        } else {
            $items = $this->cart->getCartItems($customerId, $ip);
        }
        if ($boxId > 0 && $customId === 0) {
            // Checking out one gift box on its own: the rest of the bag stays where it is.
            $items = CartController::onlyBox($items, $boxId);
            if (!$items) {
                return ['success' => false, 'error' => 'That gift box is no longer in your bag.'];
            }
        }
        if (!$items) {
            return ['success' => false, 'error' => 'Your shopping bag is empty.'];
        }

        if (mb_strlen($d['name']) < 2) {
            return ['success' => false, 'field' => 'checkoutName', 'error' => 'Please enter your full name.'];
        }
        if (!valid_person_name($d['name'])) {
            return ['success' => false, 'field' => 'checkoutName', 'error' => 'Your name can only have letters, spaces, hyphens and apostrophes.'];
        }
        if (!preg_match('/^[0-9+\-\s]{7,15}$/', $d['phone'])) {
            return ['success' => false, 'field' => 'checkoutPhone', 'error' => 'Please enter a valid phone number.'];
        }
        // Order emails go to the account's email for members, and to the email typed at checkout for guests.
        if ($customerId !== null) {
            $d['email'] = (string) ((new CustomerClass())->getCustomerById($customerId)['customer_email'] ?? '');
        } elseif (!filter_var($d['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'field' => 'checkoutEmail', 'error' => 'Please enter a valid email address, so we can send your receipt.'];
        }
        if (($d['fulfilment'] ?? 'delivery') === 'pickup') {
            // Collected from the shop: no delivery fee, and the shop is the address.
            $zone = ['zone_name' => PICKUP_REGION, 'fee' => 0];
            $d['region'] = PICKUP_REGION;
            $d['address'] = SHOP_LOCATION;
            $d['notes'] = '';
        } else {
            $zone = StoreListsController::zone($d['region']);
            if ($zone === null) {
                return ['success' => false, 'field' => 'checkoutRegion', 'error' => 'Please choose your delivery location.'];
            }
            if (mb_strlen($d['address']) < 5) {
                return ['success' => false, 'field' => 'checkoutAddress', 'error' => 'Please enter your delivery address.'];
            }
        }
        if (!in_array($d['payment_method'], ['momo', 'card'], true)) {
            return ['success' => false, 'field' => 'coPayment', 'error' => 'Please choose a payment method.'];
        }
        if ($d['payment_method'] === 'momo' && !PaystackController::enabled()) {
            if (!array_key_exists($d['momo_provider'], MOMO_PROVIDERS)) {
                return ['success' => false, 'field' => 'coPayment', 'error' => 'Please choose your Mobile Money network.'];
            }
            if (!preg_match('/^[0-9+\-\s]{7,15}$/', $d['momo_number'])) {
                return ['success' => false, 'field' => 'momoNumber', 'error' => 'Please enter the Mobile Money number to charge.'];
            }
        } else {
            $d['momo_provider'] = null;
            $d['momo_number'] = null;
        }

        $bag = CartController::summarize($items);
        foreach ($bag['boxes'] as $box) {
            if (!$box['complete']) {
                return ['success' => false, 'error' => 'Your ' . $box['name'] . ' is missing a piece that is no longer available. Please remove it and build it again.'];
            }
        }
        $fee = (float) CartController::deliveryFee($bag['items_subtotal'], $zone);

        try {
            $result = $this->orders->createOrder([
                'ship_name'      => $d['name'],
                'ship_phone'     => $d['phone'],
                'contact_email'  => $d['email'] !== '' ? $d['email'] : null,
                'ship_region'    => $d['region'],
                'ship_address'   => $d['address'],
                'ship_notes'     => $d['notes'],
                'payment_method' => $d['payment_method'],
                'momo_provider'  => $d['momo_provider'],
                'momo_number'    => $d['momo_number'],
                'subtotal'        => $bag['items_subtotal'],
                'gift_wrap_total' => $bag['wrap_total'],
                'delivery_fee'    => $fee,
                'total'           => round($bag['subtotal'] + $fee, 2),
            ], $items, $customerId, $ip);
        } catch (RuntimeException $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
        return ['success' => true, 'order_ref' => $result['order_ref']];
    }

    /**
     * Who may see an order, pay for it or cancel it: the shopper who just placed it (same session),
     * the signed-in account owner, or anyone who opened the private link from the order emails
     * (remembered in the session by rememberLinkAccess()).
     */
    public static function canAccess(array $order): bool
    {
        $ref = (string) $order['order_ref'];
        return ($_SESSION['last_order_ref'] ?? '') === $ref
            || in_array($ref, $_SESSION['order_access'] ?? [], true)
            || (is_logged_in() && $order['customer_id'] !== null && (int) $order['customer_id'] === current_customer_id());
    }

    /** A cancelled order the customer paid for, whose money has not gone back yet (or whose refund failed). */
    public static function refundDue(array $order): bool
    {
        return $order['order_status'] === 'cancelled' && ($order['payment_status'] ?? '') === 'paid'
            && in_array($order['refund_status'] ?? 'none', ['none', 'failed'], true);
    }

    /** ?t= from an order email: if it matches the order's key, let this session open the order. */
    public static function rememberLinkAccess(array $order, string $token): void
    {
        if ($token !== '' && !empty($order['access_token']) && hash_equals((string) $order['access_token'], $token)) {
            $refs = $_SESSION['order_access'] ?? [];
            $refs[] = (string) $order['order_ref'];
            $_SESSION['order_access'] = array_slice(array_values(array_unique($refs)), -20);
        }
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

    /**
     * Order lines grouped for display: loose lines, and gift boxes with their pieces.
     * @return array{lines: array, boxes: array}
     */
    public function getOrderItemsGrouped(int $orderId): array
    {
        $boxes = [];
        foreach ($this->orders->getOrderGiftBoxes($orderId) as $b) {
            $size = (int) $b['box_size'];
            $boxes[(int) $b['box_id']] = [
                'box_id'      => (int) $b['box_id'],
                'name'        => (GIFT_BOX_SIZES[$size] ?? '') . ' Gift Box',
                'to'          => (string) ($b['gift_to'] ?? ''),
                'from'        => (string) ($b['gift_from'] ?? ''),
                'message'     => (string) ($b['gift_message'] ?? ''),
                'hide_prices' => (bool) $b['hide_prices'],
                'wrap_fee'    => (float) $b['wrap_fee'],
                'items'       => [],
                'items_total' => 0.0,
            ];
        }
        $lines = [];
        foreach ($this->orders->getOrderItems($orderId) as $item) {
            $id = (int) ($item['gift_box_id'] ?? 0);
            if ($id && isset($boxes[$id])) {
                $boxes[$id]['items'][] = $item;
                $boxes[$id]['items_total'] += $item['unit_price'] * $item['qty'];
            } else {
                $lines[] = $item;
            }
        }
        return ['lines' => $lines, 'boxes' => array_values($boxes)];
    }

    /**
     * "My gift boxes": every box the customer has ordered, each with its pieces.
     * (Boxes not checked out yet are still in the bag; the account page gets those from the cart.)
     */
    public function getCustomerGiftBoxes(int $customerId): array
    {
        $boxes = [];
        foreach ($this->orders->getGiftBoxesByCustomer($customerId) as $row) {
            $size = (int) $row['box_size'];
            $boxes[(int) $row['box_id']] = [
                'box_id'       => (int) $row['box_id'],
                'name'         => (GIFT_BOX_SIZES[$size] ?? '') . ' Gift Box',
                'size'         => $size,
                'to'           => (string) ($row['gift_to'] ?? ''),
                'from'         => (string) ($row['gift_from'] ?? ''),
                'message'      => (string) ($row['gift_message'] ?? ''),
                'order_ref'    => $row['order_ref'],
                'order_status' => $row['order_status'],
                'order_date'   => $row['order_date'],
                'items'        => [],
                'items_total'  => 0.0,
            ];
        }
        foreach ($this->orders->getGiftBoxPieces(array_keys($boxes)) as $piece) {
            $id = (int) $piece['gift_box_id'];
            $boxes[$id]['items'][] = $piece;
            $boxes[$id]['items_total'] += $piece['unit_price'] * $piece['qty'];
        }
        return array_values($boxes);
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

    /** [status => count] for every status, plus 'all', and 'refund' (cancelled after paying, refund not done yet). */
    public function countByStatus(): array
    {
        return $this->orders->countByStatus() + ['refund' => $this->orders->countRefundsDue()];
    }

    /** Customers may cancel their own order until it is dispatched. */
    public const CUSTOMER_CANCELLABLE = ['pending', 'confirmed'];

    public static function customerCanCancel(array $order): bool
    {
        return in_array($order['order_status'], self::CUSTOMER_CANCELLABLE, true);
    }

    /**
     * The customer cancels their order (the caller has already checked it is theirs).
     * Stock goes back the same way as when the shop cancels.
     */
    public function cancelByCustomer(array $order): array
    {
        if (!self::customerCanCancel($order)) {
            return ['success' => false, 'error' => $order['order_status'] === 'cancelled'
                ? 'This order is already cancelled.'
                : 'This order is already on its way, so it can no longer be cancelled. Please contact us if you need help.'];
        }
        if (!$this->orders->cancelIfStatus((int) $order['order_id'], self::CUSTOMER_CANCELLABLE)) {
            return ['success' => false, 'error' => 'This order was dispatched a moment ago, so it can no longer be cancelled. Please contact us if you need help.'];
        }
        return ['success' => true];
    }

    /** Move an order to a new status if the workflow allows it. */
    public function changeStatus(int $orderId, string $newStatus): array
    {
        $order = $this->orders->getOrderById($orderId);
        if ($order === null) {
            return ['success' => false, 'error' => 'Order not found.'];
        }
        $allowed = self::nextStatuses($order);
        if (!in_array($newStatus, $allowed, true)) {
            return ['success' => false, 'error' => 'An order that is ' . $order['order_status'] . ' cannot be moved to ' . $newStatus . '.'];
        }
        $this->orders->updateStatus($orderId, $newStatus);
        return ['success' => true, 'order_ref' => $order['order_ref']];
    }
}
