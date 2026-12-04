<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/OrderController.php';

$orderCtrl = new OrderController();
$orderId = int_param($_GET, 'id');
$order = $orderId ? $orderCtrl->getOrderById($orderId) : null;
if ($order === null) {
    flash('error', 'Order not found.');
    redirect('views/admin/orders.php');
}
$grouped = $orderCtrl->getOrderItemsGrouped($orderId);
$nextStatuses = OrderController::NEXT_STATUSES[$order['order_status']] ?? [];
$buttonLabels = ['confirmed' => 'Confirm Order', 'dispatched' => 'Dispatch Package', 'delivered' => 'Complete Delivery', 'cancelled' => 'Cancel Order'];

// Ready-made messages for contacting the customer.
$waNumber = preg_replace('/\D+/', '', $order['ship_phone']);
if (str_starts_with($waNumber, '0')) {
    $waNumber = '233' . substr($waNumber, 1);
}
$message = 'Hello ' . explode(' ', $order['ship_name'])[0] . ', this is Coloured Yarns and More. Your order #' . $order['order_ref'] . ' is now ' . $order['order_status'] . '.';
$customerEmail = '';
if ($order['customer_id'] !== null) {
    require_once APP_ROOT . '/controllers/CustomerController.php';
    $customerEmail = (new CustomerController())->getCustomer((int) $order['customer_id'])['customer_email'] ?? '';
}

$adminTitle = 'Order #' . $order['order_ref'];
$adminTab = 'orders';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active">
  <div class="admin-panel-header">
    <h3>Order Details: #<?= e($order['order_ref']) ?></h3>
    <a class="btn btn-secondary btn-sm" href="<?= url('views/admin/orders.php') ?>"><i class="ri-arrow-left-line"></i> Back to Orders</a>
  </div>

  <div class="admin-card">
    <div class="order-detail-grid">
      <div class="order-info-section">
        <h4>Shipping Details</h4>
        <p><strong>Name:</strong> <?= e($order['ship_name']) ?></p>
        <p><strong>Phone:</strong> <a href="tel:<?= e($order['ship_phone']) ?>"><?= e($order['ship_phone']) ?></a></p>
        <p><strong>Region:</strong> <?= e($order['ship_region']) ?></p>
        <p><strong>Address:</strong> <?= e($order['ship_address']) ?></p>
        <p><strong>Notes:</strong> <?= e($order['ship_notes'] ?: 'None') ?></p>
        <p><strong>Account:</strong> <?= $customerEmail !== '' ? e($customerEmail) : 'Guest checkout' ?></p>
      </div>

      <div class="order-info-section">
        <h4>Payment Information</h4>
        <p><strong>Method:</strong> <?= $order['payment_method'] === 'momo' ? 'Mobile Money (MoMo)' : 'Credit / Debit Card' ?></p>
        <?php if ($order['payment_method'] === 'momo'): ?>
          <p><strong>MoMo Provider:</strong> <?= e($order['momo_provider']) ?></p>
          <p><strong>MoMo Number:</strong> <?= e($order['momo_number']) ?></p>
        <?php endif; ?>
        <p><strong>Invoice No:</strong> <?= (int) $order['invoice_no'] ?></p>
        <p><strong>Order Date:</strong> <?= e(date('M j, Y g:i A', strtotime($order['order_date']))) ?></p>
        <p><strong>Status:</strong> <span class="badge-status <?= e($order['order_status']) ?>"><?= e($order['order_status']) ?></span></p>
      </div>
    </div>

    <h4 style="margin-top: 24px; margin-bottom: 12px; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;">Items Ordered</h4>
    <div class="admin-table-wrapper" style="margin-bottom: 24px;">
      <table class="admin-table">
        <thead>
          <tr><th>Product</th><th>Size</th><th>Color</th><th>Price</th><th>Qty</th><th>Total</th></tr>
        </thead>
        <tbody>
          <?php
            // Loose items first, then each gift box as a labelled group.
            $groups = [['box' => null, 'items' => $grouped['lines']]];
            foreach ($grouped['boxes'] as $gb) {
                $groups[] = ['box' => $gb, 'items' => $gb['items']];
            }
          ?>
          <?php foreach ($groups as $group): ?>
            <?php if ($group['box']): $gb = $group['box']; ?>
              <tr class="admin-gift-head">
                <td colspan="6">
                  <div class="admin-gift-head-inner">
                    <span class="admin-gift-name"><i class="ri-gift-2-line"></i> <?= e($gb['name']) ?></span>
                    <?php if ($gb['hide_prices']): ?>
                      <span class="admin-gift-badge"><i class="ri-eye-off-line"></i> No prices in the box</span>
                    <?php endif; ?>
                  </div>
                  <p class="admin-gift-tag"><strong>Tag on the lid:</strong>
                    <?= $gb['to'] !== '' ? 'For ' . e($gb['to']) : 'A Gift From Accra' ?> &middot; <?= $gb['from'] !== '' ? 'With love from ' . e($gb['from']) : 'With love' ?>
                  </p>
                  <?php if ($gb['message'] !== ''): ?>
                    <p class="admin-gift-note"><strong>Print and place inside the box:</strong> &ldquo;<?= e($gb['message']) ?>&rdquo;</p>
                  <?php else: ?>
                    <p class="admin-gift-note is-empty">No note to put inside.</p>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endif; ?>
            <?php foreach ($group['items'] as $item): ?>
              <tr<?= $group['box'] ? ' class="admin-gift-row"' : '' ?>>
                <td>
                  <div style="display: flex; align-items: center; gap: 12px;">
                    <img class="admin-table-thumb" src="<?= e(product_img($item['product_image'])) ?>" alt="" />
                    <span style="font-weight: 500;"><?= e($item['product_title']) ?></span>
                  </div>
                </td>
                <td><span class="size-badge"><?= e($item['size']) ?></span></td>
                <td>
                  <?php if ($item['color_name']): ?>
                    <span class="color-chip"><span class="color-circle" style="background-color: <?= e($item['color_hex']) ?>;"></span><?= e($item['color_name']) ?></span>
                  <?php else: ?>-<?php endif; ?>
                </td>
                <td><?= money($item['unit_price']) ?></td>
                <td><?= (int) $item['qty'] ?></td>
                <td style="font-weight: 600;"><?= money($item['unit_price'] * $item['qty']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="order-detail-summary-wrapper">
      <div class="order-detail-summary-row"><span>Subtotal</span><span><?= money($order['subtotal']) ?></span></div>
      <?php if ($grouped['boxes']): ?>
        <div class="order-detail-summary-row"><span>Gift Wrapping</span><span><?= money($order['gift_wrap_total']) ?></span></div>
      <?php endif; ?>
      <div class="order-detail-summary-row"><span>Delivery Fee</span><span><?= money($order['delivery_fee']) ?></span></div>
      <div class="order-detail-summary-row total"><span>Total Amount</span><span><?= money($order['total']) ?></span></div>
    </div>

    <div class="order-status-controller-panel">
      <h4>Update Order Status</h4>
      <div class="status-action-buttons">
        <?php if (!$nextStatuses): ?>
          <p class="placeholder-text" style="text-align: left; margin: 0;">This order is <?= e(strtoupper($order['order_status'])) ?>. No further changes are possible.</p>
        <?php endif; ?>
        <?php foreach ($nextStatuses as $next): ?>
          <form action="<?= url('actions/update_order_status_action.php') ?>" method="POST" class="inline-form<?= $next === 'cancelled' ? ' js-confirm' : '' ?>"
                <?= $next === 'cancelled' ? 'data-confirm="Cancel this order? Its stock will be put back."' : '' ?>>
            <?= csrf_field() ?>
            <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>" />
            <input type="hidden" name="status" value="<?= e($next) ?>" />
            <button type="submit" class="btn-status-action <?= $next === 'cancelled' ? 'danger' : 'primary' ?>"><?= e($buttonLabels[$next]) ?></button>
          </form>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="order-status-controller-panel" style="margin-top: 24px; border-top: 1px dashed var(--border-light); padding-top: 20px;">
      <h4>Notify Customer</h4>
      <div class="status-action-buttons">
        <a class="btn-status-action" target="_blank" rel="noopener" href="https://wa.me/<?= e($waNumber) ?>?text=<?= rawurlencode($message) ?>" style="background-color: #25D366; border-color: #25D366; color: #fff; border-radius: 0px; display: inline-flex; align-items: center; gap: 8px;">
          <i class="ri-whatsapp-line"></i> WhatsApp Customer
        </a>
        <?php if ($customerEmail !== ''): ?>
          <a class="btn-status-action" href="mailto:<?= e($customerEmail) ?>?subject=<?= rawurlencode('Your order #' . $order['order_ref']) ?>&body=<?= rawurlencode($message) ?>" style="background-color: var(--accent-royal); border-color: var(--accent-royal); color: #fff; border-radius: 0px; display: inline-flex; align-items: center; gap: 8px;">
            <i class="ri-mail-line"></i> Email Customer
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
