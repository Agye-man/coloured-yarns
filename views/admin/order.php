<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/OrderController.php';
require_once APP_ROOT . '/controllers/CustomOrderController.php';

$orderCtrl = new OrderController();
$orderId = int_param($_GET, 'id');
$order = $orderId ? $orderCtrl->getOrderById($orderId) : null;
if ($order === null) {
    flash('error', 'Order not found.');
    redirect('views/admin/orders.php');
}
$grouped = $orderCtrl->getOrderItemsGrouped($orderId);
$status = $order['order_status'];
$nextStatuses = OrderController::NEXT_STATUSES[$status] ?? [];
$moveOn = array_values(array_filter($nextStatuses, fn ($s) => $s !== 'cancelled'));
$canCancel = in_array('cancelled', $nextStatuses, true);
$buttonLabels = [
    'confirmed'  => ['Confirm order', 'Payment received and checked'],
    'dispatched' => ['Mark as dispatched', 'Handed to the rider'],
    'delivered'  => ['Mark as delivered', 'The customer has it'],
];

// Progress along the order workflow.
$steps = ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'dispatched' => 'Dispatched', 'delivered' => 'Delivered'];
$stepIndex = array_search($status, array_keys($steps), true);

// Every piece, for the item count.
$pieceCount = array_sum(array_map('intval', array_column($grouped['lines'], 'qty')));
foreach ($grouped['boxes'] as $gb) {
    $pieceCount += array_sum(array_map('intval', array_column($gb['items'], 'qty')));
}
$hasCustom = (bool) array_filter($grouped['lines'], fn ($l) => $l['custom_id'] !== null);

// Ready-made messages for contacting the customer.
$waNumber = preg_replace('/\D+/', '', $order['ship_phone']);
if (str_starts_with($waNumber, '0')) {
    $waNumber = '233' . substr($waNumber, 1);
}
$message = 'Hello ' . explode(' ', $order['ship_name'])[0] . ', this is Coloured Yarns and More. Your order #' . $order['order_ref'] . ' is now ' . $status . '.';
$customerEmail = '';
if ($order['customer_id'] !== null) {
    require_once APP_ROOT . '/controllers/CustomerController.php';
    $customerEmail = (new CustomerController())->getCustomer((int) $order['customer_id'])['customer_email'] ?? '';
}

/** One order line: photo, name, options, quantity x price and line total. */
function order_line(array $item): void
{
    ?>
    <div class="od-line">
      <img src="<?= e(product_img($item['product_image'])) ?>" alt="" />
      <div class="od-line-info">
        <span class="od-line-name"><?= e($item['product_title']) ?></span>
        <?php if ($item['custom_id'] !== null): ?>
          <a class="admin-custom-tag" href="<?= url('views/admin/custom_order.php?id=' . (int) $item['custom_id']) ?>"><i class="ri-scissors-cut-line" aria-hidden="true"></i> Custom #<?= (int) $item['custom_id'] ?></a>
          <ul class="custom-spec">
            <?php foreach (CustomOrderController::spec($item) as $label => $value): ?>
              <li><span><?= e($label) ?>:</span> <?= e($value) ?></li>
            <?php endforeach; ?>
            <?php if ($item['lead_time']): ?><li><span>Promised in:</span> <?= e($item['lead_time']) ?></li><?php endif; ?>
            <li><span>Tailor:</span> <?= $item['tailor_name'] ? e($item['tailor_name']) : '<a href="' . url('views/admin/custom_order.php?id=' . (int) $item['custom_id']) . '#tailor">Not given yet</a>' ?></li>
          </ul>
        <?php else: ?>
          <div class="od-line-opts">
            <span class="od-opt"><?= e($item['size']) ?></span>
            <?php if ($item['color_name']): ?>
              <span class="od-opt"><span class="color-circle" style="background-color: <?= e($item['color_hex']) ?>;"></span><?= e($item['color_name']) ?></span>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
      <span class="od-line-qty"><?= (int) $item['qty'] ?> &times; <?= money($item['unit_price']) ?></span>
      <span class="od-line-total"><?= money($item['unit_price'] * $item['qty']) ?></span>
    </div>
    <?php
}

$adminActions = '<a class="btn btn-secondary btn-sm" href="' . url('views/admin/orders.php') . '"><i class="ri-arrow-left-line"></i> All orders</a>';
$adminTitle = 'Order #' . $order['order_ref'];
$adminTab = 'orders';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active od">
  <p class="od-meta">
    <span class="dash-status is-<?= e($status) ?>"><i class="<?= [
        'pending' => 'ri-time-line', 'confirmed' => 'ri-check-line', 'dispatched' => 'ri-truck-line',
        'delivered' => 'ri-checkbox-circle-line', 'cancelled' => 'ri-close-circle-line'][$status] ?? 'ri-time-line' ?>" aria-hidden="true"></i> <?= e(ucfirst($status)) ?></span>
    <span>Placed <?= e(date('M j, Y \a\t g:i A', strtotime($order['order_date']))) ?></span>
    <span>Invoice <?= (int) $order['invoice_no'] ?></span>
  </p>

  <?php if ($status === 'cancelled'): ?>
    <div class="od-cancelled"><i class="ri-close-circle-line" aria-hidden="true"></i> This order was cancelled. Stock for shop pieces was put back.</div>
  <?php else: ?>
    <ol class="od-track" aria-label="Order progress">
      <?php $i = 0; foreach ($steps as $key => $label): ?>
        <li class="<?= $i < $stepIndex ? 'is-done' : ($i === $stepIndex ? 'is-current' : '') ?>"<?= $i === $stepIndex ? ' aria-current="step"' : '' ?>>
          <span class="od-track-dot"><?php if ($i <= $stepIndex): ?><i class="ri-check-line" aria-hidden="true"></i><?php endif; ?></span>
          <span class="od-track-label"><?= e($label) ?></span>
        </li>
      <?php $i++; endforeach; ?>
    </ol>
  <?php endif; ?>

  <div class="od-grid">
    <section class="dash-card od-items">
      <div class="dash-card-head">
        <h2 class="dash-card-title">Items</h2>
        <span class="dash-card-meta"><?= $pieceCount ?> <?= $pieceCount === 1 ? 'piece' : 'pieces' ?></span>
      </div>

      <?php foreach ($grouped['lines'] as $item) order_line($item); ?>

      <?php foreach ($grouped['boxes'] as $gb): ?>
        <div class="od-box">
          <div class="od-box-head">
            <span class="od-box-name"><i class="ri-gift-2-line" aria-hidden="true"></i> <?= e($gb['name']) ?></span>
            <?php if ($gb['hide_prices']): ?><span class="od-box-flag"><i class="ri-eye-off-line" aria-hidden="true"></i> No prices in the box</span><?php endif; ?>
          </div>
          <p class="od-box-note"><span>Tag on the lid</span> <?= $gb['to'] !== '' ? 'For ' . e($gb['to']) : 'A Gift From Accra' ?> &middot; <?= $gb['from'] !== '' ? 'With love from ' . e($gb['from']) : 'With love' ?></p>
          <?php if ($gb['message'] !== ''): ?>
            <p class="od-box-note"><span>Print and place inside</span> &ldquo;<?= e($gb['message']) ?>&rdquo;</p>
          <?php else: ?>
            <p class="od-box-note"><span>Note inside</span> None</p>
          <?php endif; ?>
          <?php foreach ($gb['items'] as $item) order_line($item); ?>
        </div>
      <?php endforeach; ?>

      <dl class="od-totals">
        <div><dt>Subtotal</dt><dd><?= money($order['subtotal']) ?></dd></div>
        <?php if ($grouped['boxes']): ?>
          <div><dt>Gift wrapping</dt><dd><?= (float) $order['gift_wrap_total'] > 0 ? money($order['gift_wrap_total']) : 'Free' ?></dd></div>
        <?php endif; ?>
        <div><dt>Delivery</dt><dd><?= (float) $order['delivery_fee'] > 0 ? money($order['delivery_fee']) : 'Free' ?></dd></div>
        <div class="is-total"><dt>Total</dt><dd><?= money($order['total']) ?></dd></div>
      </dl>
    </section>

    <aside class="od-side">
      <section class="dash-card od-next">
        <h2 class="od-side-title">Next step</h2>
        <?php if (!$nextStatuses): ?>
          <p class="od-done"><?= $status === 'delivered' ? 'Delivered. Nothing more to do.' : 'Cancelled. Nothing more to do.' ?></p>
        <?php endif; ?>
        <?php foreach ($moveOn as $next): ?>
          <form action="<?= url('actions/update_order_status_action.php') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>" />
            <input type="hidden" name="status" value="<?= e($next) ?>" />
            <button type="submit" class="btn btn-primary od-next-btn"><?= e($buttonLabels[$next][0]) ?></button>
            <small class="od-next-hint"><?= e($buttonLabels[$next][1]) ?></small>
          </form>
        <?php endforeach; ?>
        <?php if ($canCancel): ?>
          <form action="<?= url('actions/update_order_status_action.php') ?>" method="POST" class="js-confirm"
                data-confirm="Cancel this order?<?= $hasCustom ? ' Custom pieces are made to order, so only shop pieces go back into stock.' : ' Its stock will be put back.' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>" />
            <input type="hidden" name="status" value="cancelled" />
            <button type="submit" class="od-cancel-btn">Cancel order</button>
          </form>
        <?php endif; ?>
      </section>

      <section class="dash-card">
        <h2 class="od-side-title">Customer</h2>
        <p class="od-strong"><?= e($order['ship_name']) ?></p>
        <p><a href="tel:<?= e($order['ship_phone']) ?>"><?= e($order['ship_phone']) ?></a></p>
        <p class="od-muted"><?= $customerEmail !== '' ? e($customerEmail) : 'Guest checkout' ?></p>
        <div class="od-contact">
          <a class="od-contact-btn is-wa" target="_blank" rel="noopener" href="https://wa.me/<?= e($waNumber) ?>?text=<?= rawurlencode($message) ?>"><i class="ri-whatsapp-line" aria-hidden="true"></i> WhatsApp</a>
          <?php if ($customerEmail !== ''): ?>
            <a class="od-contact-btn" href="mailto:<?= e($customerEmail) ?>?subject=<?= rawurlencode('Your order #' . $order['order_ref']) ?>&body=<?= rawurlencode($message) ?>"><i class="ri-mail-line" aria-hidden="true"></i> Email</a>
          <?php endif; ?>
        </div>
      </section>

      <section class="dash-card">
        <h2 class="od-side-title">Delivery</h2>
        <p class="od-strong"><?= e($order['ship_region']) ?></p>
        <p><?= e($order['ship_address']) ?></p>
        <?php if ($order['ship_notes']): ?><p class="od-muted">Rider: <?= e($order['ship_notes']) ?></p><?php endif; ?>
      </section>

      <section class="dash-card">
        <h2 class="od-side-title">Payment</h2>
        <?php if ($order['payment_method'] === 'momo'): ?>
          <p class="od-strong">Mobile Money</p>
          <p><?= e($order['momo_provider']) ?> &middot; <?= e($order['momo_number']) ?></p>
        <?php else: ?>
          <p class="od-strong">Card</p>
          <p class="od-muted">Send the customer a secure payment link.</p>
        <?php endif; ?>
        <p class="od-muted"><?= ['pending' => 'Waiting for payment check', 'cancelled' => 'Cancelled'][$status] ?? 'Payment confirmed' ?> &middot; <?= money($order['total']) ?></p>
      </section>
    </aside>
  </div>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
