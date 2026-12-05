<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/ProductController.php';

$search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$products = (new ProductController())->getProducts(['search' => $search, 'sort' => 'newest']);

$adminTitle = 'Product Catalog';
$adminTab = 'products';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active">
  <?php require __DIR__ . '/../layout/admin_product_tabs.php'; ?>
  <div class="admin-panel-header">
    <h3 class="visually-hidden">Product Catalog</h3>
    <a class="btn btn-primary btn-sm" href="<?= url('views/admin/product.php') ?>">
      <i class="ri-add-line"></i> Add New Product
    </a>
  </div>

  <form class="admin-control-bar" method="GET" action="<?= url('views/admin/products.php') ?>">
    <div class="search-input-wrapper">
      <i class="ri-search-line"></i>
      <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search products by name or category..." />
    </div>
    <button type="submit" class="btn btn-secondary btn-sm">Search</button>
    <?php if ($search !== ''): ?>
      <a class="btn btn-secondary btn-sm" href="<?= url('views/admin/products.php') ?>">Clear</a>
    <?php endif; ?>
  </form>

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
            <td<?= (int) $p['product_stock'] < LOW_STOCK_LIMIT ? ' style="color: var(--accent-terracotta); font-weight: 600;"' : '' ?>><?= (int) $p['product_stock'] ?></td>
            <td>
              <?php foreach ($p['sizes'] as $s): ?><span class="size-badge"><?= e($s) ?></span><?php endforeach; ?>
            </td>
            <td>
              <?php foreach ($p['colors'] as $c): ?>
                <span class="color-chip"><span class="color-circle" style="background-color: <?= e($c['color_hex']) ?>;"></span><?= e($c['color_name']) ?></span>
              <?php endforeach; ?>
            </td>
            <td>
              <div class="admin-actions">
                <a class="btn-action edit" href="<?= url('views/admin/product.php?edit_id=' . (int) $p['product_id']) ?>" title="Edit Product"><i class="ri-edit-line"></i></a>
                <form action="<?= url('actions/delete_product_action.php') ?>" method="POST" class="inline-form js-confirm" data-confirm="Delete &quot;<?= e($p['product_title']) ?>&quot;? This cannot be undone.">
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
