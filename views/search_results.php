<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/ProductController.php';

$query = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$products = $query === '' ? [] : (new ProductController())->searchProducts($query);

$pageTitle = 'Search: ' . $query . ' | Coloured Yarns and More';
$activeNav = 'shop';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active">
  <div class="container" style="padding-top: 30px; padding-bottom: 10px;">
    <div class="breadcrumb-container">
      <a href="<?= url('index.php') ?>" class="breadcrumb-link">HOME</a>
      <span class="breadcrumb-separator">›</span>
      <span class="breadcrumb-active">SEARCH</span>
    </div>
    <h1 class="section-title" style="margin-top: 25px; text-align: left;">
      <?= $query === '' ? 'Search' : 'Results for "' . e($query) . '"' ?>
    </h1>
    <?php if ($query !== ''): ?>
      <p class="section-subtitle" style="text-align: left;"><?= count($products) ?> <?= count($products) === 1 ? 'piece' : 'pieces' ?> found</p>
    <?php endif; ?>
  </div>

  <main class="container" style="padding-top: 20px; padding-bottom: 80px;">
    <?php if ($products): ?>
      <div class="products-grid">
        <?php foreach ($products as $product): ?>
          <?php require __DIR__ . '/layout/product_card.php'; ?>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="catalog-empty-state" style="text-align: center; padding: 60px 0;">
        <i class="ri-search-line" style="font-size: 3rem; color: var(--text-light); opacity: 0.5; margin-bottom: 20px; display: block;"></i>
        <h3 style="font-family: var(--font-body); font-weight: 500; margin-bottom: 10px;"><?= $query === '' ? 'What are you looking for?' : 'No products found' ?></h3>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 25px;">Try a fabric or style, such as Kente, Ankara, silk or kaftan.</p>
        <a class="btn btn-secondary" href="<?= url('views/all_products.php') ?>">Browse All Products</a>
      </div>
    <?php endif; ?>
  </main>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
