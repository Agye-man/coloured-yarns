<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/CartController.php';
require_once APP_ROOT . '/controllers/CustomerController.php';

require_customer();

$checkoutCart = new CartController();
$items = $checkoutCart->getCartItems(current_customer_id(), get_ip());
if (!$items) {
    flash('info', 'Your shopping bag is empty.');
    redirect('views/all_products.php');
}

$bag = CartController::summarize($items);
$deliveryFee = CartController::deliveryFee($bag['items_subtotal']);

// Pre-fill from the customer's profile when logged in, or from the last attempt.
$me = is_logged_in() ? (new CustomerController())->getCustomer((int) current_customer_id()) : null;
$val = [
    'name'          => old('name', $me['customer_name'] ?? ''),
    'phone'         => old('phone', $me['customer_contact'] ?? ''),
    'region'        => old('region', $me['customer_city'] ?? ''),
    'address'       => old('address', $me['customer_address'] ?? ''),
    'notes'         => old('notes'),
    'payment'       => old('payment_method', 'momo'),
    'momo_provider' => old('momo_provider', 'MTN MoMo'),
    'momo_number'   => old('momo_number'),
];

$pageTitle = 'Checkout | Coloured Yarns and More';
$bodyClass = 'checkout-active';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container checkout-page-container active" id="checkoutPage">
  <div class="checkout-split">
    <div class="checkout-form-column">
      <a href="<?= url('views/all_products.php?cart=open') ?>" class="checkout-back-link">
        <i class="ri-arrow-left-line"></i> Back to Shopping Bag
      </a>

      <div class="checkout-steps">
        <span class="checkout-step-indicator active" id="stepIndicator1">1. Delivery</span>
        <span class="checkout-step-divider"></span>
        <span class="checkout-step-indicator" id="stepIndicator2">2. Payment</span>
        <span class="checkout-step-divider"></span>
        <span class="checkout-step-indicator" id="stepIndicator3">3. Success</span>
      </div>

      <form id="checkoutForm" class="checkout-body" action="<?= url('actions/checkout_action.php') ?>" method="POST" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="payment_method" id="paymentMethodInput" value="<?= e($val['payment']) ?>" />

        <div class="checkout-step-panel active" id="stepPanel1">
          <div class="checkout-step-heading">
            <span class="checkout-step-num">1</span>
            <h3 class="checkout-section-title">Delivery</h3>
          </div>
          <p class="checkout-step-subtitle">Shipping address (Ghana only)</p>

          <div class="checkout-form-group">
            <label for="checkoutName">Full Name *</label>
            <input type="text" id="checkoutName" name="name" required maxlength="100" placeholder="First and last name" value="<?= e($val['name']) ?>" />
            <small class="field-error" data-for="checkoutName"></small>
          </div>

          <div class="checkout-form-group">
            <label for="checkoutPhone">Phone Number (MoMo / Dispatch Contact) *</label>
            <input type="tel" id="checkoutPhone" name="phone" required maxlength="20" placeholder="e.g. 024 123 4567" value="<?= e($val['phone']) ?>" />
            <small class="field-error" data-for="checkoutPhone"></small>
          </div>

          <div class="checkout-form-group">
            <label for="checkoutRegion">Region / City *</label>
            <select id="checkoutRegion" name="region" required>
              <option value="" disabled<?= $val['region'] === '' ? ' selected' : '' ?>>Select location</option>
              <?php foreach (DELIVERY_REGIONS as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= $val['region'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <small class="field-error" data-for="checkoutRegion"></small>
          </div>

          <div class="checkout-form-group">
            <label for="checkoutAddress">Delivery Address &amp; Landmarks *</label>
            <textarea id="checkoutAddress" name="address" required maxlength="255" rows="3" placeholder="e.g. House No, Street name, Near Osu Mall or Total Fuel Station"><?= e($val['address']) ?></textarea>
            <small class="field-error" data-for="checkoutAddress"></small>
          </div>

          <div class="checkout-form-group">
            <label for="checkoutNotes">Rider Instructions (Optional)</label>
            <textarea id="checkoutNotes" name="notes" maxlength="255" rows="2" placeholder="e.g. Leave with security guard, call before coming, etc."><?= e($val['notes']) ?></textarea>
          </div>

          <div class="checkout-actions">
            <button type="button" class="btn btn-primary" id="checkoutToStep2Btn" style="width: 100%;">Continue to Payment</button>
          </div>
        </div>

        <div class="checkout-step-panel" id="stepPanel2">
          <div class="checkout-step-heading">
            <span class="checkout-step-num">2</span>
            <h3 class="checkout-section-title">Payment</h3>
          </div>

          <div class="payment-tabs">
            <div class="payment-tab<?= $val['payment'] === 'momo' ? ' active' : '' ?>" id="payTabMomo" data-method="momo">
              <i class="ri-smartphone-line"></i>
              <span>Mobile Money</span>
            </div>
            <div class="payment-tab<?= $val['payment'] === 'card' ? ' active' : '' ?>" id="payTabCard" data-method="card">
              <i class="ri-bank-card-line"></i>
              <span>Credit / Debit Card</span>
            </div>
          </div>

          <div class="payment-form-panel<?= $val['payment'] === 'momo' ? ' active' : '' ?>" id="payPanelMomo">
            <p class="payment-instructions-text">We support local payments via MTN Mobile Money, Telecel Cash, and AT Money.</p>

            <div class="checkout-form-group">
              <label for="momoProvider">MoMo Network *</label>
              <select id="momoProvider" name="momo_provider">
                <?php foreach (MOMO_PROVIDERS as $key => $label): ?>
                  <option value="<?= e($key) ?>"<?= $val['momo_provider'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="checkout-form-group">
              <label for="momoNumber">MoMo Phone Number *</label>
              <input type="tel" id="momoNumber" name="momo_number" maxlength="20" placeholder="e.g. 054 123 4567" value="<?= e($val['momo_number']) ?>" />
              <small class="field-error" data-for="momoNumber"></small>
            </div>

            <div class="momo-notification-banner">
              <i class="ri-information-line"></i>
              <span>Your order is saved as pending. Our team will contact you to confirm payment before it goes into production.</span>
            </div>
          </div>

          <div class="payment-form-panel<?= $val['payment'] === 'card' ? ' active' : '' ?>" id="payPanelCard">
            <div class="momo-notification-banner">
              <i class="ri-lock-line"></i>
              <span>Card details are never entered or stored on this site. Your order is saved as pending and our team will send you a secure card payment link.</span>
            </div>
          </div>

          <div class="checkout-actions checkout-actions-split">
            <button type="button" class="btn btn-secondary" id="checkoutBackToStep1Btn">Back</button>
            <button type="submit" class="btn btn-primary" id="checkoutSubmitBtn">Confirm Order</button>
          </div>
        </div>
      </form>
    </div>

    <aside class="checkout-summary-column">
      <h2 class="checkout-summary-title">Order Summary</h2>
      <div class="checkout-order-items">
        <?php foreach ($bag['boxes'] as $giftBox): ?>
          <div class="checkout-order-item">
            <div class="order-gift-thumb" aria-hidden="true"><i class="ri-gift-2-line"></i></div>
            <div class="checkout-order-details">
              <h4 class="checkout-order-name"><?= e($giftBox['name']) ?></h4>
              <ul class="cart-gift-pieces">
                <?php foreach ($giftBox['items'] as $piece): ?>
                  <li><?= e($piece['product_title']) ?> <span><?= $piece['color_name'] ? e($piece['color_name']) . ' / ' : '' ?><?= e($piece['size']) ?></span></li>
                <?php endforeach; ?>
              </ul>
              <?php if ($giftBox['message'] !== ''): ?>
                <p class="cart-gift-note">&ldquo;<?= e($giftBox['message']) ?>&rdquo;</p>
              <?php endif; ?>
            </div>
            <span class="checkout-order-price"><?= money($giftBox['items_total']) ?></span>
          </div>
        <?php endforeach; ?>
        <?php foreach ($bag['lines'] as $item): ?>
          <div class="checkout-order-item">
            <img src="<?= e(product_img($item['product_image'])) ?>" alt="<?= e($item['product_title']) ?>" class="checkout-order-img" />
            <div class="checkout-order-details">
              <h4 class="checkout-order-name"><?= e($item['product_title']) ?></h4>
              <p class="checkout-order-meta"><?= $item['color_name'] ? e($item['color_name']) . ' / ' : '' ?><?= e($item['size']) ?></p>
              <span class="checkout-order-qty">Qty <?= (int) $item['qty'] ?></span>
            </div>
            <span class="checkout-order-price"><?= money($item['qty'] * $item['product_price']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="checkout-summary-box">
        <div class="checkout-summary-item">
          <span>Subtotal</span>
          <span><?= money($bag['items_subtotal']) ?></span>
        </div>
        <?php if ($bag['boxes']): ?>
          <div class="checkout-summary-item">
            <span>Gift wrapping</span>
            <span><?= $bag['wrap_total'] > 0 ? money($bag['wrap_total']) : 'Free' ?></span>
          </div>
        <?php endif; ?>
        <div class="checkout-summary-item">
          <span>Delivery</span>
          <span><?= $deliveryFee > 0 ? money($deliveryFee) : 'FREE' ?></span>
        </div>
        <div class="checkout-summary-item total">
          <span>Total Due</span>
          <span><?= money($bag['subtotal'] + $deliveryFee) ?></span>
        </div>
      </div>
    </aside>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
