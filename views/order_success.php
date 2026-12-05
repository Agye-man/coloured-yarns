<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/OrderController.php';
require_once APP_ROOT . '/controllers/CustomOrderController.php';

// Only the shopper who placed the order (same session) or the account owner may see it.
$ref = (string) ($_GET['ref'] ?? '');
$orderCtrl = new OrderController();
$order = $ref !== '' ? $orderCtrl->getOrderByRef($ref) : null;
$allowed = $order !== null && (
    ($_SESSION['last_order_ref'] ?? '') === $order['order_ref'] ||
    (is_logged_in() && (int) $order['customer_id'] === current_customer_id())
);
if (!$allowed) {
    redirect('index.php');
}
$grouped = $orderCtrl->getOrderItemsGrouped((int) $order['order_id']);

$pageTitle = 'Order received | Coloured Yarns and More';
$bodyClass = 'checkout-active';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container checkout-page-container active">
  <div class="checkout-split">
    <div class="checkout-form-column">
      <div class="checkout-steps">
        <span class="checkout-step-indicator">1. Delivery</span>
        <span class="checkout-step-divider"></span>
        <span class="checkout-step-indicator">2. Payment</span>
        <span class="checkout-step-divider"></span>
        <span class="checkout-step-indicator active">3. Success</span>
      </div>

      <div class="checkout-body">
        <div class="checkout-step-panel checkout-success-panel active">
          <div class="success-animation-icon">
            <i class="ri-checkbox-circle-fill"></i>
          </div>
          <h3 class="success-headline">Medaase! (Thank you)</h3>
          <p class="success-text">
            Your order has been received. Order reference: <strong>#<?= e($order['order_ref']) ?></strong>
          </p>
          <div class="success-rider-details">
            <i class="ri-whatsapp-line"></i>
            <span>Our Accra workshop will contact you on <?= e($order['ship_phone']) ?> by WhatsApp or phone within 2 hours to confirm payment and your delivery schedule.</span>
          </div>
          <div class="checkout-actions">
            <a class="btn btn-primary" href="<?= url('views/all_products.php') ?>" style="width: 100%; text-align: center;">Continue Shopping</a>
          </div>
          <?php if (is_logged_in()): ?>
            <p style="margin-top: 15px; font-size: 0.85rem;"><a href="<?= url('views/account/my_account.php?tab=orders') ?>">View your order history</a></p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <aside class="checkout-summary-column">
      <h2 class="checkout-summary-title">Order Summary</h2>
      <div class="checkout-order-items">
        <?php foreach ($grouped['boxes'] as $giftBox): ?>
          <div class="checkout-order-item">
            <div class="order-gift-thumb" aria-hidden="true"><i class="ri-gift-2-line"></i></div>
            <div class="checkout-order-details">
              <h4 class="checkout-order-name"><?= e($giftBox['name']) ?></h4>
              <ul class="cart-gift-pieces">
                <?php foreach ($giftBox['items'] as $piece): ?>
                  <li><?= e($piece['product_title']) ?> <span><?= $piece['color_name'] ? e($piece['color_name']) . ' / ' : '' ?><?= e($piece['size']) ?></span></li>
                <?php endforeach; ?>
              </ul>
              <?php if ($giftBox['to'] !== '' || $giftBox['from'] !== ''): ?>
                <p class="cart-gift-tag"><i class="ri-price-tag-3-line"></i> <?= $giftBox['to'] !== '' ? 'For ' . e($giftBox['to']) : '' ?><?= $giftBox['to'] !== '' && $giftBox['from'] !== '' ? ' · ' : '' ?><?= $giftBox['from'] !== '' ? 'From ' . e($giftBox['from']) : '' ?></p>
              <?php endif; ?>
              <?php if ($giftBox['message'] !== ''): ?>
                <p class="cart-gift-note"><span>Note inside:</span> &ldquo;<?= e($giftBox['message']) ?>&rdquo;</p>
              <?php endif; ?>
            </div>
            <span class="checkout-order-price"><?= money($giftBox['items_total']) ?></span>
          </div>
        <?php endforeach; ?>
        <?php foreach ($grouped['lines'] as $item): ?>
          <div class="checkout-order-item">
            <img src="<?= e(product_img($item['product_image'])) ?>" alt="<?= e($item['product_title']) ?>" class="checkout-order-img" />
            <div class="checkout-order-details">
              <h4 class="checkout-order-name"><?= e($item['product_title']) ?></h4>
              <?php if ($item['custom_id'] !== null): ?>
                <ul class="custom-spec">
                  <?php foreach (CustomOrderController::spec($item) as $label => $value): ?>
                    <li><span><?= e($label) ?>:</span> <?= e($value) ?></li>
                  <?php endforeach; ?>
                  <?php if ($item['lead_time']): ?><li><span>Ready in:</span> <?= e($item['lead_time']) ?></li><?php endif; ?>
                </ul>
              <?php else: ?>
                <p class="checkout-order-meta"><?= $item['color_name'] ? e($item['color_name']) . ' / ' : '' ?><?= e($item['size']) ?></p>
              <?php endif; ?>
              <span class="checkout-order-qty">Qty <?= (int) $item['qty'] ?></span>
            </div>
            <span class="checkout-order-price"><?= money($item['qty'] * $item['unit_price']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="checkout-summary-box">
        <div class="checkout-summary-item"><span>Subtotal</span><span><?= money($order['subtotal']) ?></span></div>
        <?php if ($grouped['boxes']): ?>
          <div class="checkout-summary-item"><span>Gift wrapping</span><span><?= (float) $order['gift_wrap_total'] > 0 ? money($order['gift_wrap_total']) : 'Free' ?></span></div>
        <?php endif; ?>
        <div class="checkout-summary-item"><span>Delivery</span><span><?= (float) $order['delivery_fee'] > 0 ? money($order['delivery_fee']) : 'FREE' ?></span></div>
        <div class="checkout-summary-item total"><span>Total Due</span><span><?= money($order['total']) ?></span></div>
      </div>
    </aside>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
