<?php
/**
 * Paystack calls this in the background when a payment succeeds, in case the customer closed the page
 * before coming back, and when a refund finishes or fails. Only requests signed with our secret key are accepted.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/PaystackController.php';

$body = (string) file_get_contents('php://input');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !PaystackController::validSignature($body, (string) ($_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? ''))) {
    http_response_code(401);
    exit;
}
$event = json_decode($body, true);
if (($event['event'] ?? '') === 'charge.success' && !empty($event['data']['reference'])) {
    (new PaystackController())->confirm((string) $event['data']['reference']);   // checks with Paystack again
}
// A refund we asked for has finished (or failed): find the order by the payment it refunds.
if (in_array($event['event'] ?? '', ['refund.processed', 'refund.failed'], true)) {
    $paymentRef = (string) ($event['data']['transaction_reference'] ?? $event['data']['transaction']['reference'] ?? '');
    $order = $paymentRef !== '' ? (new OrderClass())->getOrderByPaymentRef($paymentRef) : null;
    if ($order !== null) {
        (new PaystackController())->refundCheck($order);   // asks Paystack itself rather than trusting the message
    }
}
http_response_code(200);
echo 'ok';
