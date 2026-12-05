<?php
/**
 * Custom order request (F4): ask for this product in another fabric, colour or size.
 * Signed-in customers only. The shop replies with a price and ready-by time in My Account > Custom Orders.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/CustomOrderController.php';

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

$pageTitle = 'Customise ' . $product['product_title'] . ' | Coloured Yarns and More';
$activeNav = 'shop';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active">
  <div class="container cr-page">
    <a class="checkout-back-link" href="<?= url('views/single_product.php?id=' . (int) $product['product_id']) ?>"><i class="ri-arrow-left-line"></i> Back to <?= e($product['product_title']) ?></a>

    <div class="cr-layout">
      <aside class="cr-product">
        <img src="<?= e(product_img($product['product_image'])) ?>" alt="<?= e($product['product_title']) ?>" />
        <div class="cr-product-info">
          <span class="cr-kicker">Customising</span>
          <h1 class="cr-product-title"><?= e($product['product_title']) ?></h1>
          <p class="cr-product-price">From <?= money($product['product_price']) ?> in the shop</p>
          <dl class="cr-now">
            <?php if ($colours): ?>
              <dt>Colours now</dt><dd><?= e(implode(', ', array_column($colours, 'color_name'))) ?></dd>
            <?php endif; ?>
            <dt>Sizes now</dt><dd><?= e(implode(', ', $product['sizes'])) ?></dd>
          </dl>
        </div>
      </aside>

      <form class="cr-form" id="customOrderForm" action="<?= url('actions/custom_order_action.php') ?>" method="POST" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="op" value="request" />
        <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>" />

        <h2 class="cr-title">Make it yours</h2>
        <p class="cr-lead">Tell us what you'd like different. We'll reply with a price and a ready-by date, and you only pay if you accept.</p>

        <div class="checkout-form-group">
          <label for="crFabric">Fabric <span class="cr-optional">optional</span></label>
          <input type="text" id="crFabric" name="fabric" maxlength="100" placeholder="e.g. Kente, Adire, plain linen" value="<?= e(old('fabric')) ?>" />
        </div>

        <div class="checkout-form-group">
          <label for="crColour">Colour <span class="cr-optional">optional</span></label>
          <input type="text" id="crColour" name="colour" maxlength="50" placeholder="e.g. Emerald green" value="<?= e(old('colour')) ?>" />
        </div>

        <fieldset class="cr-fieldset">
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
            <p class="cr-hint"><span class="cr-dot"></span> Sizes with a dot aren't sold in the shop for this piece. We can make them.</p>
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
            <p class="cr-hint">Measure over light clothing. Length is from the top of the shoulder to where you'd like the hem.</p>
          </div>
        </fieldset>

        <div class="cr-row">
          <div class="checkout-form-group cr-qty">
            <label for="crQty">Quantity</label>
            <input type="number" id="crQty" name="qty" min="1" max="<?= CustomOrderController::MAX_QTY ?>" value="<?= e(old('qty', '1')) ?>" />
          </div>
        </div>

        <div class="checkout-form-group">
          <label for="crNotes">Anything else? <span class="cr-optional">optional</span></label>
          <textarea id="crNotes" name="notes" rows="3" maxlength="500" placeholder="e.g. Needed for a wedding on 14 March. Slightly longer sleeves, please."><?= e(old('notes')) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary cr-submit">Send request</button>
        <p class="cr-after"><i class="ri-time-line"></i> You'll see our reply in <a href="<?= url('views/account/my_account.php?tab=custom') ?>">My Account &rsaquo; Custom Orders</a>.</p>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
