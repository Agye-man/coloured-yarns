<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/PaystackController.php';
$paystack = PaystackController::enabled();
require_once APP_ROOT . '/controllers/CartController.php';
require_once APP_ROOT . '/controllers/CustomerController.php';
require_once APP_ROOT . '/controllers/CustomOrderController.php';

// Guests can check out too. Only paying for a custom order quote needs an account.
stop_admin_checkout();

// ?custom=N: pay for a quoted custom order on its own (from My Account > Custom Orders).
$customId = int_param($_GET, 'custom');
if ($customId > 0) {
    require_customer();
}
$isGuest = !is_logged_in();
if ($isGuest) {
    // "Log in" from this page comes straight back here (see after_auth_url()).
    $_SESSION['after_login'] = (string) ($_SERVER['REQUEST_URI'] ?? '');
}
$customRequest = null;
if ($customId > 0) {
    $customRequest = (new CustomOrderController())->getQuotedRequest($customId, (int) current_customer_id());
    if ($customRequest === null) {
        flash('info', 'That custom order quote is no longer open.', 'custom');
        redirect('views/account/my_account.php?tab=custom');
    }
    $items = CustomOrderController::checkoutItems($customRequest);
} else {
    $items = (new CartController())->getCartItems(current_customer_id(), shopper_key());
    if (!$items) {
        flash('info', 'Your shopping bag is empty.');
        redirect('views/all_products.php');
    }
}

// ?box=N: check out just that gift box (straight after building it, or from "My gift boxes").
// The rest of the bag stays in the bag.
$boxId = $customId > 0 ? 0 : int_param($_GET, 'box');
if ($boxId > 0) {
    $items = CartController::onlyBox($items, $boxId);
    if (!$items) {
        flash('info', 'That gift box is no longer in your bag.', 'gifts');
        redirect('views/account/my_account.php?tab=gifts');
    }
}

$bag = CartController::summarize($items);
if ($bag['stock_problem']) {
    flash('error', 'Some pieces in your bag have sold out. Remove them or lower the quantity, then check out.', 'bag');
    redirect('views/all_products.php?cart=open');
}

// Pre-fill from the customer's profile when logged in, or from the last attempt.
$me = is_logged_in() ? (new CustomerController())->getCustomer((int) current_customer_id()) : null;
$val = [
    'name'          => old('name', $me['customer_name'] ?? ''),
    'phone'         => old('phone', $me['customer_contact'] ?? ''),
    'email'         => old('email'),
    'fulfilment'    => old('fulfilment', 'delivery') === 'pickup' ? 'pickup' : 'delivery',
    'region'        => old('region', $me['customer_city'] ?? ''),
    'address'       => old('address', $me['customer_address'] ?? ''),
    'notes'         => old('notes'),
    'payment'       => old('payment_method', 'momo'),
    'momo_provider' => old('momo_provider', 'MTN MoMo'),
    'momo_number'   => old('momo_number'),
];

// Delivery is priced by area. Free over the free-delivery amount, whatever the area.
$zones = StoreListsController::zones();
$freeDelivery = CartController::isFreeDelivery($bag['items_subtotal']);
$isPickup = $val['fulfilment'] === 'pickup';
$deliveryFee = $isPickup ? 0.0 : CartController::deliveryFee($bag['items_subtotal'], StoreListsController::zone($val['region']));
$grandTotal = $bag['subtotal'] + (float) $deliveryFee;

$pageTitle = 'Checkout | Coloured Yarns and More';
$bodyClass = 'checkout-active';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container checkout-page-container active" id="checkoutPage">
  <div class="checkout-split">
    <div class="checkout-form-column">
      <?php if ($customId > 0): ?>
        <a href="<?= url('views/account/my_account.php?tab=custom') ?>" class="checkout-back-link">
          <i class="ri-arrow-left-line"></i> My Custom Orders
        </a>
      <?php elseif ($boxId > 0): ?>
        <?= gift_edit_form($boxId, 'checkout-back-link', '<i class="ri-arrow-left-line"></i> Edit gift box') ?>
      <?php else: ?>
        <a href="<?= url('views/all_products.php?cart=open') ?>" class="checkout-back-link">
          <i class="ri-arrow-left-line"></i> Back to Shopping Bag
        </a>
      <?php endif; ?>

      <h1 class="co-title">Checkout</h1>

      <?php if ($isGuest): ?>
        <p class="co-guest-note">
          Checking out as a guest. <a href="<?= url('views/login.php') ?>">Log in</a> to use your saved details and see this order in your account.
        </p>
      <?php endif; ?>

      <!-- Delivery first; payment opens once the delivery details are in (see main.js). Without JavaScript both show. -->
      <form id="checkoutForm" class="checkout-body co-accordion" action="<?= url('actions/checkout_action.php') ?>" method="POST" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="payment_method" id="paymentMethodInput" value="<?= e($val['payment']) ?>" />
        <?php if ($boxId > 0): ?><input type="hidden" name="box_id" value="<?= $boxId ?>" /><?php endif; ?>
        <?php if ($customId > 0): ?><input type="hidden" name="custom_id" value="<?= $customId ?>" /><?php endif; ?>

        <section class="co-section is-open" id="coDelivery">
          <div class="co-section-head">
            <span class="co-num"><span class="co-num-text">1</span><i class="ri-check-line"></i></span>
            <h2 class="co-section-title">Delivery</h2>
            <button type="button" class="co-edit" id="coEditDelivery" hidden>Edit</button>
          </div>

          <div class="co-done-summary" id="coDeliverySummary" hidden></div>

          <div class="co-section-body">
            <div class="co-fulfil" role="radiogroup" aria-label="How would you like to get your order?">
              <label class="co-fulfil-opt">
                <input type="radio" name="fulfilment" value="delivery"<?= $isPickup ? '' : ' checked' ?> />
                <span class="co-fulfil-card"><i class="ri-truck-line" aria-hidden="true"></i><span><strong>Delivery</strong><small>To your door, in Ghana</small></span></span>
              </label>
              <label class="co-fulfil-opt">
                <input type="radio" name="fulfilment" value="pickup"<?= $isPickup ? ' checked' : '' ?> />
                <span class="co-fulfil-card"><i class="ri-store-2-line" aria-hidden="true"></i><span><strong>Store pickup</strong><small>Free, from our shop</small></span></span>
              </label>
            </div>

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

            <?php if ($isGuest): ?>
              <div class="checkout-form-group">
                <label for="checkoutEmail">Email *</label>
                <input type="email" id="checkoutEmail" name="email" required maxlength="100" autocomplete="email" placeholder="For your receipt and order updates" value="<?= e($val['email']) ?>" />
                <small class="field-error" data-for="checkoutEmail"></small>
              </div>
            <?php endif; ?>

            <div class="co-pickup-info" id="coPickupInfo"<?= $isPickup ? '' : ' hidden' ?>>
              <p class="co-pickup-place"><i class="ri-map-pin-line" aria-hidden="true"></i> <?= e(SHOP_LOCATION) ?></p>
              <p><?= e(SHOP_HOURS) ?></p>
              <p>We'll email you when your order is ready. Please bring your order number when you come.</p>
              <a href="<?= e(SHOP_MAP_URL) ?>" target="_blank" rel="noopener">Get directions <i class="ri-arrow-right-up-line" aria-hidden="true"></i></a>
            </div>

            <div id="coShipFields"<?= $isPickup ? ' hidden' : '' ?>>
            <div class="checkout-form-group">
              <label for="checkoutRegion">Delivery location *</label>
              <select id="checkoutRegion" name="region" required data-free="<?= $freeDelivery ? '1' : '0' ?>"
                      data-subtotal="<?= e(number_format($bag['subtotal'], 2, '.', '')) ?>" data-currency="<?= e(CY_CURRENCY) ?>">
                <option value="" disabled<?= StoreListsController::zone($val['region']) === null ? ' selected' : '' ?>>Select your location</option>
                <?php foreach ($zones as $z): ?>
                  <option value="<?= e($z['zone_name']) ?>" data-fee="<?= e(number_format((float) $z['fee'], 2, '.', '')) ?>" data-areas="<?= e($z['zone_areas']) ?>"<?= $val['region'] === $z['zone_name'] ? ' selected' : '' ?>>
                    <?= e($z['zone_name']) ?> &middot; <?= $freeDelivery || (float) $z['fee'] <= 0 ? 'Free' : money($z['fee']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <?php $zoneHint = 'Delivered from our shop in Adjiringanor, Legon. Not on the list? Message us on WhatsApp ' . SHOP_PHONE . '.'; ?>
              <small class="checkout-zone-areas" id="checkoutZoneAreas" data-default="<?= e($zoneHint) ?>"><?= e((StoreListsController::zone($val['region'])['zone_areas'] ?? '') ?: $zoneHint) ?></small>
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
            </div>

            <div class="checkout-actions co-js-only">
              <button type="button" class="btn btn-primary" id="checkoutToStep2Btn" style="width: 100%;">Continue to Payment</button>
            </div>
          </div>
        </section>

        <section class="co-section" id="coPayment">
          <div class="co-section-head">
            <span class="co-num"><span class="co-num-text">2</span></span>
            <h2 class="co-section-title">Payment</h2>
            <span class="co-locked-note">Complete delivery first</span>
          </div>

          <div class="co-section-body">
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

            <?php if ($paystack): ?>
              <!-- Paystack: the customer enters their MoMo number or card on Paystack's own page. -->
              <div class="payment-form-panel<?= $val['payment'] === 'momo' ? ' active' : '' ?>" id="payPanelMomo">
                <p class="payment-instructions-text">MTN Mobile Money, Telecel Cash or AT Money. You'll enter your number on the next page and approve the payment on your phone.</p>
              </div>
              <div class="payment-form-panel<?= $val['payment'] === 'card' ? ' active' : '' ?>" id="payPanelCard">
                <p class="payment-instructions-text">Visa or Mastercard. You'll enter your card on the next page; card details never touch this site.</p>
              </div>
              <p class="co-paystack-note"><i class="ri-shield-check-line"></i> Secure payment by <strong>Paystack</strong><?= PaystackController::testMode() ? ' <span class="co-test-badge">Test mode: no real money is taken</span>' : '' ?></p>
            <?php else: ?>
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
            <?php endif; ?>

            <div class="checkout-actions">
              <button type="submit" class="btn btn-primary" id="checkoutSubmitBtn" style="width: 100%;"><?= $paystack ? 'Pay securely' : 'Confirm Order' ?> &middot; <span data-checkout-total><?= money($grandTotal) ?></span></button>
              <p class="legal-note">By placing your order you agree to our <a href="<?= url('views/terms.php') ?>" target="_blank">Terms &amp; Conditions</a> and <a href="<?= url('views/returns.php') ?>" target="_blank">Delivery &amp; Returns</a>.</p>
            </div>
          </div>
        </section>
      </form>
    </div>

    <aside class="checkout-summary-column">
      <h2 class="checkout-summary-title"><?= $customId > 0 ? 'Your Custom Order' : ($boxId > 0 ? 'Your Gift Box' : 'Order Summary') ?></h2>
      <?php if ($boxId > 0): ?>
        <p class="co-scope-note"><i class="ri-gift-2-line"></i> You're checking out this gift box only. Anything else in your bag stays there.</p>
      <?php elseif ($customId > 0): ?>
        <p class="co-scope-note"><i class="ri-scissors-cut-line"></i> Made to order for you<?= $customRequest['lead_time'] ? ': ready in ' . e($customRequest['lead_time']) . ' after payment is confirmed' : '' ?>. Your shopping bag isn't affected.</p>
      <?php endif; ?>
      <div class="checkout-order-items">
        <?php foreach ($bag['boxes'] as $giftBox): ?>
          <div class="checkout-order-item">
            <div class="order-gift-pics" aria-hidden="true">
              <?php foreach ($giftBox['items'] as $piece): ?>
                <img src="<?= e(product_img($piece['product_image'])) ?>" alt="" />
              <?php endforeach; ?>
            </div>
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
              <?= gift_edit_form((int) $giftBox['box_id'], 'gift-edit-link', '<i class="ri-pencil-line"></i> Edit box') ?>
            </div>
            <span class="checkout-order-price"><?= money($giftBox['items_total']) ?></span>
          </div>
        <?php endforeach; ?>
        <?php foreach ($bag['lines'] as $item): ?>
          <div class="checkout-order-item">
            <img src="<?= e(product_img($item['product_image'])) ?>" alt="<?= e($item['product_title']) ?>" class="checkout-order-img" />
            <div class="checkout-order-details">
              <h4 class="checkout-order-name"><?= e($item['product_title']) ?></h4>
              <?php if (!empty($item['custom_id'])): ?>
                <ul class="custom-spec">
                  <?php foreach (CustomOrderController::spec($item) as $label => $value): ?>
                    <li><span><?= e($label) ?>:</span> <?= e($value) ?></li>
                  <?php endforeach; ?>
                </ul>
              <?php else: ?>
                <p class="checkout-order-meta"><?= $item['color_name'] ? e($item['color_name']) . ' / ' : '' ?><?= e($item['size']) ?></p>
              <?php endif; ?>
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
          <span data-checkout-delivery-label><?= $isPickup ? 'Store pickup' : 'Delivery' ?></span>
          <span data-checkout-delivery><?= $deliveryFee === null ? 'Choose your location' : ($deliveryFee > 0 ? money($deliveryFee) : 'FREE') ?></span>
        </div>
        <div class="checkout-summary-item total">
          <span>Total Due</span>
          <span data-checkout-total><?= money($grandTotal) ?></span>
        </div>
      </div>
    </aside>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
