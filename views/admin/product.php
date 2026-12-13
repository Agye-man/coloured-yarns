<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/ProductController.php';

$productCtrl = new ProductController();
$categories = $productCtrl->getAllCategories();

// Edit mode when ?edit_id=N is present, otherwise add mode.
$editId = int_param($_GET, 'edit_id');
$product = $editId ? $productCtrl->getProductById($editId) : null;
if ($editId && $product === null) {
    flash('error', 'Product not found.');
    redirect('views/admin/products.php');
}
$isEdit = $product !== null;

// Opened from Admin > Categories: go back there afterwards, and preselect that category for a new product.
$fromCats = ($_GET['from'] ?? '') === 'categories' || ($_SESSION['old']['from'] ?? '') === 'categories';
$presetCat = $isEdit ? 0 : int_param($_GET, 'cat');
$backUrl = $fromCats
    ? url('views/admin/categories.php' . (($isEdit ? (int) $product['product_cat'] : $presetCat) ? '?open=' . ($isEdit ? (int) $product['product_cat'] : $presetCat) : ''))
    : url('views/admin/products.php');

// Values: from the last failed submit first, then the saved product, then blanks.
$hasOld = isset($_SESSION['old']['title']);
$v = fn (string $key, string $col, $default = '') => $hasOld ? old($key) : (string) ($product[$col] ?? $default);
$selectedSizes = $hasOld ? ($_SESSION['old']['sizes'] ?? []) : ($product['sizes'] ?? []);
$sizeStock = $hasOld ? ($_SESSION['old']['size_stock'] ?? []) : ($product['size_stock'] ?? []);
$colors = $hasOld ? ($_SESSION['old']['colors'] ?? []) : array_map(
    fn ($c) => ['id' => (int) $c['color_id'], 'name' => $c['color_name'], 'hex' => $c['color_hex']],
    $product['colors'] ?? []
);
if (!$colors) {
    $colors = [['id' => 0, 'name' => '', 'hex' => '#C84B31']];
}

// The server's limit for one whole form submit (all photos together), for the browser-side check.
$postMax = (function (): int {
    $raw = trim((string) ini_get('post_max_size'));
    $n = (int) $raw;
    $unit = strtolower(substr($raw, -1));
    return $n * ($unit === 'g' ? 1 << 30 : ($unit === 'm' ? 1 << 20 : ($unit === 'k' ? 1 << 10 : 1)));
})();

$adminActions = '<a class="btn btn-secondary btn-sm" href="' . $backUrl . '"><i class="ri-arrow-left-line"></i> Back to ' . ($fromCats ? 'Categories' : 'Products') . '</a>';
$adminTitle = $isEdit ? 'Edit Product' : 'Add New Product';
$adminTab = 'products';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active">
  <form id="adminProductForm" class="pf" action="<?= url($isEdit ? 'actions/update_product_action.php' : 'actions/add_product_action.php') ?>" method="POST" enctype="multipart/form-data" data-post-max="<?= $postMax ?>" novalidate>
    <?= csrf_field() ?>
    <?php if ($fromCats): ?>
      <input type="hidden" name="from" value="categories" />
    <?php endif; ?>
    <?php if ($isEdit): ?>
      <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>" />
    <?php endif; ?>

    <div class="pf-layout">
      <!-- Left: what the customer reads and sees -->
      <div class="pf-main">
        <section class="admin-card pf-card">
          <h2 class="pf-title">Product</h2>
          <div class="form-group-admin">
            <label for="formProductName">Product Name *</label>
            <input type="text" id="formProductName" name="title" required maxlength="200" placeholder="e.g. Linen Collarless Kaftan" value="<?= e($v('title', 'product_title')) ?>" />
            <small class="field-error" data-for="formProductName"></small>
          </div>
          <div class="form-group-admin">
            <label for="formProductDesc">Description *</label>
            <textarea id="formProductDesc" name="desc" required rows="4" placeholder="Describe the piece, the fabric, the inspiration..."><?= e($v('desc', 'product_desc')) ?></textarea>
            <small class="field-error" data-for="formProductDesc"></small>
          </div>
          <div class="form-group-admin">
            <label for="formProductDetails">Product Details (Fabric / Care / Origin) *</label>
            <textarea id="formProductDetails" name="details" required rows="2" placeholder="e.g. 100% Cotton Wax Print. Machine wash cold. Made in Ghana."><?= e($v('details', 'product_details')) ?></textarea>
            <small class="field-error" data-for="formProductDetails"></small>
          </div>
        </section>

        <section class="admin-card pf-card">
          <h2 class="pf-title">Images <small><?= $isEdit ? 'Leave empty to keep the current image' : 'Main image required' ?></small></h2>
          <div class="form-group-admin">
            <label class="pf-hidden-label">Images</label>
            <div class="admin-images-grid">
              <?php foreach (['main' => ['Primary Display Image', 'product_image', !$isEdit], 'hover' => ['Hover Detail Image (optional)', 'product_hover_image', false]] as $key => [$label, $col, $required]): ?>
                <div class="image-upload-column">
                  <span class="image-upload-label"><?= e($label) ?><?= $required ? ' *' : '' ?></span>
                  <label class="image-upload-zone">
                    <input type="file" name="<?= $key ?>_image" id="<?= $key ?>ImageInput" class="js-image-input" accept="image/jpeg,image/png,image/gif,image/webp" data-required="<?= $required ? '1' : '0' ?>" />
                    <img class="upload-preview<?= !empty($product[$col]) ? ' show' : '' ?>" src="<?= !empty($product[$col]) ? e(product_img($product[$col])) : '' ?>" alt="" />
                    <span class="upload-zone-prompt"><i class="ri-image-add-line"></i> <?= !empty($product[$col]) ? "Change image" : "Choose image (JPG, PNG, GIF or WEBP, max 5 MB)" ?></span>
                  </label>
                  <small class="field-error" data-for="<?= $key ?>ImageInput"></small>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <?php $gallery = $product['gallery'] ?? []; ?>
          <div class="form-group-admin pf-gallery" data-gallery data-max="<?= ProductController::MAX_EXTRA_IMAGES ?>">
            <span class="image-upload-label">More photos <small>Side views, close-ups and so on · up to <?= ProductController::MAX_EXTRA_IMAGES ?></small></span>
            <div class="pf-gallery-grid" data-gallery-grid>
              <?php foreach ($gallery as $img): ?>
                <label class="pf-gallery-item" data-gallery-saved>
                  <img src="<?= e(product_img($img['image_file'])) ?>" alt="" />
                  <input type="checkbox" name="remove_images[]" value="<?= (int) $img['image_id'] ?>" class="pf-gallery-remove" />
                  <span class="pf-gallery-x" title="Remove this photo"><i class="ri-delete-bin-line"></i><span class="pf-gallery-x-text">Remove</span></span>
                  <span class="pf-gallery-undo">Will be removed · click to keep</span>
                </label>
              <?php endforeach; ?>
              <label class="pf-gallery-add" data-gallery-add>
                <input type="file" name="extra_images[]" id="extraImagesInput" multiple accept="image/jpeg,image/png,image/gif,image/webp" />
                <i class="ri-image-add-line"></i>
                <span>Add photos</span>
              </label>
            </div>
            <small class="pf-gallery-note" data-gallery-note></small>
            <small class="field-error" data-for="extraImagesInput"></small>
          </div>
        </section>

        <section class="admin-card pf-card">
          <h2 class="pf-title">Sizes &amp; colours</h2>
          <div class="form-group-admin">
            <label>Sizes &amp; stock * <span class="pf-opt">tick each size you sell, then how many you have</span></label>
            <div class="size-stock-grid" id="sizeStockGrid">
              <?php foreach (ALL_SIZES as $size): $on = in_array($size, $selectedSizes, true); ?>
                <div class="size-stock<?= $on ? ' is-on' : '' ?>">
                  <label class="size-stock-check">
                    <input type="checkbox" name="sizes[]" value="<?= e($size) ?>"<?= $on ? ' checked' : '' ?> />
                    <span><?= e($size) ?></span>
                  </label>
                  <input type="number" class="size-stock-qty" name="size_stock[<?= e($size) ?>]" min="0" step="1" inputmode="numeric"
                         aria-label="Stock for size <?= e($size) ?>" placeholder="0"
                         value="<?= $on ? e((string) ($sizeStock[$size] ?? '0')) : '' ?>"<?= $on ? '' : ' disabled' ?> />
                </div>
              <?php endforeach; ?>
            </div>
            <p class="size-stock-total">In stock: <strong id="sizeStockTotal"><?= (int) array_sum(array_map('intval', array_intersect_key($sizeStock, array_flip($selectedSizes)))) ?></strong> pieces</p>
            <small class="field-error" data-for="sizes"></small>
          </div>
          <div class="form-group-admin">
            <label>Garment Colors * (At least one)</label>
            <div class="colors-editor-wrapper">
              <div class="color-rows" id="colorRows">
                <?php foreach ($colors as $c): ?>
                  <div class="color-row">
                    <input type="hidden" name="color_id[]" value="<?= (int) $c['id'] ?>" />
                    <input type="color" name="color_hex[]" value="<?= e($c['hex']) ?>" aria-label="Colour" />
                    <input type="text" name="color_name[]" maxlength="50" placeholder="Color Name (e.g. Burnt Ochre)" value="<?= e($c['name']) ?>" />
                    <button type="button" class="btn-action delete js-remove-color" title="Remove colour"><i class="ri-close-line"></i></button>
                  </div>
                <?php endforeach; ?>
              </div>
              <button type="button" class="btn btn-secondary btn-sm" id="addColorBtn">Add Color</button>
              <small class="field-error" data-for="colors"></small>
            </div>
            <template id="colorRowTemplate">
              <div class="color-row">
                <input type="hidden" name="color_id[]" value="0" />
                <input type="color" name="color_hex[]" value="#C84B31" aria-label="Colour" />
                <input type="text" name="color_name[]" maxlength="50" placeholder="Color Name (e.g. Burnt Ochre)" />
                <button type="button" class="btn-action delete js-remove-color" title="Remove colour"><i class="ri-close-line"></i></button>
              </div>
            </template>
          </div>
        </section>
      </div>

      <!-- Right: price, stock and where it shows -->
      <aside class="pf-side">
        <section class="admin-card pf-card">
          <h2 class="pf-title">Pricing</h2>
          <div class="pf-pair">
            <div class="form-group-admin">
              <label for="formProductPrice">Price (<?= e(CURRENCY_SYMBOL) ?>) *</label>
              <input type="number" step="0.01" min="0.01" id="formProductPrice" name="price" required placeholder="185.00" value="<?= e($v('price', 'product_price')) ?>" />
              <small class="field-error" data-for="formProductPrice"></small>
            </div>
            <div class="form-group-admin">
              <label for="formProductOriginalPrice">Was (<?= e(CURRENCY_SYMBOL) ?>) <span class="pf-opt">for sales</span></label>
              <input type="number" step="0.01" min="0" id="formProductOriginalPrice" name="old_price" placeholder="e.g. 210.00" value="<?= e($v('old_price', 'product_old_price')) ?>" />
              <small class="field-error" data-for="formProductOriginalPrice"></small>
            </div>
          </div>
          <div class="form-group-admin">
            <label for="formProductBadge">Badge <span class="pf-opt">optional</span></label>
            <input type="text" id="formProductBadge" name="badge" maxlength="30" placeholder="e.g. New, Sale, Best Seller" value="<?= e($v('badge', 'product_badge')) ?>" />
          </div>
          <p class="pf-stock-note"><i class="ri-information-line" aria-hidden="true"></i> Stock is set per size, under Sizes &amp; stock.</p>
        </section>

        <section class="admin-card pf-card">
          <h2 class="pf-title">Organise</h2>
          <div class="form-group-admin">
            <label for="formProductCategory">Category *</label>
            <select id="formProductCategory" name="cat" required>
              <option value="">Select Category</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['cat_id'] ?>"<?= $v('cat', 'product_cat', $presetCat ? (string) $presetCat : '') === (string) $cat['cat_id'] ? ' selected' : '' ?>><?= e($cat['cat_name']) ?></option>
              <?php endforeach; ?>
            </select>
            <small class="field-error" data-for="formProductCategory"></small>
          </div>
          <div class="form-group-admin">
            <label for="formProductGender">Shop section *</label>
            <?php $gender = $v('gender', 'product_gender', 'women'); ?>
            <select id="formProductGender" name="gender" required>
              <option value="women"<?= $gender === 'women' ? ' selected' : '' ?>>Women</option>
              <option value="men"<?= $gender === 'men' ? ' selected' : '' ?>>Men</option>
              <option value="unisex"<?= $gender === 'unisex' ? ' selected' : '' ?>>Unisex (shows under both)</option>
            </select>
          </div>
          <div class="form-group-admin">
            <label for="formProductKeywords">Search keywords</label>
            <input type="text" id="formProductKeywords" name="keywords" maxlength="255" placeholder="e.g. kente, blazer, jacket" value="<?= e($v('keywords', 'product_keywords')) ?>" />
          </div>
        </section>

        <?php
          $allowCustom = $hasOld ? old('allow_custom') === '1' : ($isEdit ? (bool) $product['allow_custom'] : true);
          $customColours = $hasOld
              ? array_map(fn ($c) => ['colour_name' => $c['name'], 'colour_hex' => $c['hex']], $_SESSION['old']['custom_colours'] ?? [])
              : ($isEdit ? StoreListsController::productColourRows((int) $product['product_id']) : []);
        ?>

        <details class="form-group-admin adm-custom pf-card"<?= $allowCustom ? ' open' : '' ?>>
          <summary class="adm-custom-head">
            <span class="adm-custom-title">
              <strong>Custom orders</strong>
              <small data-custom-summary><?= $allowCustom
                  ? ($customColours ? count($customColours) . ' colour' . (count($customColours) === 1 ? '' : 's') . ' customers can ask for' : 'On · no colours added yet')
                  : 'Off' ?></small>
            </span>
            <i class="ri-arrow-down-s-line adm-custom-chevron" aria-hidden="true"></i>
          </summary>

          <div class="adm-custom-body">
            <label class="adm-check">
              <input type="checkbox" name="allow_custom" value="1"<?= $allowCustom ? ' checked' : '' ?> data-custom-toggle />
              <span><strong>Allow custom orders</strong><small>Customers can ask for this piece in another colour or size.</small></span>
            </label>

            <div class="adm-custom-colours" data-custom-colours<?= $allowCustom ? '' : ' hidden' ?>>
              <span class="adm-custom-colours-label">Colours this piece can be made in</span>
              <div class="color-rows" id="customColourRows">
                <?php foreach ($customColours as $c): ?>
                  <div class="color-row">
                    <input type="color" name="custom_colour_hex[]" value="<?= e(strtolower($c['colour_hex'])) ?>" aria-label="Colour" />
                    <input type="text" name="custom_colour_name[]" maxlength="<?= StoreListsController::COLOUR_NAME_MAX ?>" placeholder="Colour name (e.g. Emerald)" value="<?= e($c['colour_name']) ?>" />
                    <button type="button" class="btn-action delete js-remove-custom-colour" title="Remove colour"><i class="ri-close-line"></i></button>
                  </div>
                <?php endforeach; ?>
              </div>
              <button type="button" class="btn btn-secondary btn-sm" id="addCustomColourBtn"><i class="ri-add-line"></i> Add colour</button>
              <small class="adm-custom-colours-note">No colours = customers can only ask for another size or send their measurements. Past custom orders keep the colour that was asked for.</small>
            </div>
            <template id="customColourTemplate">
              <div class="color-row">
                <input type="color" name="custom_colour_hex[]" value="#c84b31" aria-label="Colour" />
                <input type="text" name="custom_colour_name[]" maxlength="<?= StoreListsController::COLOUR_NAME_MAX ?>" placeholder="Colour name (e.g. Emerald)" />
                <button type="button" class="btn-action delete js-remove-custom-colour" title="Remove colour"><i class="ri-close-line"></i></button>
              </div>
            </template>
          </div>
        </details>

      </aside>
    </div>

    <!-- Always visible while scrolling -->
    <div class="pf-savebar">
      <span class="pf-savebar-name"><?= $isEdit ? 'Editing <strong>' . e($product['product_title']) . '</strong>' : 'New product' ?></span>
      <a class="btn btn-secondary" href="<?= $backUrl ?>">Cancel</a>
      <button type="submit" class="btn btn-primary">Save Product</button>
    </div>
  </form>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
