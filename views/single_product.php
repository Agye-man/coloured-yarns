<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/ProductController.php';

$productCtrl = new ProductController();
$productId = int_param($_GET, 'id');
$product = $productId ? $productCtrl->getProductById($productId) : null;
if ($product === null) {
    flash('error', 'That product could not be found.');
    redirect('views/all_products.php');
}
$related = $productCtrl->getRelatedProducts($product, 5);

$soldOut = (int) $product['product_stock'] <= 0;
$images = array_values(array_unique(array_filter([$product['product_image'], $product['product_hover_image']])));
$firstColor = $product['colors'][0] ?? null;
$firstSize = $product['sizes'][0] ?? '';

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
          <p class="purchase-sold-out" role="status"><i class="ri-information-line" aria-hidden="true"></i>
            This piece has sold out. Add it to your wishlist<?= (int) $product['allow_custom'] ? ', or ask us to make one for you' : '' ?>.</p>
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
              <?php foreach ($product['sizes'] as $i => $size): ?>
                <label class="purchase-size-btn<?= $i === 0 ? ' active' : '' ?>">
                  <input type="radio" name="size" value="<?= e($size) ?>" class="visually-hidden"<?= $i === 0 ? ' checked' : '' ?> />
                  <?= e($size) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="purchase-controls-row">
            <?php if ($soldOut): ?>
              <button type="button" class="btn-purchase-add-to-cart" disabled aria-disabled="true" style="background-color: var(--text-muted); cursor: not-allowed; width: 100%; text-align: center;">SOLD OUT</button>
            <?php else: ?>
              <div class="purchase-qty-selector" data-max="<?= (int) $product['product_stock'] ?>" data-price="<?= e($product['product_price']) ?>">
                <span class="purchase-qty-btn" id="purchaseQtyDec" role="button" aria-label="Decrease quantity"><i class="ri-subtract-line"></i></span>
                <span class="purchase-qty-val" id="purchaseQtyVal">1</span>
                <span class="purchase-qty-btn" id="purchaseQtyInc" role="button" aria-label="Increase quantity"><i class="ri-add-line"></i></span>
                <input type="hidden" name="qty" id="purchaseQtyInput" value="1" />
              </div>
              <button type="submit" class="btn-purchase-add-to-cart" id="purchaseAddToCartBtn">
                Add to Cart • <?= money($product['product_price']) ?>
              </button>
            <?php endif; ?>
          </div>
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
              <small>Another fabric, colour or size<?= is_logged_in() ? '' : ' · sign in to request' ?></small>
            </span>
            <i class="ri-arrow-right-s-line"></i>
          </a>
        <?php endif; ?>

        <?php if (!$soldOut && (int) $product['product_stock'] < LOW_STOCK_LIMIT): ?>
          <p style="font-size: 0.8rem; color: var(--accent-terracotta); margin: 0;">Only <?= (int) $product['product_stock'] ?> left in stock.</p>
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
              <p>Free local delivery within Ghana on orders over <?= money(FREE_DELIVERY_THRESHOLD) ?>. Local dispatch takes 1-2 business days for Accra, and 2-4 business days for other regions. Returns accepted within 14 days of delivery on unworn products with tags attached.</p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <?php if ($related): ?>
      <div class="related-products-section">
        <h3 class="related-products-title">YOU MAY ALSO LIKE</h3>
        <div class="related-products-grid">
          <?php foreach ($related as $rp): ?>
            <?php $rpSoldOut = (int) $rp['product_stock'] <= 0; ?>
            <a class="product-card<?= $rpSoldOut ? ' is-sold-out' : '' ?>" href="<?= url('views/single_product.php?id=' . (int) $rp['product_id']) ?>">
              <div class="product-img-wrapper" style="background-color: #EBEBEB; aspect-ratio: 3/4; position: relative;">
                <img class="product-img main-img" src="<?= e(product_img($rp['product_image'])) ?>" alt="<?= e($rp['product_title']) ?>" />
                <img class="product-img hover-img" src="<?= e(product_img($rp['product_hover_image'] ?: $rp['product_image'])) ?>" alt="<?= e($rp['product_title']) ?> detail" />
                <?php if ($rpSoldOut): ?><span class="sold-out-veil" aria-hidden="true"><span>Sold out</span></span><?php endif; ?>
              </div>
              <div class="product-info" style="padding-top: 15px; text-align: left;">
                <span class="product-title" style="font-size: 0.78rem; font-weight: 600; letter-spacing: 0.05em; text-transform: uppercase;"><?= e($rp['product_title']) ?></span>
                <div class="product-price-row" style="margin-top: 4px; font-size: 0.75rem; font-weight: 500; color: var(--text-muted);">
                  <?php if ($rp['product_old_price'] !== null): ?>
                    <span class="price-sale"><?= money($rp['product_price']) ?></span>
                    <span class="price-old" style="text-decoration: line-through; color: var(--text-light); font-size: 0.85rem; margin-left: 8px;"><?= money($rp['product_old_price']) ?></span>
                  <?php else: ?>
                    <span class="price-regular"><?= money($rp['product_price']) ?></span>
                  <?php endif; ?>
                  <?php if ($rpSoldOut): ?><span class="price-sold-out">Sold out</span><?php endif; ?>
                </div>
                <div class="rp-swatches">
                  <?php foreach ($rp['colors'] as $i => $c): ?>
                    <span class="rp-swatch<?= $i === 0 ? ' active' : '' ?>" style="background-color: <?= e($c['color_hex']) ?>;" title="<?= e($c['color_name']) ?>"></span>
                  <?php endforeach; ?>
                </div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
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
