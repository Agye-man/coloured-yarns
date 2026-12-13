<?php
/** "All Products | Stock | Categories | Collections" tabs, shown on phones only (the sidebar sub-menu covers desktop). Uses $adminTab. */
?>
<nav class="admin-subtabs" aria-label="Products sections">
  <a class="<?= $adminTab === 'products' ? 'active' : '' ?>" href="<?= url('views/admin/products.php') ?>">All Products</a>
  <a class="<?= $adminTab === 'stock' ? 'active' : '' ?>" href="<?= url('views/admin/stock.php') ?>">Stock</a>
  <a class="<?= $adminTab === 'categories' ? 'active' : '' ?>" href="<?= url('views/admin/categories.php') ?>">Categories</a>
  <a class="<?= $adminTab === 'collections' ? 'active' : '' ?>" href="<?= url('views/admin/collections.php') ?>">Collections</a>
</nav>
