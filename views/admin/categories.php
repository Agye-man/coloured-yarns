<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/ProductController.php';

$productCtrl = new ProductController();
$categories = $productCtrl->getCategoriesWithCounts();

// Every product, grouped under its category (A-Z inside each)
$byCat = [];
foreach ($productCtrl->getProducts(['sort' => 'alpha-a-z']) as $p) {
    $byCat[(int) $p['product_cat']][] = $p;
}
$totalProducts = array_sum(array_map('count', $byCat));

// Which categories start open: the one in ?open=N (after a save), otherwise all of them while the shop is small.
$openId = int_param($_GET, 'open');
$openAll = !$openId && $totalProducts <= 24;

// Edit mode when ?edit_id=N is present, otherwise the form adds a new category.
$editId = int_param($_GET, 'edit_id');
$editing = $editId ? $productCtrl->getCategoryById($editId) : null;
if ($editId && $editing === null) {
    flash('error', 'Category not found.');
    redirect('views/admin/categories.php');
}
$isEdit = $editing !== null;
$nameValue = isset($_SESSION['old']['cat_name']) ? old('cat_name') : (string) ($editing['cat_name'] ?? '');

$adminActions = '<span class="cat-total">' . count($categories) . ' categor' . (count($categories) === 1 ? 'y' : 'ies')
    . ' · ' . $totalProducts . ' product' . ($totalProducts === 1 ? '' : 's') . '</span>';
$adminTitle = 'Categories';
$adminTab = 'categories';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active">
  <?php require __DIR__ . '/../layout/admin_product_tabs.php'; ?>

  <div class="admin-card cat-form-card<?= $isEdit ? ' is-editing' : '' ?>" id="categoryForm">
    <h4 class="cat-form-title"><?= $isEdit ? 'Rename "' . e($editing['cat_name']) . '"' : 'Add a category' ?></h4>
    <form class="cat-form" action="<?= url($isEdit ? 'actions/update_category_action.php' : 'actions/add_category_action.php') ?>" method="POST" novalidate>
      <?= csrf_field() ?>
      <?php if ($isEdit): ?>
        <input type="hidden" name="cat_id" value="<?= (int) $editing['cat_id'] ?>" />
      <?php endif; ?>
      <div class="form-group-admin cat-form-field">
        <label for="catNameInput">Category name *</label>
        <input type="text" id="catNameInput" name="cat_name" required minlength="2" maxlength="100"
               placeholder="e.g. Head Wraps" value="<?= e($nameValue) ?>"<?= $isEdit ? ' autofocus' : '' ?> />
      </div>
      <div class="cat-form-buttons">
        <button type="submit" class="btn btn-primary btn-sm">
          <i class="<?= $isEdit ? 'ri-save-line' : 'ri-add-line' ?>"></i> <?= $isEdit ? 'Save name' : 'Add category' ?>
        </button>
        <?php if ($isEdit): ?>
          <a class="btn btn-secondary btn-sm" href="<?= url('views/admin/categories.php') ?>">Cancel</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <div class="catx-bar">
    <p>Open a category to see its products. Change a price, stock or category, then press <strong>Save</strong> on that row.</p>
    <?php if ($categories): ?>
      <button type="button" class="catx-toggle-all" id="catxToggleAll"><?= $openAll ? 'Close all' : 'Open all' ?></button>
    <?php endif; ?>
  </div>

  <?php if (!$categories): ?>
    <p class="placeholder-text catx-none">No categories yet. Add the first one above.</p>
  <?php endif; ?>

  <div class="catx-list">
    <?php foreach ($categories as $cat):
        $catId = (int) $cat['cat_id'];
        $items = $byCat[$catId] ?? [];
        $count = count($items);
        $low = count(array_filter($items, fn ($p) => (int) $p['product_stock'] < LOW_STOCK_LIMIT));
        $isAccessories = $catId === ACCESSORIES_CAT_ID;
        $canDelete = $count === 0 && !$isAccessories;
        $isThisEdit = $isEdit && $catId === (int) $editing['cat_id'];
        $isOpen = $openAll || $openId === $catId || $isThisEdit;
    ?>
      <details class="catx<?= $isThisEdit ? ' is-editing' : '' ?>" id="cat-<?= $catId ?>"<?= $isOpen ? ' open' : '' ?>>
        <summary class="catx-head">
          <i class="ri-arrow-right-s-line catx-caret" aria-hidden="true"></i>
          <span class="catx-title">
            <span class="catx-name"><?= e($cat['cat_name']) ?></span>
            <?php if ($isAccessories): ?><span class="cat-tag" title="Shown as the Accessories tab in the shop">Shop tab</span><?php endif; ?>
          </span>
          <span class="catx-meta">
            <?= $count ?> product<?= $count === 1 ? '' : 's' ?>
            <?php if ($low): ?><span class="catx-low"><?= $low ?> low on stock</span><?php endif; ?>
          </span>
          <span class="catx-thumbs" aria-hidden="true">
            <?php foreach (array_slice($items, 0, 4) as $p): ?>
              <img src="<?= e(product_img($p['product_image'])) ?>" alt="" loading="lazy" />
            <?php endforeach; ?>
            <?php if ($count > 4): ?><span>+<?= $count - 4 ?></span><?php endif; ?>
          </span>
          <span class="admin-actions catx-head-actions">
            <a class="btn-action edit" href="<?= url('views/admin/categories.php?edit_id=' . $catId) ?>#categoryForm" title="Rename category"><i class="ri-edit-line"></i></a>
            <?php if ($canDelete): ?>
              <form action="<?= url('actions/delete_category_action.php') ?>" method="POST" class="inline-form js-confirm" data-confirm-ok="Delete" data-confirm="Delete the category &quot;<?= e($cat['cat_name']) ?>&quot;?">
                <?= csrf_field() ?>
                <input type="hidden" name="cat_id" value="<?= $catId ?>" />
                <button type="submit" class="btn-action delete" title="Delete category"><i class="ri-delete-bin-line"></i></button>
              </form>
            <?php else: ?>
              <span class="btn-action is-disabled" title="<?= e($isAccessories ? 'Used by the shop\'s Accessories tab, so it can\'t be deleted' : 'Move its products to another category before deleting') ?>"><i class="ri-delete-bin-line"></i></span>
            <?php endif; ?>
          </span>
        </summary>

        <div class="catx-body">
          <?php if (!$items): ?>
            <p class="catx-empty">No products in this category yet.</p>
          <?php else: ?>
            <div class="catx-row catx-row--head" aria-hidden="true">
              <span>Product</span><span>Price</span><span>Was</span><span>Stock</span><span>Category</span><span></span>
            </div>
            <?php foreach ($items as $p):
                $pid = (int) $p['product_id'];
                $isLow = (int) $p['product_stock'] < LOW_STOCK_LIMIT;
            ?>
              <form class="catx-row js-quick-product" id="product-<?= $pid ?>" action="<?= url('actions/quick_update_product_action.php') ?>" method="POST" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= $pid ?>" />
                <div class="catx-prod">
                  <img src="<?= e(product_img($p['product_image'])) ?>" alt="" loading="lazy" />
                  <div>
                    <a class="catx-prod-name" href="<?= url('views/single_product.php?id=' . $pid) ?>" target="_blank" rel="noopener" title="See it in the shop"><?= e($p['product_title']) ?></a>
                    <span class="catx-prod-meta">
                      <?php if ($p['product_badge']): ?><span class="catx-badge"><?= e($p['product_badge']) ?></span><?php endif; ?>
                      <?= e(implode(', ', $p['sizes'])) ?><?= $p['colors'] ? ' · ' . count($p['colors']) . ' colour' . (count($p['colors']) === 1 ? '' : 's') : '' ?>
                    </span>
                  </div>
                </div>
                <label class="catx-field">
                  <span>Price</span>
                  <input type="number" name="price" min="0.01" step="0.01" inputmode="decimal" required value="<?= e(number_format((float) $p['product_price'], 2, '.', '')) ?>" />
                </label>
                <label class="catx-field">
                  <span>Was</span>
                  <input type="number" name="old_price" min="0" step="0.01" inputmode="decimal" placeholder="None" title="The old price, shown crossed out. Leave empty when not on sale." value="<?= $p['product_old_price'] !== null ? e(number_format((float) $p['product_old_price'], 2, '.', '')) : '' ?>" />
                </label>
                <?php if (count($p['sizes']) === 1): ?>
                  <label class="catx-field<?= $isLow ? ' is-low' : '' ?>">
                    <span>Stock</span>
                    <input type="number" name="stock" min="0" step="1" inputmode="numeric" required value="<?= (int) $p['product_stock'] ?>" />
                  </label>
                <?php else: ?>
                  <?php $perSize = implode(' · ', array_map(fn ($s) => $s . ' ' . (int) ($p['size_stock'][$s] ?? 0), $p['sizes'])); ?>
                  <div class="catx-field catx-field--sizes<?= $isLow ? ' is-low' : '' ?>" title="Stock per size: <?= e($perSize) ?>. Change it in the full edit.">
                    <span>Stock</span>
                    <a class="catx-stock-total" href="<?= url('views/admin/product.php?edit_id=' . $pid . '&from=categories') ?>"><?= (int) $p['product_stock'] ?> <small>by size</small></a>
                  </div>
                <?php endif; ?>
                <label class="catx-field catx-field--cat">
                  <span>Category</span>
                  <select name="cat">
                    <?php foreach ($categories as $opt): ?>
                      <option value="<?= (int) $opt['cat_id'] ?>"<?= (int) $opt['cat_id'] === $catId ? ' selected' : '' ?>><?= e($opt['cat_name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <div class="catx-row-actions">
                  <button type="submit" class="catx-save">Save</button>
                  <a class="btn-action edit" href="<?= url('views/admin/product.php?edit_id=' . $pid . '&from=categories') ?>" title="Edit all details (photos, sizes, colours, description)"><i class="ri-edit-line"></i></a>
                </div>
              </form>
            <?php endforeach; ?>
          <?php endif; ?>

          <div class="catx-foot">
            <a class="btn btn-secondary btn-sm" href="<?= url('views/admin/product.php?cat=' . $catId . '&from=categories') ?>"><i class="ri-add-line"></i> Add a product to <?= e($cat['cat_name']) ?></a>
            <?php if ($count): ?>
              <a class="catx-shop-link" href="<?= url('views/all_products.php?type[]=' . $catId) ?>" target="_blank" rel="noopener">See in the shop <i class="ri-external-link-line"></i></a>
            <?php endif; ?>
          </div>
        </div>
      </details>
    <?php endforeach; ?>
  </div>
  <p class="cat-note">A category can only be deleted once it has no products. To move a product, pick its new category on its row and press Save.</p>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
