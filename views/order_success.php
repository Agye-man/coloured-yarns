<?php
/**
 * Order summary for the customer: shown right after checkout (?placed=1) and
 * whenever they open an order from My Account.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/OrderController.php';
require_once APP_ROOT . '/controllers/CustomOrderController.php';

// Only the shopper who placed the order (same session) or the account owner may see it.
$ref = (string) ($_GET['ref'] ?? '');
$orderCtrl = new OrderController();
$order = $ref !== '' ? $orderCtrl->getOrderByRef($ref) : null;
$sameSession = $order !== null && ($_SESSION['last_order_ref'] ?? '') === $order['order_ref'];
$allowed = $order !== null && (
    $sameSession || (is_logged_in() && (int) $order['customer_id'] === current_customer_id())
);
if (!$allowed) {
    redirect('index.php');
}
$grouped = $orderCtrl->getOrderItemsGrouped((int) $order['order_id']);
$status = $order['order_status'];
$justPlaced = $sameSession && isset($_GET['placed']);

// Progress tracker
$steps = ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'dispatched' => 'On its way', 'delivered' => 'Delivered'];
$stepIndex = array_search($status, array_keys($steps), true);
$statusNote = [
    'pending'    => 'We\'re checking your payment. We\'ll message you on ' . $order['ship_phone'] . ' to confirm.',
    'confirmed'  => 'Payment received. Your order is being prepared in our Accra workshop.',
    'dispatched' => 'Your order is on its way. Our rider will call ' . $order['ship_phone'] . ' before arriving.',
    'delivered'  => 'Delivered. We hope you love it!',
    'cancelled'  => 'This order was cancelled. If you have already paid, we will refund you.',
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
          <p>We'll contact you on <strong><?= e($order['ship_phone']) ?></strong> by WhatsApp or phone within 2 hours to confirm payment and your delivery day.</p>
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
      <span class="os-status os-status--<?= e($status) ?>"><?= e($status === 'dispatched' ? 'On its way' : ucfirst($status)) ?></span>
    </header>

    <section class="os-progress">
      <?php if ($stepIndex !== false): ?>
        <ol class="os-track" aria-label="Order progress">
          <?php $i = 0; foreach ($steps as $label): ?>
            <li class="<?= $i < $stepIndex ? 'is-done' : ($i === $stepIndex ? 'is-current' : '') ?>"<?= $i === $stepIndex ? ' aria-current="step"' : '' ?>>
              <span class="os-track-dot"><?php if ($i <= $stepIndex): ?><i class="ri-check-line" aria-hidden="true"></i><?php endif; ?></span>
              <span class="os-track-label"><?= e($label) ?></span>
            </li>
          <?php $i++; endforeach; ?>
        </ol>
      <?php endif; ?>
      <p class="os-note<?= $status === 'cancelled' ? ' is-cancelled' : '' ?>">
        <i class="<?= $status === 'cancelled' ? 'ri-close-circle-line' : 'ri-information-line' ?>" aria-hidden="true"></i> <?= e($statusNote) ?>
      </p>
      <?php if (OrderController::customerCanCancel($order)): ?>
        <form class="os-cancel js-confirm" action="<?= url('actions/cancel_order_action.php') ?>" method="POST"
              data-confirm="Cancel order #<?= e($order['order_ref']) ?>? This can't be undone.">
          <?= csrf_field() ?>
          <input type="hidden" name="ref" value="<?= e($order['order_ref']) ?>" />
          <p>Changed your mind? You can cancel this order until it's on its way.<?= $status === 'confirmed' ? ' We will refund your payment.' : '' ?></p>
          <button type="submit" class="os-cancel-btn"><i class="ri-close-line" aria-hidden="true"></i> Cancel order</button>
        </form>
      <?php elseif (in_array($status, ['dispatched', 'delivered'], true)): ?>
        <p class="os-cancel-off">This order has left our workshop, so it can no longer be cancelled. Need help? <a href="https://wa.me/233200000000" target="_blank" rel="noopener">Message us on WhatsApp</a>.</p>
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
            <div><dt>Delivery</dt><dd><?= (float) $order['delivery_fee'] > 0 ? money($order['delivery_fee']) : 'Free' ?></dd></div>
            <div class="os-total"><dt>Total</dt><dd><?= money($order['total']) ?></dd></div>
          </dl>
        </section>

        <section class="os-card">
          <h2 class="os-card-title">Delivery</h2>
          <p class="os-strong"><?= e($order['ship_name']) ?></p>
          <p><?= e($order['ship_phone']) ?></p>
          <p><?= e($order['ship_address']) ?></p>
          <p><?= e($order['ship_region']) ?></p>
          <?php if ($order['ship_notes']): ?><p class="os-muted">Note for the rider: <?= e($order['ship_notes']) ?></p><?php endif; ?>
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
          <p class="os-muted"><?= ['pending' => 'Waiting for payment check', 'cancelled' => 'Cancelled'][$status] ?? 'Paid' ?></p>
        </section>
      </aside>
    </div>

    <div class="os-actions">
      <a class="btn btn-primary" href="<?= url('views/all_products.php') ?>">Continue shopping</a>
      <?php if (is_logged_in()): ?>
        <a class="os-link" href="<?= url('views/account/my_account.php?tab=orders') ?>">All my orders</a>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
