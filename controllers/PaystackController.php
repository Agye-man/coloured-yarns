<?php
require_once __DIR__ . '/../classes/OrderClass.php';
require_once __DIR__ . '/../classes/CustomerClass.php';
require_once __DIR__ . '/EmailController.php';

/**
 * Controller: paying for an order online with Paystack (Mobile Money or card, on Paystack's own secure page).
 *   1. paymentUrl(): asks Paystack for a payment page for the order and returns its address.
 *   2. confirm():    after the customer pays, asks Paystack whether the payment really went through
 *                    (never trusts the browser), then marks the order paid (the shop confirms it once packed).
 * Used by actions/checkout_action.php, paystack_pay.php (pay again), paystack_callback.php and paystack_webhook.php.
 * The webhook is optional: if Paystack can't reach the site, refresh() (order pages) and checkOpenPayments()
 * (background jobs) ask Paystack about payments the customer made but never came back from.
 * Needs PAYSTACK_SECRET_KEY in core/db_cred.php; while it is empty there is no online payment and the shop confirms payments by hand.
 */
class PaystackController
{
    private const API = 'https://api.paystack.co';

    public static function enabled(): bool
    {
        if (is_file(APP_ROOT . '/core/db_cred.php')) {
            require_once APP_ROOT . '/core/db_cred.php';
        }
        return defined('PAYSTACK_SECRET_KEY') && PAYSTACK_SECRET_KEY !== '';
    }

    /** True while the shop is using Paystack test keys (no real money moves). */
    public static function testMode(): bool
    {
        return self::enabled() && str_starts_with(PAYSTACK_SECRET_KEY, 'sk_test_');
    }

    /**
     * A Paystack payment page for this unpaid order.
     * @return array{success:bool, url?:string, error?:string}
     */
    public function paymentUrl(array $order): array
    {
        if ($order['payment_status'] === 'paid') {
            return ['success' => false, 'error' => 'This order is already paid.'];
        }
        if ($order['order_status'] !== 'pending') {
            return ['success' => false, 'error' => 'This order can no longer be paid online.'];
        }
        // Paystack needs an email for its receipt: the one given at checkout (guests too), else the account's.
        $email = (string) ($order['contact_email'] ?? '');
        if ($email === '' && $order['customer_id']) {
            $email = (string) ((new CustomerClass())->getCustomerById((int) $order['customer_id'])['customer_email'] ?? '');
        }
        if ($email === '') {
            return ['success' => false, 'error' => 'We couldn\'t find an email address for this order.'];
        }
        // Each try gets its own reference (Paystack refuses a reference twice); the order ref comes first.
        $reference = $order['order_ref'] . '-' . bin2hex(random_bytes(3));
        $res = $this->call('POST', '/transaction/initialize', [
            'email'        => $email,
            'amount'       => (int) round((float) $order['total'] * 100),   // pesewas
            'currency'     => 'GHS',
            'reference'    => $reference,
            'callback_url' => absolute_url('actions/paystack_callback.php'),
            'channels'     => $order['payment_method'] === 'momo' ? ['mobile_money'] : ['card'],
            'metadata'     => ['order_ref' => $order['order_ref'], 'cancel_action' => absolute_url('views/order_success.php?ref=' . $order['order_ref'])],
        ]);
        if (!($res['status'] ?? false) || empty($res['data']['authorization_url'])) {
            error_log('Paystack initialize failed for ' . $order['order_ref'] . ': ' . ($res['message'] ?? 'no reply'));
            return ['success' => false, 'error' => 'We couldn\'t open the payment page just now. Please try "Pay now" again in a moment.'];
        }
        (new OrderClass())->recordPaymentAttempt((int) $order['order_id'], $reference);
        return ['success' => true, 'url' => $res['data']['authorization_url']];
    }

    /**
     * Check a payment with Paystack and, if it went through for the full amount, mark the order paid.
     * Safe to call more than once (the callback and the webhook may both arrive).
     * @return array{success:bool, order_ref?:string, error?:string}
     */
    public function confirm(string $reference): array
    {
        if (!preg_match('/^(CY-\d{5})-[a-f0-9]{6}$/', $reference, $m)) {
            return ['success' => false, 'error' => 'That payment reference isn\'t one of ours.'];
        }
        $orders = new OrderClass();
        $order = $orders->getOrderByRef($m[1]);
        if ($order === null) {
            return ['success' => false, 'error' => 'We couldn\'t find the order for this payment.'];
        }
        if ($order['payment_status'] === 'paid') {
            return ['success' => true, 'order_ref' => $order['order_ref']];
        }
        $_SESSION['paystack_checked'][$reference] = time();
        $res = $this->call('GET', '/transaction/verify/' . rawurlencode($reference));
        $data = $res['data'] ?? [];
        $paid = ($res['status'] ?? false) && ($data['status'] ?? '') === 'success'
            && (int) ($data['amount'] ?? 0) === (int) round((float) $order['total'] * 100)
            && strtoupper((string) ($data['currency'] ?? '')) === 'GHS';
        if (!$paid) {
            return ['success' => false, 'order_ref' => $order['order_ref'],
                    'error' => 'Your payment didn\'t go through. You haven\'t been charged; tap "Pay now" to try again.'];
        }
        if ($orders->markPaid((int) $order['order_id'], $reference)) {
            // First time we hear about it: send the receipt and tell the shop.
            EmailController::orderPlaced($order['order_ref']);
            EmailController::ownerNewOrder($order['order_ref']);
        }
        return ['success' => true, 'order_ref' => $order['order_ref']];
    }

    /**
     * If this order went to Paystack but we never heard back (customer closed the tab), ask Paystack now.
     * Returns the order as it is after the check.
     */
    public function refresh(array $order): array
    {
        if (!self::enabled() || $order['payment_status'] !== 'unpaid' || $order['order_status'] !== 'pending' || empty($order['payment_ref'])) {
            return $order;
        }
        if (time() - ($_SESSION['paystack_checked'][$order['payment_ref']] ?? 0) < 60) {
            return $order;   // just asked (e.g. on the way back from Paystack): no second wait
        }
        $this->confirm($order['payment_ref']);
        return (new OrderClass())->getOrderById((int) $order['order_id']) ?? $order;
    }

    /** Background job: check recent unpaid Paystack attempts. Returns how many turned out to be paid. */
    public static function checkOpenPayments(): int
    {
        if (!self::enabled()) {
            return 0;
        }
        $paid = 0;
        $self = new self();
        foreach ((new OrderClass())->getOpenPaymentAttempts() as $row) {
            if ($self->confirm($row['payment_ref'])['success']) {
                $paid++;
            }
        }
        return $paid;
    }

    /**
     * Ask Paystack to give back the whole payment for a cancelled order. The money goes back to the
     * card or Mobile Money wallet that paid (members and guests alike). Paystack takes a little while
     * to finish it: the order is marked 'requested' now, and 'refunded' once Paystack confirms
     * (refund webhook, or refundCheck() when the admin opens the order).
     * @return array{success:bool, error?:string}
     */
    public function refund(array $order): array
    {
        if (!self::enabled() || empty($order['payment_ref'])) {
            return ['success' => false, 'error' => 'This order was not paid through Paystack, so refund it by hand and then mark it as refunded.'];
        }
        $amount = (float) $order['total'];
        $res = $this->call('POST', '/refund', [
            'transaction'   => $order['payment_ref'],
            'amount'        => (int) round($amount * 100),   // pesewas
            'currency'      => 'GHS',
            'customer_note' => 'Refund for cancelled order #' . $order['order_ref'],
            'merchant_note' => 'Order #' . $order['order_ref'] . ' cancelled',
        ]);
        if (!($res['status'] ?? false)) {
            error_log('Paystack refund failed for ' . $order['order_ref'] . ': ' . ($res['message'] ?? 'no reply'));
            return ['success' => false, 'error' => 'Paystack could not start the refund: ' . ($res['message'] ?? 'no reply. Please try again in a moment.')];
        }
        $refundId = (string) ($res['data']['id'] ?? '');
        $done = ($res['data']['status'] ?? '') === 'processed';
        (new OrderClass())->recordRefund((int) $order['order_id'], $done ? 'refunded' : 'requested', $amount, $refundId !== '' ? $refundId : 'paystack');
        return ['success' => true];
    }

    /** A refund sent to Paystack is still going through: ask Paystack how it is doing. Returns the order as it is now. */
    public function refundCheck(array $order): array
    {
        if (!self::enabled() || ($order['refund_status'] ?? '') !== 'requested' || !ctype_digit((string) $order['refund_ref'])) {
            return $order;
        }
        $res = $this->call('GET', '/refund/' . $order['refund_ref']);
        $status = (string) ($res['data']['status'] ?? '');
        if ($status === 'processed') {
            (new OrderClass())->settleRefund((int) $order['order_id'], 'refunded');
        } elseif ($status === 'failed') {
            (new OrderClass())->settleRefund((int) $order['order_id'], 'failed');
        }
        return (new OrderClass())->getOrderById((int) $order['order_id']) ?? $order;
    }

    /** A webhook is genuine when Paystack signed the body with our secret key. */
    public static function validSignature(string $body, string $signature): bool
    {
        return self::enabled() && $signature !== '' && hash_equals(hash_hmac('sha512', $body, PAYSTACK_SECRET_KEY), $signature);
    }

    private function call(string $method, string $path, ?array $body = null): array
    {
        $ch = curl_init(self::API . $path);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . PAYSTACK_SECRET_KEY, 'Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) {
            error_log('Paystack: ' . $err);
            return [];
        }
        return json_decode($raw, true) ?: [];
    }
}
