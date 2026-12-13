<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/ProductController.php';

$productCtrl = new ProductController();
$categories = $productCtrl->getAllCategories();

// Filter by category and sort (both from the control bar; unknown values fall back to the defaults).
$sorts = [
    'newest'         => 'Newest first',
    'oldest'         => 'Oldest first',
    'category'       => 'Category (A to Z)',
    'alpha-a-z'      => 'Name (A to Z)',
    'price-low-high' => 'Price: low to high',
    'price-high-low' => 'Price: high to low',
    'stock-low'      => 'Stock: lowest first',
];
$search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$sort = array_key_exists($_GET['sort'] ?? '', $sorts) ? $_GET['sort'] : 'newest';
$catId = (int) ($_GET['cat'] ?? 0);
if (!in_array($catId, array_map('intval', array_column($categories, 'cat_id')), true)) {
    $catId = 0;
}
$products = $productCtrl->getProducts(['search' => $search, 'sort' => $sort, 'cat_ids' => $catId ? [$catId] : []]);
$filtered = $search !== '' || $catId > 0 || $sort !== 'newest';

$adminActions = '<a class="btn btn-primary btn-sm" href="' . url('views/admin/product.php') . '"><i class="ri-add-line"></i> Add New Product</a>';
$adminTitle = 'Product Catalog';
$adminTab = 'products';
/** "XS–XL" for a run of sizes, "O/S" for one size, "-" for none: keeps the table to one line a row. */
function admin_size_range(array $sizes): string
{
    $sizes = array_values($sizes);
    if (!$sizes) return '-';
    return count($sizes) === 1 ? (string) $sizes[0] : $sizes[0] . '–' . $sizes[count($sizes) - 1];
}

require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active">
  <?php require __DIR__ . '/../layout/admin_product_tabs.php'; ?>

  <form class="admin-control-bar prod-bar" id="prodFilterForm" method="GET" action="<?= url('views/admin/products.php') ?>">
    <div class="search-input-wrapper">
      <i class="ri-search-line"></i>
      <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search products by name or category..." aria-label="Search products" />
    </div>
    <div class="prod-bar-selects">
      <label class="admin-select">
        <span class="visually-hidden">Category</span>
        <select name="cat" class="js-auto-submit" aria-label="Show category">
          <option value="0">All categories</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['cat_id'] ?>"<?= $catId === (int) $c['cat_id'] ? ' selected' : '' ?>><?= e($c['cat_name']) ?></option>
          <?php endforeach; ?>
        </select>
        <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
      </label>
      <label class="admin-select">
        <span class="visually-hidden">Sort by</span>
        <select name="sort" class="js-auto-submit" aria-label="Sort by">
          <?php foreach ($sorts as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= $sort === $key ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
      </label>
    </div>
    <button type="submit" class="btn btn-secondary btn-sm">Search</button>
    <?php if ($filtered): ?>
      <a class="btn btn-secondary btn-sm" href="<?= url('views/admin/products.php') ?>">Clear</a>
    <?php endif; ?>
  </form>
  <p class="prod-count"><?= count($products) ?> <?= count($products) === 1 ? 'product' : 'products' ?><?= $catId ? ' in ' . e((string) current(array_filter($categories, fn ($c) => (int) $c['cat_id'] === $catId))['cat_name']) : '' ?></p>

  <div class="admin-table-wrapper">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Sizes</th><th>Colors</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$products): ?>
          <tr><td colspan="8" style="text-align: center;" class="placeholder-text">No products found.</td></tr>
        <?php endif; ?>
        <?php foreach ($products as $p): ?>
          <tr>
            <td><img class="admin-table-thumb" src="<?= e(product_img($p['product_image'])) ?>" alt="<?= e($p['product_title']) ?>" /></td>
            <td style="font-weight: 600;"><?= e($p['product_title']) ?></td>
            <td><?= e($p['cat_name']) ?></td>
            <td style="font-weight: 600;"><?= money($p['product_price']) ?></td>
            <?php
              $perSize = array_map(fn ($s) => $s . ': ' . (int) ($p['size_stock'][$s] ?? 0), $p['sizes']);
              $sizeLow = (bool) array_filter($p['sizes'], fn ($s) => (int) ($p['size_stock'][$s] ?? 0) < LOW_STOCK_LIMIT);
            ?>
            <td<?= $sizeLow ? ' style="color: var(--accent-terracotta); font-weight: 600;"' : '' ?> title="<?= e(implode(' · ', $perSize)) ?>"><?= (int) $p['product_stock'] ?></td>
            <td class="pl-sizes"><?= e(admin_size_range($p['sizes'])) ?></td>
            <td class="pl-colours">
              <?php foreach ($p['colors'] as $c): ?>
                <span class="pl-dot" style="background-color: <?= e($c['color_hex']) ?>;" title="<?= e($c['color_name']) ?>"></span>
              <?php endforeach; ?>
              <?php if (count($p['colors']) === 1): ?><span class="pl-colour-name"><?= e($p['colors'][0]['color_name']) ?></span><?php endif; ?>
            </td>
            <td>
              <div class="admin-actions">
                <a class="btn-action edit" href="<?= url('views/admin/product.php?edit_id=' . (int) $p['product_id']) ?>" title="Edit Product"><i class="ri-edit-line"></i></a>
                <form action="<?= url('actions/delete_product_action.php') ?>" method="POST" class="inline-form js-confirm" data-confirm-ok="Delete" data-confirm="Delete &quot;<?= e($p['product_title']) ?>&quot;? This cannot be undone.">
                  <?= csrf_field() ?>
                  <input type="hidden" name="product_id" value="<?= (int) $p['product_id'] ?>" />
                  <button type="submit" class="btn-action delete" title="Delete Product"><i class="ri-delete-bin-line"></i></button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
