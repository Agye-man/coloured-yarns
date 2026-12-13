<?php
/**
 * Custom order request (F4): ask for this product in another colour or size (the fabric stays as shown).
 * Signed-in customers only. The shop replies with a price and ready-by time in My Account > Custom Orders.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/CustomOrderController.php';
require_once APP_ROOT . '/controllers/ProductController.php';

require_customer();

$product = (new CustomOrderController())->getCustomisableProduct(int_param($_GET, 'product'));
if ($product === null) {
    flash('error', 'This piece can\'t be customised.');
    redirect('views/all_products.php');
}
require_once APP_ROOT . '/classes/ProductClass.php';
$colours = (new ProductClass())->getColorsFor([(int) $product['product_id']])[(int) $product['product_id']] ?? [];

// Sizes offered on the form: every standard size, with the ones this piece is already sold in marked.
$formSizes = array_values(array_unique(array_merge(['XS', 'S', 'M', 'L', 'XL', 'XXL'], $product['sizes'])));
$sizeMode = old('size_mode', 'standard');
$colourOptions = CustomOrderController::colourOptions((int) $product['product_id']);
$images = ProductController::allImages($product);

// Set prices: shown live as the customer chooses (main.js), and charged the same way by the server.
$pricing = SettingsController::customPricing();
$autoPrice = $pricing['auto'];
$sizeExtra = CustomOrderController::sizeExtra($product, $pricing);

$pageTitle = 'Customise ' . $product['product_title'] . ' | Coloured Yarns and More';
$activeNav = 'shop';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active">
  <div class="container cr-page">

    <div class="breadcrumb-container" style="margin-bottom: 30px;">
      <a href="<?= url('index.php') ?>" class="breadcrumb-link">HOME</a>
      <span class="breadcrumb-separator">›</span>
      <a href="<?= url('views/all_products.php') ?>" class="breadcrumb-link">PRODUCTS</a>
      <span class="breadcrumb-separator">›</span>
      <a href="<?= url('views/single_product.php?id=' . (int) $product['product_id']) ?>" class="breadcrumb-link"><?= e(mb_strtoupper($product['product_title'])) ?></a>
      <span class="breadcrumb-separator">›</span>
      <span class="breadcrumb-active">CUSTOMISE</span>
    </div>

    <div class="product-purchase-grid cr-layout">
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

      <div class="cr-main">
        <div class="cr-product-info">
          <div class="purchase-vendor cr-kicker">CUSTOMISING · <?= e(mb_strtoupper($product['cat_name'] ?? '')) ?></div>
          <h1 class="purchase-title" style="margin-top: 15px;"><?= e($product['product_title']) ?></h1>
          <p class="cr-product-price">From <?= money($product['product_price']) ?> in the shop</p>
        </div>

      <form class="cr-form" id="customOrderForm" action="<?= url('actions/custom_order_action.php') ?>" method="POST" novalidate
            <?php if ($autoPrice): ?>data-price-base="<?= e((string) (float) $product['product_price']) ?>" data-price-colour="<?= e((string) $pricing['colour']) ?>"
            data-price-size="<?= e((string) $sizeExtra) ?>" data-price-measure="<?= e((string) $pricing['measure']) ?>" data-currency="<?= e(CY_CURRENCY) ?>"<?php endif; ?>>
        <?= csrf_field() ?>
        <input type="hidden" name="op" value="request" />
        <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>" />

        <h2 class="cr-title">Make it yours</h2>
        <p class="cr-lead"><?= $colourOptions ? 'Choose a colour and your size.' : 'Choose your size, or send your measurements.' ?> <?= $autoPrice ? 'You\'ll see your price as you choose.' : 'We\'ll send a price and ready-by date, and you only pay if you accept.' ?></p>

        <?php if ($colourOptions): ?>
        <fieldset class="cr-fieldset" id="crColourSet">
          <legend>Colour</legend>
          <div class="cr-colours">
            <label class="cr-colour" title="Same as shown<?= $colours ? ': ' . e(implode(', ', array_column($colours, 'color_name'))) : '' ?>">
              <input type="radio" name="colour" value=""<?= old('colour') === '' ? ' checked' : '' ?> />
              <span class="cr-colour-swatch cr-colour-swatch--same"><img src="<?= e(product_img($product['product_image'])) ?>" alt="" /></span>
              <span class="cr-colour-name">As shown</span>
            </label>
            <?php foreach ($colourOptions as $colourName => $hex): ?>
              <label class="cr-colour">
                <input type="radio" name="colour" value="<?= e($colourName) ?>"<?= old('colour') === $colourName ? ' checked' : '' ?> />
                <span class="cr-colour-swatch" style="background: <?= e($hex) ?>;"></span>
                <span class="cr-colour-name"><?= e($colourName) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <?php else: ?>
          <input type="hidden" name="colour" value="" />
        <?php endif; ?>

        <fieldset class="cr-fieldset" id="crSizeSet">
          <legend>Size *</legend>
          <div class="cr-mode">
            <label class="cr-mode-opt">
              <input type="radio" name="size_mode" value="standard"<?= $sizeMode !== 'measure' ? ' checked' : '' ?> />
              <span>Standard size</span>
            </label>
            <label class="cr-mode-opt">
              <input type="radio" name="size_mode" value="measure"<?= $sizeMode === 'measure' ? ' checked' : '' ?> />
              <span>My measurements</span>
            </label>
          </div>

          <div class="cr-mode-panel" data-mode="standard">
            <div class="cr-sizes">
              <?php foreach ($formSizes as $size): $inShop = in_array($size, $product['sizes'], true); ?>
                <label class="cr-size<?= $inShop ? '' : ' is-new' ?>">
                  <input type="radio" name="size" value="<?= e($size) ?>"<?= old('size') === $size ? ' checked' : '' ?> />
                  <span><?= e($size) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
            <p class="cr-hint"><span class="cr-dot"></span> Not in the shop, but we can make it.</p>
          </div>

          <div class="cr-mode-panel" data-mode="measure">
            <div class="cr-measure-grid">
              <?php foreach (CustomOrderController::MEASUREMENTS as $key => $label): ?>
                <div class="checkout-form-group">
                  <label for="cr_<?= $key ?>"><?= e($label) ?> (cm)</label>
                  <input type="number" id="cr_<?= $key ?>" name="<?= $key ?>" inputmode="decimal" step="0.5"
                         min="<?= CustomOrderController::MEASURE_MIN ?>" max="<?= CustomOrderController::MEASURE_MAX ?>" value="<?= e(old($key)) ?>" />
                </div>
              <?php endforeach; ?>
            </div>
            <p class="cr-hint">In cm, over light clothing. Length: shoulder to hem.</p>
          </div>
        </fieldset>

        <div class="checkout-form-group">
          <label for="crNotes">Anything else? <span class="cr-optional">optional</span></label>
          <textarea id="crNotes" name="notes" rows="2" maxlength="500" placeholder="e.g. Needed for a wedding on 14 March. Slightly longer sleeves, please."><?= e(old('notes')) ?></textarea>
        </div>

        <?php if ($autoPrice): ?>
          <div class="cr-price" id="crPrice" aria-live="polite">
            <div class="cr-price-row"><span>Shop price</span><span><?= money($product['product_price']) ?></span></div>
            <div class="cr-price-row" data-price-line="colour" hidden><span>Different colour</span><span>+<?= money($pricing['colour']) ?></span></div>
            <div class="cr-price-row" data-price-line="size" hidden><span>Size <b data-price-size-name></b> (made specially)</span><span>+<?= money($sizeExtra) ?></span></div>
            <div class="cr-price-row" data-price-line="measure" hidden><span>Made to your measurements</span><span>+<?= money($pricing['measure']) ?></span></div>
            <div class="cr-price-total">
              <span>Your price<small data-price-qty hidden></small></span>
              <strong data-price-total><?= money($product['product_price']) ?></strong>
            </div>
            <p class="cr-price-note">Delivery is added at checkout.</p>
          </div>
        <?php endif; ?>

        <div class="cr-send">
          <div class="cr-qty">
            <label for="crQty">Qty</label>
            <input type="number" id="crQty" name="qty" min="1" max="<?= CustomOrderController::MAX_QTY ?>" value="<?= e(old('qty', '1')) ?>" />
          </div>
          <button type="submit" class="btn btn-primary cr-submit"><?= $autoPrice ? 'Continue to payment' : 'Send request' ?></button>
        </div>
        <?php if ($autoPrice): ?>
          <p class="cr-after"><i class="ri-time-line"></i> Made for you in <?= e($pricing['lead']) ?> once paid. Not ready? Your request waits in <a href="<?= url('views/account/my_account.php?tab=custom') ?>">My Account &rsaquo; Custom Orders</a>.</p>
        <?php else: ?>
          <p class="cr-after"><i class="ri-time-line"></i> You'll see our reply in <a href="<?= url('views/account/my_account.php?tab=custom') ?>">My Account &rsaquo; Custom Orders</a>.</p>
        <?php endif; ?>
      </form>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
