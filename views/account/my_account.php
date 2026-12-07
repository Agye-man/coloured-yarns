<?php
require_once __DIR__ . '/../../core/core.php';
require_login();
require_once APP_ROOT . '/controllers/CustomerController.php';
require_once APP_ROOT . '/controllers/OrderController.php';
require_once APP_ROOT . '/controllers/CartController.php';
require_once APP_ROOT . '/controllers/CustomOrderController.php';

$me = (new CustomerController())->getCustomer((int) current_customer_id());
if ($me === null) {
    redirect('logout.php');
}
$orderCtrl = new OrderController();
$orders = $orderCtrl->getCustomerOrders((int) $me['customer_id']);
[$firstName, $lastName] = CustomerController::splitName($me['customer_name']);
$tab = in_array($_GET['tab'] ?? '', ['orders', 'gifts', 'custom'], true) ? $_GET['tab'] : 'profile';

// My gift boxes: ones still in the bag (not paid yet) and ones already ordered.
$unpaidBoxes = $tab === 'gifts'
    ? array_values(CartController::summarize((new CartController())->getCartItems((int) $me['customer_id'], get_ip()))['boxes'])
    : [];
$orderedBoxes = $tab === 'gifts' ? $orderCtrl->getCustomerGiftBoxes((int) $me['customer_id']) : [];

// My custom orders: open requests (waiting / quoted) first, then the rest.
$customRequests = $tab === 'custom' ? (new CustomOrderController())->getCustomerRequests((int) $me['customer_id']) : [];
$openCustom = array_values(array_filter($customRequests, fn ($r) => in_array($r['status'], ['requested', 'quoted'], true)));
$pastCustom = array_values(array_filter($customRequests, fn ($r) => !in_array($r['status'], ['requested', 'quoted'], true)));

/** "For Ama · From Kofi" line for a gift box, or '' when neither name was given. */
function gift_names(array $box): string
{
    $parts = [];
    if ($box['to'] !== '') $parts[] = 'For ' . $box['to'];
    if ($box['from'] !== '') $parts[] = 'From ' . $box['from'];
    return implode(' · ', $parts);
}

$avatar = $me['customer_image']
    ? url('images/customers/' . $me['customer_image'])
    : "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' width='60' height='60' fill='%23ccc'%3E%3Cpath d='M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 3c1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3 1.34-3 3-3zm0 14.2c-2.5 0-4.71-1.28-6-3.22.03-1.99 4-3.08 6-3.08 1.99 0 5.97 1.09 6 3.08-1.29 1.94-3.5 3.22-6 3.22z'/%3E%3C/svg%3E";

$statusStyles = [
    'pending'    => 'background-color: #fcf6ec; color: #b27a20;',
    'confirmed'  => 'background-color: #e8f5e9; color: #2e7d32;',
    'dispatched' => 'background-color: #e3f2fd; color: #1565c0;',
    'delivered'  => 'background-color: #f3e5f5; color: #7b1fa2;',
    'cancelled'  => 'background-color: #ffebee; color: #c62828;',
];

$pageTitle = 'My Account | Coloured Yarns and More';
$pageCss = ['css/account.css'];
require __DIR__ . '/../layout/header.php';

$tabs = [
    'profile' => ['Profile', 'views/account/my_account.php'],
    'orders'  => ['Orders', 'views/account/my_account.php?tab=orders'],
    'gifts'   => ['Gift Boxes', 'views/account/my_account.php?tab=gifts'],
    'custom'  => ['Custom Orders', 'views/account/my_account.php?tab=custom'],
];
?>
<div class="page-container active acc">
  <div class="container acc-top">
    <div class="breadcrumb-container">
      <a href="<?= url('index.php') ?>" class="breadcrumb-link">HOME</a>
      <span class="breadcrumb-separator">›</span>
      <span class="breadcrumb-active">MY ACCOUNT</span>
    </div>

    <div class="acc-head">
      <div class="acc-who">
        <img class="acc-avatar" src="<?= e($avatar) ?>" alt="" />
        <div>
          <h1 class="section-title acc-title">My Account</h1>
          <p class="acc-welcome">Welcome back, <?= e($firstName) ?> <span aria-hidden="true">·</span> <?= e($me['customer_email']) ?></p>
        </div>
      </div>
      <div class="acc-head-actions">
        <?php if (is_admin()): ?>
          <a href="<?= url('views/admin/dashboard.php') ?>" class="btn-profile-signout">Staff Dashboard</a>
        <?php endif; ?>
        <a href="<?= url('logout.php') ?>" class="btn-profile-signout">Sign Out</a>
      </div>
    </div>

    <nav class="acc-tabs" aria-label="My account">
      <?php foreach ($tabs as $key => [$label, $href]): ?>
        <a class="acc-tab<?= $tab === $key ? ' active' : '' ?>" href="<?= url($href) ?>"<?= $tab === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>

  <main class="container acc-body">
        <?php if ($tab === 'profile'): ?>
          <form id="profileForm" class="acc-form" action="<?= url('actions/edit_account_action.php') ?>" method="POST" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <div class="acc-grid">
              <section class="acc-card">
                <h2 class="acc-card-title">Personal information</h2>
                <div class="acc-photo">
                  <div class="avatar-circle-wrapper">
                    <img id="profileAvatarImg" src="<?= e($avatar) ?>" alt="Profile picture" />
                  </div>
                  <div>
                    <button type="button" class="btn-change-photo" id="changePhotoBtn">Change photo</button>
                    <p class="acc-hint">JPG, PNG, GIF or WEBP.</p>
                    <small class="field-error" data-for="avatarFileInput"></small>
                  </div>
                  <input type="file" id="avatarFileInput" name="avatar" accept="image/jpeg,image/png,image/gif,image/webp" hidden />
                </div>
                <div class="minimal-row-split">
                  <div>
                    <label class="profile-input-label" for="profileFirstName">First name</label>
                    <input type="text" id="profileFirstName" name="first_name" class="minimal-profile-input" required maxlength="50" value="<?= e($firstName) ?>" />
                    <small class="field-error" data-for="profileFirstName"></small>
                  </div>
                  <div>
                    <label class="profile-input-label" for="profileLastName">Last name</label>
                    <input type="text" id="profileLastName" name="last_name" class="minimal-profile-input" required maxlength="50" value="<?= e($lastName) ?>" />
                    <small class="field-error" data-for="profileLastName"></small>
                  </div>
                </div>
                <div>
                  <label class="profile-input-label" for="profileEmail">Email address</label>
                  <input type="email" id="profileEmail" class="minimal-profile-input disabled-field" value="<?= e($me['customer_email']) ?>" readonly disabled />
                </div>
                <div>
                  <label class="profile-input-label" for="profilePhone">Phone number</label>
                  <input type="tel" id="profilePhone" name="phone" class="minimal-profile-input" maxlength="20" value="<?= e($me['customer_contact']) ?>" />
                  <small class="field-error" data-for="profilePhone"></small>
                </div>
              </section>

              <section class="acc-card">
                <h2 class="acc-card-title">Delivery address</h2>
                <p class="acc-hint acc-card-lead">We fill this in at checkout for you.</p>
                <div>
                  <label class="profile-input-label" for="profileRegion">Region</label>
                  <select id="profileRegion" name="region" class="minimal-profile-input-select">
                    <option value="">Select region</option>
                    <?php foreach (DELIVERY_REGIONS as $key => $label): ?>
                      <option value="<?= e($key) ?>"<?= $me['customer_city'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div>
                  <label class="profile-input-label" for="profileAddress">Delivery address</label>
                  <input type="text" id="profileAddress" name="address" class="minimal-profile-input" maxlength="255" placeholder="House number, street name" value="<?= e($me['customer_address']) ?>" />
                </div>
              </section>
            </div>
            <div class="acc-actions">
              <button type="submit" class="btn btn-primary">Save changes</button>
            </div>
          </form>
        <?php elseif ($tab === 'gifts'): ?>
          <section class="acc-card mgb">
            <div class="mgb-head">
              <h3 class="profile-section-title">My Gift Boxes</h3>
              <a class="mgb-new" href="<?= url('views/gift_box.php') ?>"><i class="ri-add-line"></i> Build a new box</a>
            </div>
            <div class="profile-section-divider"></div>

            <?php if (!$unpaidBoxes && !$orderedBoxes): ?>
              <p class="mgb-empty">You haven't made a gift box yet.</p>
            <?php endif; ?>

            <?php if ($unpaidBoxes): ?>
              <h4 class="mgb-group">Not paid yet <span><?= count($unpaidBoxes) ?></span></h4>
              <?php foreach ($unpaidBoxes as $box): ?>
                <div class="mgb-card">
                  <div class="mgb-thumbs">
                    <?php foreach ($box['items'] as $piece): ?>
                      <img src="<?= e(product_img($piece['product_image'])) ?>" alt="<?= e($piece['product_title']) ?>" />
                    <?php endforeach; ?>
                  </div>
                  <div class="mgb-info">
                    <div class="mgb-title-row">
                      <span class="mgb-name"><?= e($box['name']) ?></span>
                      <span class="mgb-badge mgb-badge-unpaid">Not paid</span>
                    </div>
                    <?php if (gift_names($box) !== ''): ?><p class="mgb-names"><i class="ri-price-tag-3-line"></i> <?= e(gift_names($box)) ?></p><?php endif; ?>
                    <p class="mgb-pieces"><?= e(implode(', ', array_column($box['items'], 'product_title'))) ?></p>
                    <div class="mgb-actions">
                      <span class="mgb-total"><?= money($box['items_total'] + $box['wrap_fee']) ?></span>
                      <form action="<?= url('actions/remove_from_cart_action.php') ?>" method="POST" class="inline-form js-confirm" data-confirm="Remove this gift box?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="cart_id" value="<?= (int) $box['first_cart_id'] ?>" />
                        <input type="hidden" name="from" value="gifts" />
                        <button type="submit" class="mgb-link">Remove</button>
                      </form>
                      <a class="mgb-pay" href="<?= url('views/checkout.php?box=' . (int) $box['box_id']) ?>">Checkout this box</a>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>

            <?php if ($orderedBoxes): ?>
              <h4 class="mgb-group">Ordered <span><?= count($orderedBoxes) ?></span></h4>
              <?php foreach ($orderedBoxes as $box): ?>
                <div class="mgb-card">
                  <div class="mgb-thumbs">
                    <?php foreach ($box['items'] as $piece): ?>
                      <img src="<?= e(product_img($piece['product_image'])) ?>" alt="<?= e($piece['product_title']) ?>" />
                    <?php endforeach; ?>
                  </div>
                  <div class="mgb-info">
                    <div class="mgb-title-row">
                      <span class="mgb-name"><?= e($box['name']) ?></span>
                      <span class="mgb-badge" style="<?= $statusStyles[$box['order_status']] ?? '' ?>"><?= e($box['order_status']) ?></span>
                    </div>
                    <?php if (gift_names($box) !== ''): ?><p class="mgb-names"><i class="ri-price-tag-3-line"></i> <?= e(gift_names($box)) ?></p><?php endif; ?>
                    <p class="mgb-pieces"><?= e(implode(', ', array_column($box['items'], 'product_title'))) ?></p>
                    <div class="mgb-actions">
                      <span class="mgb-total"><?= money($box['items_total']) ?></span>
                      <a class="mgb-link" href="<?= url('views/order_success.php?ref=' . urlencode($box['order_ref'])) ?>">Order <?= e($box['order_ref']) ?> · <?= e(date('M j, Y', strtotime($box['order_date']))) ?></a>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </section>
        <?php elseif ($tab === 'custom'): ?>
          <section class="acc-card mgb">
            <div class="mgb-head">
              <h3 class="profile-section-title">Custom Orders</h3>
              <a class="mgb-new" href="<?= url('views/all_products.php') ?>"><i class="ri-scissors-cut-line"></i> Customise a piece</a>
            </div>
            <div class="profile-section-divider"></div>

            <?php if (!$customRequests): ?>
              <p class="mgb-empty">No custom orders yet. Open any piece in the shop and choose &ldquo;Customise this piece&rdquo; to ask for another fabric, colour or size.</p>
            <?php endif; ?>

            <?php foreach (['Open' => $openCustom, 'Past' => $pastCustom] as $groupName => $group): ?>
              <?php if (!$group) continue; ?>
              <h4 class="mgb-group"><?= e($groupName) ?> <span><?= count($group) ?></span></h4>
              <?php foreach ($group as $r): ?>
                <div class="mgb-card cr-card">
                  <div class="mgb-thumbs cr-thumb">
                    <img src="<?= e(product_img($r['product_image'])) ?>" alt="<?= e($r['product_title']) ?>" />
                  </div>
                  <div class="mgb-info">
                    <div class="mgb-title-row">
                      <span class="mgb-name"><?= e($r['product_title']) ?><?= (int) $r['qty'] > 1 ? ' &times; ' . (int) $r['qty'] : '' ?></span>
                      <?php if ($r['status'] === 'ordered' && $r['order_status'] !== null): ?>
                        <span class="mgb-badge" style="<?= $statusStyles[$r['order_status']] ?? '' ?>"><?= e($r['order_status']) ?></span>
                      <?php else: ?>
                        <span class="mgb-badge cr-badge-<?= e($r['status']) ?>"><?= e(CustomOrderController::statusLabel($r['status'])) ?></span>
                      <?php endif; ?>
                    </div>
                    <ul class="custom-spec">
                      <?php foreach (CustomOrderController::spec($r) as $label => $value): ?>
                        <li><span><?= e($label) ?>:</span> <?= e($value) ?></li>
                      <?php endforeach; ?>
                    </ul>
                    <?php if ($r['notes']): ?><p class="mgb-pieces">Your note: &ldquo;<?= e($r['notes']) ?>&rdquo;</p><?php endif; ?>

                    <?php if ($r['status'] === 'quoted'): ?>
                      <div class="cr-quote">
                        <div class="cr-quote-line"><span>Our price</span><strong><?= money($r['quote_price']) ?><?= (int) $r['qty'] > 1 ? ' each' : '' ?></strong></div>
                        <div class="cr-quote-line"><span>Ready in</span><strong><?= e($r['lead_time']) ?></strong></div>
                        <?php if ($r['shop_note']): ?><p class="cr-shop-note">&ldquo;<?= e($r['shop_note']) ?>&rdquo;</p><?php endif; ?>
                      </div>
                    <?php elseif ($r['status'] === 'declined' && $r['shop_note']): ?>
                      <p class="cr-shop-note">&ldquo;<?= e($r['shop_note']) ?>&rdquo;</p>
                    <?php elseif ($r['status'] === 'requested'): ?>
                      <p class="mgb-pieces">Sent <?= e(date('M j, Y', strtotime($r['created_at']))) ?>. We'll reply here with a price and ready-by date.</p>
                    <?php endif; ?>

                    <div class="mgb-actions">
                      <?php if ($r['status'] === 'quoted'): ?>
                        <span class="mgb-total"><?= money($r['quote_price'] * $r['qty']) ?></span>
                      <?php elseif ($r['status'] === 'ordered'): ?>
                        <span class="mgb-total"><?= money($r['quote_price'] * $r['qty']) ?></span>
                        <?php if ($r['order_ref']): ?>
                          <a class="mgb-link" href="<?= url('views/order_success.php?ref=' . urlencode($r['order_ref'])) ?>">Order <?= e($r['order_ref']) ?></a>
                        <?php endif; ?>
                      <?php else: ?>
                        <span class="mgb-total"></span>
                      <?php endif; ?>
                      <?php if (in_array($r['status'], ['requested', 'quoted'], true)): ?>
                        <form action="<?= url('actions/custom_order_action.php') ?>" method="POST" class="inline-form js-confirm" data-confirm="Cancel this request?">
                          <?= csrf_field() ?>
                          <input type="hidden" name="op" value="cancel" />
                          <input type="hidden" name="request_id" value="<?= (int) $r['request_id'] ?>" />
                          <button type="submit" class="mgb-link"><?= $r['status'] === 'quoted' ? 'No thanks' : 'Cancel request' ?></button>
                        </form>
                      <?php endif; ?>
                      <?php if ($r['status'] === 'quoted'): ?>
                        <a class="mgb-pay" href="<?= url('views/checkout.php?custom=' . (int) $r['request_id']) ?>">Accept &amp; pay</a>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endforeach; ?>
          </section>
        <?php else: ?>
          <section class="acc-card acc-orders">
            <h2 class="acc-card-title">Order history</h2>
            <?php if (!$orders): ?>
              <p class="mgb-empty">No orders yet. <a href="<?= url('views/all_products.php') ?>">Browse the shop</a></p>
            <?php else: ?>
              <ul class="acc-order-list">
                <?php foreach ($orders as $order): ?>
                  <li>
                    <a class="acc-order" href="<?= url('views/order_success.php?ref=' . urlencode($order['order_ref'])) ?>">
                      <span class="acc-order-ref"><?= e($order['order_ref']) ?></span>
                      <span class="acc-order-date"><?= e(date('M j, Y', strtotime($order['order_date']))) ?></span>
                      <span class="acc-order-total"><?= money($order['total']) ?></span>
                      <span class="acc-status" style="<?= $statusStyles[$order['order_status']] ?? '' ?>"><?= e($order['order_status']) ?></span>
                      <i class="ri-arrow-right-s-line" aria-hidden="true"></i>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </section>
        <?php endif; ?>
  </main>
</div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
