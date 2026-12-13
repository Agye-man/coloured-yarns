<?php
/**
 * Order summary for the customer: shown right after checkout (?placed=1) and
 * whenever they open an order from My Account.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/OrderController.php';
require_once APP_ROOT . '/controllers/CustomOrderController.php';
require_once APP_ROOT . '/controllers/PaystackController.php';

// Only the shopper who placed the order (same session), the account owner, or someone with
// the private link from the order emails (?t=, how guests come back to their order) may see it.
$ref = (string) ($_GET['ref'] ?? '');
$orderCtrl = new OrderController();
$order = $ref !== '' ? $orderCtrl->getOrderByRef($ref) : null;
if ($order !== null) {
    OrderController::rememberLinkAccess($order, (string) ($_GET['t'] ?? ''));
}
if ($order === null || !OrderController::canAccess($order)) {
    redirect('index.php');
}
$sameSession = ($_SESSION['last_order_ref'] ?? '') === $order['order_ref'];
$order = (new PaystackController())->refresh($order);   // paid but closed the tab? ask Paystack
$grouped = $orderCtrl->getOrderItemsGrouped((int) $order['order_id']);
$status = $order['order_status'];
$justPlaced = $sameSession && isset($_GET['placed']);
// Paid online? If not (payment cancelled or failed), offer "Pay now".
$isPaid = ($order['payment_status'] ?? '') === 'paid';
$awaitingPayment = PaystackController::enabled() && ($order['payment_status'] ?? 'unpaid') === 'unpaid' && $status === 'pending';

// Progress tracker
$pickup = is_pickup($order);
$steps = $pickup
    ? ['pending' => 'Placed', 'confirmed' => 'Ready for pickup', 'delivered' => 'Collected']
    : ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'dispatched' => 'On its way', 'delivered' => 'Delivered'];
$stepIndex = array_search($status, array_keys($steps), true);
$statusNote = [
    'pending'    => $awaitingPayment ? 'Waiting for your payment. Your pieces are held for you.'
                    : ($isPaid ? 'Payment received. We\'re getting your order ready and will let you know once it\'s packed.'
                               : 'We\'re checking your payment. We\'ll message you on ' . $order['ship_phone'] . ' to confirm.'),
    'confirmed'  => $pickup
                    ? 'Your order is ready to collect from our shop (' . SHOP_HOURS . '). Please bring your order number.'
                    : 'Your order is packed and ready. We\'ll let you know as soon as it\'s on its way.',
    'dispatched' => 'Your order is on its way. Our rider will call ' . $order['ship_phone'] . ' before arriving.',
    'delivered'  => $pickup ? 'Collected. We hope you love it!' : 'Delivered. We hope you love it!',
    'cancelled'  => !$isPaid ? 'This order was cancelled.' : [
        'requested' => 'This order was cancelled. Your refund of ' . money($order['refund_amount'] ?? $order['total']) . ' is on its way to the ' . ($order['payment_method'] === 'momo' ? 'Mobile Money wallet' : 'card') . ' you paid with. It usually shows within a few days.',
        'refunded'  => 'This order was cancelled and ' . money($order['refund_amount'] ?? $order['total']) . ' has been refunded to you.',
    ][$order['refund_status'] ?? 'none'] ?? 'This order was cancelled. We will refund your payment of ' . money($order['total']) . ' shortly.',
][$status] ?? '';

$pieceCount = array_sum(array_map(fn ($l) => (int) $l['qty'], $grouped['lines']));
foreach ($grouped['boxes'] as $b) {
    $pieceCount += array_sum(array_map(fn ($l) => (int) $l['qty'], $b['items']));
}

/** "Emerald Gold / M" for a line. */
function os_variant(array $item): string
{
    return trim(($item['color_name'] ? $item['color_name'] . ' / ' : '') . $item['size'], ' /');
}

$pageTitle = 'Order #' . $order['order_ref'] . ' | Coloured Yarns and More';
$pageCss = ['css/order.css'];
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active os">
  <div class="container os-wrap">
    <div class="breadcrumb-container">
      <a href="<?= url('index.php') ?>" class="breadcrumb-link">HOME</a>
      <?php if (is_logged_in()): ?>
        <span class="breadcrumb-separator">›</span>
        <a href="<?= url('views/account/my_account.php?tab=orders') ?>" class="breadcrumb-link">MY ORDERS</a>
      <?php endif; ?>
      <span class="breadcrumb-separator">›</span>
      <span class="breadcrumb-active">ORDER #<?= e($order['order_ref']) ?></span>
    </div>

    <?php if ($justPlaced): ?>
      <div class="os-thanks" role="status">
        <i class="ri-checkbox-circle-fill" aria-hidden="true"></i>
        <div>
          <h2>Medaase! Your order is in.</h2>
          <?php if (($order['payment_status'] ?? '') === 'paid'): ?>
            <p>Payment received. We'll contact you on <strong><?= e($order['ship_phone']) ?></strong> by WhatsApp or phone to arrange your delivery day.</p>
          <?php else: ?>
            <p>We'll contact you on <strong><?= e($order['ship_phone']) ?></strong> by WhatsApp or phone within 2 hours to confirm payment and your delivery day.</p>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <header class="os-head">
      <div>
        <h1 class="section-title os-title">Order #<?= e($order['order_ref']) ?></h1>
        <p class="os-meta">
          Placed <?= e(date('M j, Y \a\t g:i A', strtotime($order['order_date']))) ?>
          <span aria-hidden="true">·</span> <?= $pieceCount ?> <?= $pieceCount === 1 ? 'piece' : 'pieces' ?>
        </p>
      </div>
      <span class="os-status os-status--<?= e($status) ?>"><?= e($steps[$status] ?? ucfirst($status)) ?></span>
    </header>

    <section class="os-progress">
      <?php if ($stepIndex !== false): ?>
        <ol class="os-track" aria-label="Order progress">
          <?php
            // Same icons as the admin uses for these statuses.
            $stepIcons = ['pending' => 'ri-time-line', 'confirmed' => $pickup ? 'ri-store-2-line' : 'ri-check-line', 'dispatched' => 'ri-truck-line', 'delivered' => 'ri-checkbox-circle-line'];
            $i = 0; foreach ($steps as $stepKey => $label):
          ?>
            <li class="<?= $i < $stepIndex ? 'is-done' : ($i === $stepIndex ? 'is-current' : '') ?>"<?= $i === $stepIndex ? ' aria-current="step"' : '' ?>>
              <span class="os-track-dot"><i class="<?= $stepIcons[$stepKey] ?>" aria-hidden="true"></i></span>
              <span class="os-track-label"><?= e($label) ?></span>
            </li>
          <?php $i++; endforeach; ?>
        </ol>
      <?php endif; ?>
      <p class="os-note<?= $status === 'cancelled' ? ' is-cancelled' : '' ?>">
        <i class="<?= $status === 'cancelled' ? 'ri-close-circle-line' : 'ri-information-line' ?>" aria-hidden="true"></i> <?= e($statusNote) ?>
      </p>
      <?php if ($awaitingPayment): ?>
        <form class="os-pay" id="osPay" action="<?= url('actions/paystack_pay.php') ?>" method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="order_ref" value="<?= e($order['order_ref']) ?>" />
          <button type="submit" class="btn btn-primary"><i class="ri-shield-check-line" aria-hidden="true"></i> Pay now &middot; <?= money($order['total']) ?></button>
          <span class="os-pay-note">Secure payment by Paystack<?= PaystackController::testMode() ? ' (test mode)' : '' ?></span>
        </form>
      <?php endif; ?>
      <?php if (OrderController::customerCanCancel($order)): ?>
        <form class="os-cancel js-confirm" id="osCancel" action="<?= url('actions/cancel_order_action.php') ?>" method="POST"
              data-confirm="Cancel order #<?= e($order['order_ref']) ?>? This can't be undone." data-confirm-ok="Cancel order">
          <?= csrf_field() ?>
          <input type="hidden" name="ref" value="<?= e($order['order_ref']) ?>" />
          <p>Changed your mind? You can cancel this order until <?= $pickup ? 'you collect it' : 'it\'s on its way' ?>.<?= $isPaid ? ' We will refund your payment.' : '' ?></p>
          <button type="submit" class="os-cancel-btn"><i class="ri-close-line" aria-hidden="true"></i> Cancel order</button>
        </form>
      <?php elseif (in_array($status, ['dispatched', 'delivered'], true)): ?>
        <p class="os-cancel-off"><?= $pickup ? 'This order has been collected' : 'This order has left our workshop' ?>, so it can no longer be cancelled. Need help? <a href="https://wa.me/<?= e(SHOP_PHONE_INTL) ?>" target="_blank" rel="noopener">Message us on WhatsApp</a>.</p>
      <?php endif; ?>
    </section>

    <div class="os-grid">
      <section class="os-card os-items">
        <h2 class="os-card-title">Your items</h2>

        <?php foreach ($grouped['boxes'] as $box): ?>
          <div class="os-box">
            <div class="os-box-head">
              <span><i class="ri-gift-2-line" aria-hidden="true"></i> <?= e($box['name']) ?></span>
              <strong><?= money($box['items_total']) ?></strong>
            </div>
            <?php if ($box['to'] !== '' || $box['from'] !== ''): ?>
              <p class="os-box-line"><i class="ri-price-tag-3-line" aria-hidden="true"></i> <?= e(implode(' · ', array_filter([$box['to'] !== '' ? 'For ' . $box['to'] : '', $box['from'] !== '' ? 'From ' . $box['from'] : '']))) ?></p>
            <?php endif; ?>
            <?php if ($box['message'] !== ''): ?>
              <p class="os-box-line"><i class="ri-quill-pen-line" aria-hidden="true"></i> &ldquo;<?= e($box['message']) ?>&rdquo;</p>
            <?php endif; ?>
            <?php foreach ($box['items'] as $item): ?>
              <div class="os-line">
                <img src="<?= e(product_img($item['product_image'])) ?>" alt="" />
                <div class="os-line-info">
                  <span class="os-line-name"><?= e($item['product_title']) ?></span>
                  <span class="os-line-meta"><?= e(os_variant($item)) ?><?= (int) $item['qty'] > 1 ? ' · Qty ' . (int) $item['qty'] : '' ?></span>
                </div>
                <span class="os-line-price"><?= money($item['qty'] * $item['unit_price']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>

        <?php foreach ($grouped['lines'] as $item): ?>
          <div class="os-line">
            <img src="<?= e(product_img($item['product_image'])) ?>" alt="" />
            <div class="os-line-info">
              <span class="os-line-name"><?= e($item['product_title']) ?><?php if ($item['custom_id'] !== null): ?> <span class="os-tag">Made for you</span><?php endif; ?></span>
              <?php if ($item['custom_id'] !== null): ?>
                <ul class="custom-spec">
                  <?php foreach (CustomOrderController::spec($item) as $label => $value): ?>
                    <li><span><?= e($label) ?>:</span> <?= e($value) ?></li>
                  <?php endforeach; ?>
                  <?php if ($item['lead_time']): ?><li><span>Ready in:</span> <?= e($item['lead_time']) ?></li><?php endif; ?>
                </ul>
              <?php else: ?>
                <span class="os-line-meta"><?= e(os_variant($item)) ?></span>
              <?php endif; ?>
              <span class="os-line-meta"><?= (int) $item['qty'] ?> &times; <?= money($item['unit_price']) ?></span>
            </div>
            <span class="os-line-price"><?= money($item['qty'] * $item['unit_price']) ?></span>
          </div>
        <?php endforeach; ?>
      </section>

      <aside class="os-side">
        <section class="os-card">
          <h2 class="os-card-title">Summary</h2>
          <dl class="os-totals">
            <div><dt>Subtotal</dt><dd><?= money($order['subtotal']) ?></dd></div>
            <?php if ($grouped['boxes']): ?>
              <div><dt>Gift wrapping</dt><dd><?= (float) $order['gift_wrap_total'] > 0 ? money($order['gift_wrap_total']) : 'Free' ?></dd></div>
            <?php endif; ?>
            <div><dt><?= $pickup ? 'Store pickup' : 'Delivery' ?></dt><dd><?= (float) $order['delivery_fee'] > 0 ? money($order['delivery_fee']) : 'Free' ?></dd></div>
            <div class="os-total"><dt>Total</dt><dd><?= money($order['total']) ?></dd></div>
          </dl>
        </section>

        <section class="os-card">
          <h2 class="os-card-title"><?= $pickup ? 'Store pickup' : 'Delivery' ?></h2>
          <p class="os-strong"><?= e($order['ship_name']) ?></p>
          <p><?= e($order['ship_phone']) ?></p>
          <?php if ($pickup): ?>
            <p><?= e(SHOP_LOCATION) ?></p>
            <p class="os-muted"><?= e(SHOP_HOURS) ?></p>
            <p><a href="<?= e(SHOP_MAP_URL) ?>" target="_blank" rel="noopener" class="os-link">Get directions</a></p>
          <?php else: ?>
            <p><?= e($order['ship_address']) ?></p>
            <p><?= e($order['ship_region']) ?></p>
            <?php if ($order['ship_notes']): ?><p class="os-muted">Note for the rider: <?= e($order['ship_notes']) ?></p><?php endif; ?>
          <?php endif; ?>
        </section>

        <section class="os-card">
          <h2 class="os-card-title">Payment</h2>
          <?php if ($order['payment_method'] === 'momo'): ?>
            <p class="os-strong">Mobile Money</p>
            <p><?= e($order['momo_provider']) ?> · ending <?= e(substr(preg_replace('/\D/', '', (string) $order['momo_number']), -4)) ?></p>
          <?php else: ?>
            <p class="os-strong">Card</p>
            <p class="os-muted">We'll send you a secure payment link.</p>
          <?php endif; ?>
          <p class="os-muted"><?= $isPaid ? (['requested' => 'Paid &middot; refund on its way', 'refunded' => 'Paid &middot; refunded'][$order['refund_status'] ?? 'none'] ?? 'Paid') : (['pending' => 'Waiting for payment check', 'cancelled' => 'Cancelled'][$status] ?? 'Paid') ?></p>
        </section>
      </aside>
    </div>

    <div class="os-actions">
      <a class="btn btn-primary" href="<?= url('views/all_products.php') ?>">Continue shopping</a>
      <?php if (is_logged_in()): ?>
        <a class="os-link" href="<?= url('views/account/my_account.php?tab=orders') ?>">All my orders</a>
      <?php elseif (!empty($order['contact_email']) && !$awaitingPayment): ?>
        <p class="os-guest-note">We've emailed your receipt and a link to track this order to <strong><?= e($order['contact_email']) ?></strong>.</p>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
