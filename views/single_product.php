<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/ProductController.php';
require_once APP_ROOT . '/controllers/NotificationsController.php';
require_once APP_ROOT . '/controllers/CollectionController.php';

$productCtrl = new ProductController();
$productId = int_param($_GET, 'id');
$product = $productId ? $productCtrl->getProductById($productId) : null;
if ($product === null) {
    flash('error', 'That product could not be found.');
    redirect('views/all_products.php');
}
// Recommendations: bought together (from past orders), similar pieces, and what this shopper looked at before.
$recentlyViewed = $productCtrl->getRecentlyViewed((int) $product['product_id'], 5);
ProductController::rememberViewed((int) $product['product_id']);
$boughtTogether = $productCtrl->getBoughtTogether((int) $product['product_id'], 5);
$related = $productCtrl->getRelatedProducts($product, 5, array_column($boughtTogether, 'product_id'));
$inCollections = (new CollectionController())->forProduct((int) $product['product_id']);

$soldOut = (int) $product['product_stock'] <= 0;
$images = ProductController::allImages($product);
$firstColor = $product['colors'][0] ?? null;
// Stock is per size: start on the first size that is in stock.
$sizeLeft = fn (string $s) => (int) ($product['size_stock'][$s] ?? 0);
$firstSize = $product['sizes'][0] ?? '';
foreach ($product['sizes'] as $s) {
    if ($sizeLeft($s) > 0) {
        $firstSize = $s;
        break;
    }
}

$pageTitle = $product['product_title'] . ' | Coloured Yarns and More';
$activeNav = 'shop';
require __DIR__ . '/layout/header.php';
$inWishlist = in_array((int) $product['product_id'], $wishlistIds, true);
?>
<div class="page-container active" id="productPage">
  <div class="container" style="padding-top: 40px; padding-bottom: 80px;">

    <div class="breadcrumb-container" style="margin-bottom: 30px;">
      <a href="<?= url('index.php') ?>" class="breadcrumb-link">HOME</a>
      <span class="breadcrumb-separator">›</span>
      <a href="<?= url('views/all_products.php') ?>" class="breadcrumb-link">PRODUCTS</a>
      <span class="breadcrumb-separator">›</span>
      <span class="breadcrumb-active"><?= e(mb_strtoupper($product['product_title'])) ?></span>
    </div>

    <div class="product-purchase-grid">
      <div class="purchase-media-container">
        <div class="purchase-thumbnails-strip">
          <?php foreach ($images as $i => $img): ?>
            <div class="purchase-thumbnail<?= $i === 0 ? ' active' : '' ?>" data-src="<?= e(product_img($img)) ?>">
              <img src="<?= e(product_img($img)) ?>" alt="<?= e($product['product_title']) ?> view <?= $i + 1 ?>" />
            </div>
          <?php endforeach; ?>
        </div>
        <div class="purchase-main-image-wrapper">
          <img id="purchaseMainImage" src="<?= e(product_img($images[0] ?? '')) ?>" alt="<?= e($product['product_title']) ?>" />
        </div>
      </div>

      <div class="purchase-details-container">
        <div>
          <div class="purchase-vendor">COLOURED YARNS · <?= e(mb_strtoupper($product['cat_name'])) ?></div>
          <h1 class="purchase-title" style="margin-top: 15px;"><?= e($product['product_title']) ?></h1>
        </div>

        <div class="purchase-price">
          <?= money($product['product_price']) ?>
          <?php if ($product['product_old_price'] !== null): ?>
            <span class="price-old" style="text-decoration: line-through; color: var(--text-light); font-size: 1rem; margin-left: 10px;"><?= money($product['product_old_price']) ?></span>
          <?php endif; ?>
        </div>

        <?php if ($soldOut): ?>
          <?php
            $alertEmail = NotificationsController::waitingEmail((int) $product['product_id']);
            $knownEmail = $_SESSION['customer_email'] ?? '';
          ?>
          <!-- Sold out: tap the bell to be emailed when it's back. Signed in = one tap; guests type their email first. -->
          <div class="notify<?= $alertEmail ? ' is-done' : '' ?>" data-notify<?= $knownEmail !== '' ? ' data-notify-known' : '' ?>>
            <form class="notify-form" id="notifyForm" action="<?= url('actions/stock_alert_action.php') ?>" method="POST" novalidate>
              <?= csrf_field() ?>
              <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>" />
              <button type="<?= $knownEmail !== '' ? 'submit' : 'button' ?>" class="notify-bell" data-notify-bell
                      aria-label="<?= $alertEmail ? 'You will be emailed when it is back' : 'Notify me when it\'s back' ?>">
                <span class="notify-wave"></span><span class="notify-wave"></span>
                <i class="ri-notification-3-line notify-bell-off" aria-hidden="true"></i>
                <i class="ri-notification-3-fill notify-bell-on" aria-hidden="true"></i>
                <span class="notify-spinner" aria-hidden="true"></span>
              </button>

              <div class="notify-copy">
                <!-- 1. Before -->
                <div class="notify-step notify-step--ask">
                  <strong class="notify-title">Sold out &middot; Notify me when it's back</strong>
                  <span class="notify-sub">Tap the bell and we'll send you one email.</span>
                </div>
                <!-- 2. Guests: their email -->
                <div class="notify-step notify-step--email">
                  <strong class="notify-title">Where should we email you?</strong>
                  <div class="notify-field">
                    <input type="email" name="email" maxlength="150" placeholder="Your email address" autocomplete="email" aria-label="Your email address"
                           value="<?= e($alertEmail ?? $knownEmail) ?>" />
                    <button type="submit" class="notify-send" aria-label="Notify me"><i class="ri-arrow-right-line" aria-hidden="true"></i></button>
                  </div>
                  <small class="notify-error" role="alert"></small>
                </div>
                <!-- 3. Done -->
                <div class="notify-step notify-step--done" role="status" aria-live="polite">
                  <strong class="notify-title">We'll email you when it's back</strong>
                  <span class="notify-sub">to <b data-notify-email><?= e($alertEmail ?? '') ?></b> &middot;
                    <button type="button" class="notify-change" data-notify-change>Use a different email</button></span>
                </div>
              </div>
            </form>
          </div>
        <?php endif; ?>
        <form action="<?= url('actions/add_to_cart_action.php') ?>" method="POST" id="purchaseForm"<?= $soldOut ? ' class="is-sold-out"' : '' ?>>
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>" />

          <?php if ($product['colors']): ?>
            <div class="purchase-option-group">
              <div class="purchase-option-label">Color: <span id="selectedColorNameLabel" style="font-weight: 500; color: var(--text-dark);"><?= e($firstColor['color_name']) ?></span></div>
              <div class="purchase-swatches-row">
                <?php foreach ($product['colors'] as $i => $c): ?>
                  <label class="purchase-swatch<?= $i === 0 ? ' active' : '' ?>" style="background-color: <?= e($c['color_hex']) ?>;" title="<?= e($c['color_name']) ?>" data-name="<?= e($c['color_name']) ?>">
                    <input type="radio" name="color_id" value="<?= (int) $c['color_id'] ?>" class="visually-hidden"<?= $i === 0 ? ' checked' : '' ?> />
                  </label>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>

          <div class="purchase-option-group">
            <div class="purchase-option-label">
              Size: <span id="selectedSizeLabel" style="font-weight: 500; color: var(--text-dark);"><?= e($firstSize) ?></span>
              <span class="size-guide-trigger" id="sizeGuideOpenBtn" style="margin-left: 15px; cursor: pointer; text-decoration: underline;">Size Guide</span>
            </div>
            <div class="purchase-sizes-row">
              <?php foreach ($product['sizes'] as $size): $left = $sizeLeft($size); $on = $size === $firstSize; ?>
                <label class="purchase-size-btn<?= $on ? ' active' : '' ?><?= $left <= 0 ? ' is-soldout' : '' ?>" data-stock="<?= $left ?>"<?= $left <= 0 ? ' title="Sold out in ' . e($size) . '"' : '' ?>>
                  <input type="radio" name="size" value="<?= e($size) ?>" class="visually-hidden"<?= $on ? ' checked' : '' ?><?= $left <= 0 ? ' disabled' : '' ?> />
                  <?= e($size) ?><?php if ($left <= 0): ?><span class="visually-hidden"> (sold out)</span><?php endif; ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <?php if (!$soldOut): ?>
          <div class="purchase-controls-row">
              <div class="purchase-qty-selector" data-max="<?= $sizeLeft($firstSize) ?>" data-price="<?= e($product['product_price']) ?>">
                <span class="purchase-qty-btn" id="purchaseQtyDec" role="button" aria-label="Decrease quantity"><i class="ri-subtract-line"></i></span>
                <span class="purchase-qty-val" id="purchaseQtyVal">1</span>
                <span class="purchase-qty-btn" id="purchaseQtyInc" role="button" aria-label="Increase quantity"><i class="ri-add-line"></i></span>
                <input type="hidden" name="qty" id="purchaseQtyInput" value="1" />
              </div>
              <button type="submit" class="btn-purchase-add-to-cart" id="purchaseAddToCartBtn">
                Add to Cart • <?= money($product['product_price']) ?>
              </button>
          </div>
          <?php endif; ?>
        </form>


        <form action="<?= url('actions/wishlist_action.php') ?>" method="POST" class="js-wishlist-form">
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>" />
          <button type="submit" class="purchase-wishlist-btn">
            <i class="<?= $inWishlist ? 'ri-heart-fill' : 'ri-heart-line' ?>"<?= $inWishlist ? ' style="color: var(--accent-terracotta);"' : '' ?>></i>
            <span><?= $inWishlist ? 'In Wishlist' : 'Add to Wishlist' ?></span>
          </button>
        </form>

        <?php if ((int) $product['allow_custom']): ?>
          <a class="purchase-custom-link" href="<?= url('views/custom_order.php?product=' . (int) $product['product_id']) ?>">
            <i class="ri-scissors-cut-line"></i>
            <span class="purchase-custom-text">
              <strong>Customise this piece</strong>
              <small><?= StoreListsController::productColours((int) $product['product_id']) ? 'Another colour or size' : 'Another size or your measurements' ?><?= is_logged_in() ? '' : ' · sign in to request' ?></small>
            </span>
            <i class="ri-arrow-right-s-line"></i>
          </a>
        <?php endif; ?>

        <?php if ($inCollections): ?>
          <p class="purchase-collections">
            <i class="ri-stack-line" aria-hidden="true"></i>
            <span>From the
              <?php foreach ($inCollections as $n => $col): ?><?= $n > 0 ? ($n === count($inCollections) - 1 ? ' and ' : ', ') : '' ?><a href="<?= e(CollectionController::url($col['slug'])) ?>"><?= e($col['name']) ?></a><?php endforeach; ?>
              <?= count($inCollections) === 1 ? 'collection' : 'collections' ?></span>
          </p>
        <?php endif; ?>

        <?php if (!$soldOut): $firstLeft = $sizeLeft($firstSize); ?>
          <p id="sizeStockNote" data-low="<?= (int) LOW_STOCK_LIMIT ?>" style="font-size: 0.8rem; color: var(--accent-terracotta); margin: 0;"<?= $firstLeft >= LOW_STOCK_LIMIT ? ' hidden' : '' ?>>Only <?= $firstLeft ?> left in size <?= e($firstSize) ?>.</p>
        <?php endif; ?>

        <div class="purchase-accordion-wrapper" style="margin-top: 10px;">
          <div class="purchase-accordion-item">
            <div class="purchase-accordion-header active">
              <span>Description</span>
              <i class="ri-arrow-up-s-line"></i>
            </div>
            <div class="purchase-accordion-body active">
              <p><?= nl2br(e($product['product_desc'])) ?></p>
            </div>
          </div>

          <div class="purchase-accordion-item">
            <div class="purchase-accordion-header">
              <span>Details &amp; Care</span>
              <i class="ri-arrow-up-s-line"></i>
            </div>
            <div class="purchase-accordion-body">
              <p><?= nl2br(e($product['product_details'])) ?></p>
            </div>
          </div>

          <div class="purchase-accordion-item">
            <div class="purchase-accordion-header">
              <span>Delivery &amp; Returns</span>
              <i class="ri-arrow-up-s-line"></i>
            </div>
            <div class="purchase-accordion-body">
              <p><?= delivery_blurb() ?> Local dispatch takes 1-2 business days for Accra, and 2-4 business days for other regions. Unworn pieces with tags can be returned within 7 days for a refund. <a href="<?= url('views/returns.php') ?>">Delivery &amp; returns</a></p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <?php
    $strips = [
        ['Customers also bought', $boughtTogether, 'bought'],
        ['You may also like', $related, 'related'],
        ['Recently viewed', $recentlyViewed, 'recent'],
    ];
    foreach ($strips as [$stripTitle, $stripProducts, $stripKey]):
        if (!$stripProducts) continue; ?>
      <section class="related-products-section" data-recs="<?= $stripKey ?>" aria-label="<?= e($stripTitle) ?>">
        <h3 class="related-products-title"><?= e($stripTitle) ?></h3>
        <div class="related-products-grid">
          <?php foreach ($stripProducts as $rp): ?>
            <?php require __DIR__ . '/layout/mini_card.php'; ?>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach; ?>
  </div>
</div>

<!-- Size guide -->
<div class="modal-backdrop" id="modalBackdrop"></div>
<div class="size-guide-modal" id="sizeGuideModal">
  <div class="drawer-header" style="padding: 0 0 20px 0; border-bottom: 1px solid var(--border-light);">
    <h3 class="drawer-title">Size Guide</h3>
    <div class="drawer-close" id="sizeGuideCloseBtn"><i class="ri-close-line"></i></div>
  </div>
  <p style="font-size: 0.85rem; color: var(--text-muted); margin-top: 15px;">Our garments are designed for standard sizing with fluid draping. Please refer to your body measurements below.</p>
  <table class="size-table">
    <thead>
      <tr><th>Size</th><th>Chest (in)</th><th>Waist (in)</th><th>Hips (in)</th></tr>
    </thead>
    <tbody>
      <tr><td>XS</td><td>31 - 32.5</td><td>24 - 25.5</td><td>34 - 35.5</td></tr>
      <tr><td>S</td><td>33 - 34.5</td><td>26 - 27.5</td><td>36 - 37.5</td></tr>
      <tr><td>M</td><td>35 - 36.5</td><td>28 - 29.5</td><td>38 - 39.5</td></tr>
      <tr><td>L</td><td>38 - 39.5</td><td>31 - 32.5</td><td>41 - 42.5</td></tr>
      <tr><td>XL</td><td>41 - 42.5</td><td>34 - 35.5</td><td>44 - 45.5</td></tr>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
