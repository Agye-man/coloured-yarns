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
$colors = $hasOld ? ($_SESSION['old']['colors'] ?? []) : array_map(
    fn ($c) => ['id' => (int) $c['color_id'], 'name' => $c['color_name'], 'hex' => $c['color_hex']],
    $product['colors'] ?? []
);
if (!$colors) {
    $colors = [['id' => 0, 'name' => '', 'hex' => '#C84B31']];
}

$adminActions = '<a class="btn btn-secondary btn-sm" href="' . $backUrl . '"><i class="ri-arrow-left-line"></i> Back to ' . ($fromCats ? 'Categories' : 'Products') . '</a>';
$adminTitle = $isEdit ? 'Edit Product' : 'Add New Product';
$adminTab = 'products';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active">

  <div class="admin-card admin-form-card">
    <form id="adminProductForm" action="<?= url($isEdit ? 'actions/update_product_action.php' : 'actions/add_product_action.php') ?>" method="POST" enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?>
      <?php if ($fromCats): ?>
        <input type="hidden" name="from" value="categories" />
      <?php endif; ?>
      <?php if ($isEdit): ?>
        <input type="hidden" name="product_id" value="<?= (int) $product['product_id'] ?>" />
      <?php endif; ?>

      <div class="form-grid">
        <div class="form-group-admin">
          <label for="formProductName">Product Name *</label>
          <input type="text" id="formProductName" name="title" required maxlength="200" placeholder="e.g. Linen Collarless Kaftan" value="<?= e($v('title', 'product_title')) ?>" />
          <small class="field-error" data-for="formProductName"></small>
        </div>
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
      </div>

      <div class="form-grid">
        <div class="form-group-admin">
          <label for="formProductPrice">Price (<?= e(CURRENCY_SYMBOL) ?>) *</label>
          <input type="number" step="0.01" min="0.01" id="formProductPrice" name="price" required placeholder="185.00" value="<?= e($v('price', 'product_price')) ?>" />
          <small class="field-error" data-for="formProductPrice"></small>
        </div>
        <div class="form-group-admin">
          <label for="formProductOriginalPrice">Original Price (<?= e(CURRENCY_SYMBOL) ?>) (Optional, for sales)</label>
          <input type="number" step="0.01" min="0" id="formProductOriginalPrice" name="old_price" placeholder="e.g. 210.00" value="<?= e($v('old_price', 'product_old_price')) ?>" />
          <small class="field-error" data-for="formProductOriginalPrice"></small>
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group-admin">
          <label for="formProductStock">Available Stock *</label>
          <input type="number" min="0" step="1" id="formProductStock" name="stock" required placeholder="e.g. 10" value="<?= e($v('stock', 'product_stock')) ?>" />
          <small class="field-error" data-for="formProductStock"></small>
        </div>
        <div class="form-group-admin">
          <label for="formProductBadge">Promo Badge (Optional)</label>
          <input type="text" id="formProductBadge" name="badge" maxlength="30" placeholder="e.g. New, Sale, Best Seller" value="<?= e($v('badge', 'product_badge')) ?>" />
        </div>
      </div>

      <div class="form-grid">
        <div class="form-group-admin">
          <label for="formProductGender">Shop Section *</label>
          <?php $gender = $v('gender', 'product_gender', 'women'); ?>
          <select id="formProductGender" name="gender" required>
            <option value="women"<?= $gender === 'women' ? ' selected' : '' ?>>Women</option>
            <option value="men"<?= $gender === 'men' ? ' selected' : '' ?>>Men</option>
            <option value="unisex"<?= $gender === 'unisex' ? ' selected' : '' ?>>Unisex (shows under both)</option>
          </select>
        </div>
        <div class="form-group-admin">
          <label for="formProductKeywords">Search Keywords</label>
          <input type="text" id="formProductKeywords" name="keywords" maxlength="255" placeholder="e.g. kente, blazer, jacket" value="<?= e($v('keywords', 'product_keywords')) ?>" />
        </div>
      </div>

      <?php $allowCustom = $hasOld ? old('allow_custom') === '1' : ($isEdit ? (bool) $product['allow_custom'] : true); ?>
      <div class="form-group-admin">
        <label class="adm-check">
          <input type="checkbox" name="allow_custom" value="1"<?= $allowCustom ? ' checked' : '' ?> />
          <span><strong>Custom orders</strong><small>Customers can ask for this piece in another fabric, colour or size.</small></span>
        </label>
      </div>

      <div class="form-group-admin">
        <label>Available Sizes * (Select at least one)</label>
        <div class="sizes-checkbox-grid">
          <?php foreach (ALL_SIZES as $size): ?>
            <label class="checkbox-container">
              <input type="checkbox" name="sizes[]" value="<?= e($size) ?>"<?= in_array($size, $selectedSizes, true) ? ' checked' : '' ?> />
              <span class="checkbox-label"><?= e($size) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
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

      <div class="form-group-admin">
        <label>Garment Images <?= $isEdit ? '(leave empty to keep the current image)' : '*' ?></label>
        <div class="admin-images-grid">
          <?php foreach (['main' => ['Primary Display Image', 'product_image', !$isEdit], 'hover' => ['Hover Detail Image (optional)', 'product_hover_image', false]] as $key => [$label, $col, $required]): ?>
            <div class="image-upload-column">
              <span class="image-upload-label"><?= e($label) ?><?= $required ? ' *' : '' ?></span>
              <label class="image-upload-zone">
                <input type="file" name="<?= $key ?>_image" id="<?= $key ?>ImageInput" class="js-image-input" accept="image/jpeg,image/png,image/gif,image/webp" data-required="<?= $required ? '1' : '0' ?>" />
                <img class="upload-preview<?= !empty($product[$col]) ? ' show' : '' ?>" src="<?= !empty($product[$col]) ? e(product_img($product[$col])) : '' ?>" alt="" />
                <span class="upload-zone-prompt"><i class="ri-image-add-line"></i> Choose image (JPG, PNG, GIF or WEBP, max 5 MB)</span>
              </label>
              <small class="field-error" data-for="<?= $key ?>ImageInput"></small>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="form-modal-footer">
        <a class="btn btn-secondary" href="<?= $backUrl ?>">Cancel</a>
        <button type="submit" class="btn btn-primary">Save Product</button>
      </div>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
