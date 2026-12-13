<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/CustomOrderController.php';
require_once APP_ROOT . '/controllers/TailorController.php';

$requestId = int_param($_GET, 'id');
$r = $requestId ? (new CustomOrderController())->getById($requestId) : null;
if ($r === null) {
    flash('error', 'Custom order not found.');
    redirect('views/admin/custom_orders.php');
}
$open = in_array($r['status'], ['requested', 'quoted'], true);

// WhatsApp link to talk the request through with the customer.
$waNumber = preg_replace('/\D+/', '', (string) $r['customer_contact']);
if (str_starts_with($waNumber, '0')) {
    $waNumber = '233' . substr($waNumber, 1);
}
$waText = 'Hello ' . explode(' ', $r['customer_name'])[0] . ', this is Coloured Yarns and More about your custom ' . $r['product_title'] . ' request (#' . $r['request_id'] . ').';

// Tailor: who is making it, and who could. Tailors who specialise in this piece's category are listed first.
$tailorCtrl = new TailorController();
$canAssign = !in_array($r['status'], ['declined', 'cancelled'], true);
$choices = $tailorCtrl->choicesFor($r['product_cat'] !== null ? (int) $r['product_cat'] : null);
$hasTailors = $choices['match'] || $choices['other'];
$tailorWa = '';
if ($r['tailor_id'] !== null) {
    $job = ['Hello ' . explode(' ', $r['tailor_name'])[0] . ', custom job #' . $r['request_id'] . ' from Coloured Yarns:',
            $r['product_title'] . ' x ' . (int) $r['qty']];
    foreach (CustomOrderController::spec($r) as $label => $value) {
        $job[] = $label . ': ' . $value;
    }
    if ($r['notes']) $job[] = 'Customer note: ' . $r['notes'];
    if ($r['lead_time']) $job[] = 'Promised to the customer in: ' . $r['lead_time'];
    $tailorWa = 'https://wa.me/' . TailorController::waNumber($r['tailor_phone']) . '?text=' . rawurlencode(implode("\n", $job));
}

// Once the customer has paid the quote it is a normal order: show its progress here with the
// same next-step buttons as the order page, so the job can be followed to delivery from one place.
$order = null;
if ($r['status'] === 'ordered' && $r['order_id'] !== null) {
    require_once APP_ROOT . '/controllers/OrderController.php';
    require_once APP_ROOT . '/controllers/PaystackController.php';
    $order = (new OrderController())->getOrderById((int) $r['order_id']);
    $order = $order !== null ? (new PaystackController())->refundCheck($order) : null;
}
if ($order !== null) {
    $oStatus = $order['order_status'];
    $oPaid = ($order['payment_status'] ?? '') === 'paid';
    $oPickup = is_pickup($order);
    $oNext = OrderController::nextStatuses($order);
    $oMoveOn = array_values(array_filter($oNext, fn ($st) => $st !== 'cancelled'));
    $oSteps = $oPickup
        ? ['pending' => 'Paid', 'confirmed' => 'Ready for pickup', 'delivered' => 'Collected']
        : ['pending' => 'Paid', 'confirmed' => 'Made & packed', 'dispatched' => 'Dispatched', 'delivered' => 'Delivered'];
    $oStepIndex = array_search($oStatus, array_keys($oSteps), true);
    $oButtons = [
        'confirmed'  => ['Mark as made & packed', 'The tailor has finished it and it is packed. The customer is emailed.'],
        'dispatched' => ['Mark as dispatched', 'Handed to the rider. The customer is emailed.'],
        'delivered'  => ['Mark as delivered', 'The customer has it.'],
    ];
    if ($oPickup) {
        $oButtons['confirmed'] = ['Ready for pickup', 'Made and packed. The customer is emailed to come and collect it.'];
        $oButtons['delivered'] = ['Mark as collected', 'The customer picked it up from the shop.'];
    }
}

$adminActions = '<a class="btn btn-secondary btn-sm" href="' . url('views/admin/custom_orders.php') . '"><i class="ri-arrow-left-line"></i> Back to Custom Orders</a>';
$adminTitle = 'Custom Order #' . $r['request_id'];
$adminTab = 'custom';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active">
  <div class="admin-panel-header">
    <h3><span class="visually-hidden">Custom Order #<?= (int) $r['request_id'] ?></span> <?php [$nowLabel, $nowClass] = CustomOrderController::currentStatus($r, true); ?><span class="badge-status <?= e($nowClass) ?>"><?= e($nowLabel) ?></span></h3>
  </div>

  <?php if ($order !== null): ?>
    <section class="admin-card co-progress">
      <div class="co-progress-head">
        <h4>Order <a href="<?= url('views/admin/order.php?id=' . (int) $order['order_id']) ?>">#<?= e($order['order_ref']) ?></a></h4>
        <span class="co-progress-meta">
          <?= money($order['total']) ?> &middot;
          <?= $oPaid ? '<span class="od-paid"><i class="ri-checkbox-circle-fill"></i> Paid</span>' : 'Not paid yet' ?>
          &middot; <a href="<?= url('views/admin/order.php?id=' . (int) $order['order_id']) ?>">Delivery address &amp; full order <i class="ri-arrow-right-line"></i></a>
        </span>
      </div>

      <?php if ($oStatus === 'cancelled'): ?>
        <div class="od-cancelled"><i class="ri-close-circle-line" aria-hidden="true"></i> This order was cancelled.</div>
      <?php else: ?>
        <ol class="od-track" aria-label="Order progress">
          <?php $i = 0; foreach ($oSteps as $label): ?>
            <li class="<?= $i < $oStepIndex ? 'is-done' : ($i === $oStepIndex ? 'is-current' : '') ?>"<?= $i === $oStepIndex ? ' aria-current="step"' : '' ?>>
              <span class="od-track-dot"><?php if ($i <= $oStepIndex): ?><i class="ri-check-line" aria-hidden="true"></i><?php endif; ?></span>
              <span class="od-track-label"><?= e($label) ?></span>
            </li>
          <?php $i++; endforeach; ?>
        </ol>
      <?php endif; ?>

      <div class="co-progress-actions" data-notice="orderNext">
        <?php if ($oStatus === 'cancelled' && $oPaid): ?>
          <?php $refundBackCustom = (int) $r['request_id']; require __DIR__ . '/../layout/admin_refund_box.php'; ?>
        <?php elseif (!$oNext): ?>
          <p class="od-done"><?= $oStatus === 'delivered' ? 'Delivered. Nothing more to do.' : 'Cancelled. Nothing more to do.' ?></p>
        <?php endif; ?>
        <?php foreach ($oMoveOn as $next): ?>
          <form action="<?= url('actions/update_order_status_action.php') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>" />
            <input type="hidden" name="status" value="<?= e($next) ?>" />
            <input type="hidden" name="back_custom" value="<?= (int) $r['request_id'] ?>" />
            <button type="submit" class="btn btn-primary"><?= e($oButtons[$next][0]) ?></button>
            <small class="od-next-hint"><?= e($oButtons[$next][1]) ?></small>
          </form>
        <?php endforeach; ?>
        <?php if (in_array('cancelled', $oNext, true)): ?>
          <form action="<?= url('actions/update_order_status_action.php') ?>" method="POST" class="js-confirm"
                data-confirm="Cancel order #<?= e($order['order_ref']) ?>?<?= $oPaid ? ' The customer has paid; you can refund them here straight after.' : '' ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="order_id" value="<?= (int) $order['order_id'] ?>" />
            <input type="hidden" name="status" value="cancelled" />
            <input type="hidden" name="back_custom" value="<?= (int) $r['request_id'] ?>" />
            <button type="submit" class="od-cancel-btn">Cancel order</button>
          </form>
        <?php endif; ?>
      </div>
    </section>
  <?php endif; ?>

  <div class="admin-card admin-custom-card">
    <div class="order-detail-grid">
      <div class="order-info-section">
        <h4>The request</h4>
        <div class="admin-custom-piece">
          <img src="<?= e(product_img($r['product_image'])) ?>" alt="" />
          <div>
            <div class="admin-custom-piece-title"><?= e($r['product_title']) ?></div>
            <div class="admin-custom-piece-meta">Shop price <?= money($r['base_price']) ?> &middot; Quantity <?= (int) $r['qty'] ?></div>
            <?php if ($r['product_id'] !== null): ?>
              <a href="<?= url('views/single_product.php?id=' . (int) $r['product_id']) ?>" target="_blank" rel="noopener" style="font-size: 0.78rem;">View in shop <i class="ri-external-link-line"></i></a>
            <?php endif; ?>
          </div>
        </div>
        <?php foreach (CustomOrderController::spec($r) as $label => $value): ?>
          <p><strong><?= e($label) ?>:</strong> <?= e($value) ?></p>
        <?php endforeach; ?>
        <?php if ($r['bust_cm'] === null && $r['want_size'] === null): ?><p><strong>Size:</strong> -</p><?php endif; ?>
        <p><strong>Customer's note:</strong> <?= $r['notes'] ? e($r['notes']) : 'None' ?></p>
        <p><strong>Sent:</strong> <?= e(date('M j, Y g:i A', strtotime($r['created_at']))) ?></p>
      </div>

      <div class="order-info-section">
        <h4>Customer</h4>
        <p><strong>Name:</strong> <?= e($r['customer_name']) ?></p>
        <p><strong>Email:</strong> <a href="mailto:<?= e($r['customer_email']) ?>"><?= e($r['customer_email']) ?></a></p>
        <p><strong>Phone:</strong> <?= $r['customer_contact'] ? '<a href="tel:' . e($r['customer_contact']) . '">' . e($r['customer_contact']) . '</a>' : 'Not given' ?></p>
        <?php if ($waNumber !== ''): ?>
          <a class="btn btn-secondary btn-sm" href="https://wa.me/<?= e($waNumber) ?>?text=<?= rawurlencode($waText) ?>" target="_blank" rel="noopener"><i class="ri-whatsapp-line"></i> Ask on WhatsApp</a>
        <?php endif; ?>

        <?php if ($r['status'] !== 'requested'): ?>
          <h4 style="margin-top: 24px;">Our reply</h4>
          <?php if ($r['quote_price'] !== null): ?>
            <p><strong>Price:</strong> <?= money($r['quote_price']) ?> each (<?= money($r['quote_price'] * $r['qty']) ?> in total)</p>
            <p><strong>Ready in:</strong> <?= e($r['lead_time']) ?></p>
          <?php endif; ?>
          <p><strong>Note to customer:</strong> <?= $r['shop_note'] ? e($r['shop_note']) : 'None' ?></p>
        <?php endif; ?>
      </div>
    </div>

    <div class="ct-tailor" id="tailor">
      <h4>Tailor</h4>
      <div class="ct-tailor-body">
        <?php if ($r['tailor_id'] !== null): ?>
          <div class="ct-tailor-current">
            <?php if ($r['tailor_photo']): ?>
              <img class="tl-avatar" src="<?= e(tailor_img($r['tailor_photo'])) ?>" alt="<?= e($r['tailor_name']) ?>" />
            <?php else: ?>
              <div class="tl-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($r['tailor_name'], 0, 1))) ?></div>
            <?php endif; ?>
            <div>
              <div class="tl-name-row">
                <span class="tl-name"><?= e($r['tailor_name']) ?></span>
                <?php if (!(int) $r['tailor_active']): ?><span class="tl-paused">Paused</span><?php endif; ?>
              </div>
              <div class="tl-contact">
                <a href="tel:<?= e($r['tailor_phone']) ?>"><?= e($r['tailor_phone']) ?></a>
                <?php if ($r['assigned_at']): ?> &middot; given <?= e(date('M j, Y', strtotime($r['assigned_at']))) ?><?php endif; ?>
              </div>
            </div>
            <a class="btn btn-secondary btn-sm ct-wa" href="<?= e($tailorWa) ?>" target="_blank" rel="noopener"><i class="ri-whatsapp-line"></i> Send job to tailor</a>
          </div>
        <?php else: ?>
          <p class="ct-tailor-none"><?= $canAssign ? 'Not given to a tailor yet.' : 'No tailor: this request is ' . e($r['status']) . '.' ?></p>
        <?php endif; ?>

        <?php if ($canAssign && $hasTailors): ?>
          <form class="ct-assign" id="ctAssign" action="<?= url('actions/admin_custom_order_action.php') ?>" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="op" value="assign" />
            <input type="hidden" name="request_id" value="<?= (int) $r['request_id'] ?>" />
            <label for="assignTailor" class="visually-hidden">Tailor</label>
            <div class="admin-select ct-select">
              <select id="assignTailor" name="tailor_id" required>
                <option value="">Choose a tailor...</option>
                <?php foreach (['match' => 'Specialise in ' . ($r['cat_name'] ?? 'this piece'), 'other' => $choices['match'] ? 'Other tailors' : 'Tailors'] as $group => $groupLabel): ?>
                  <?php if (!$choices[$group]) continue; ?>
                  <optgroup label="<?= e($groupLabel) ?>">
                    <?php foreach ($choices[$group] as $t): ?>
                      <option value="<?= (int) $t['tailor_id'] ?>"<?= (int) $t['tailor_id'] === (int) $r['tailor_id'] ? ' selected' : '' ?>>
                        <?= e($t['tailor_name']) ?> &middot; <?= (int) $t['open_jobs'] ?> open <?= (int) $t['open_jobs'] === 1 ? 'job' : 'jobs' ?>
                      </option>
                    <?php endforeach; ?>
                  </optgroup>
                <?php endforeach; ?>
              </select>
              <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><?= $r['tailor_id'] !== null ? 'Change tailor' : 'Give to tailor' ?></button>
          </form>
          <?php if ($r['tailor_id'] !== null): ?>
            <form action="<?= url('actions/admin_custom_order_action.php') ?>" method="POST" class="inline-form js-confirm" data-confirm="Take this job off <?= e($r['tailor_name']) ?>?">
              <?= csrf_field() ?>
              <input type="hidden" name="op" value="assign" />
              <input type="hidden" name="request_id" value="<?= (int) $r['request_id'] ?>" />
              <input type="hidden" name="tailor_id" value="0" />
              <button type="submit" class="ct-unassign">Remove tailor</button>
            </form>
          <?php endif; ?>
        <?php elseif ($canAssign): ?>
          <p class="ct-tailor-none"><a href="<?= url('views/admin/tailors.php') ?>">Add your tailors</a> to give them custom orders.</p>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($open): ?>
      <div class="admin-custom-actions">
        <form class="admin-custom-form" id="ctQuote" action="<?= url('actions/admin_custom_order_action.php') ?>" method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="op" value="quote" />
          <input type="hidden" name="request_id" value="<?= (int) $r['request_id'] ?>" />
          <h4><?= $r['status'] === 'quoted' ? 'Change the price' : 'Send a price' ?></h4>
          <div class="form-grid">
            <div class="form-group-admin">
              <label for="quotePrice">Price per piece (<?= e(CY_CURRENCY) ?>) *</label>
              <input type="number" step="0.01" min="0.01" id="quotePrice" name="price" required value="<?= e(old('price', $r['quote_price'] ?? $r['base_price'])) ?>" />
            </div>
            <div class="form-group-admin">
              <label for="quoteLead">Ready in *</label>
              <input type="text" id="quoteLead" name="lead_time" required maxlength="60" placeholder="e.g. 2-3 weeks" value="<?= e(old('lead_time', $r['lead_time'] ?? '')) ?>" />
            </div>
          </div>
          <div class="form-group-admin">
            <label for="quoteNote">Note to the customer (optional)</label>
            <textarea id="quoteNote" name="note" rows="2" maxlength="500" placeholder="e.g. Price includes lining. We can have it ready a little sooner if you need it."><?= e(old('note', $r['status'] === 'quoted' ? (string) $r['shop_note'] : '')) ?></textarea>
          </div>
          <button type="submit" class="btn btn-primary"><?= $r['status'] === 'quoted' ? 'Update Price' : 'Send Price' ?></button>
        </form>

        <form class="admin-custom-form is-decline js-confirm" id="ctDecline" action="<?= url('actions/admin_custom_order_action.php') ?>" method="POST" data-confirm="Decline this request? The customer will see your reason.">
          <?= csrf_field() ?>
          <input type="hidden" name="op" value="decline" />
          <input type="hidden" name="request_id" value="<?= (int) $r['request_id'] ?>" />
          <h4>Can't make it?</h4>
          <div class="form-group-admin">
            <label for="declineNote">Reason the customer will see *</label>
            <textarea id="declineNote" name="note" rows="3" maxlength="500" placeholder="e.g. Sorry, we can't make this one in that colour right now. We could do it in navy instead - send a new request if you'd like that."></textarea>
          </div>
          <button type="submit" class="btn-status-action danger">Decline Request</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
