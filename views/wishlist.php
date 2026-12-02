<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/CartController.php';
require_once APP_ROOT . '/controllers/ProductController.php';

// Wishlist works for guests (saved by IP) and for logged-in customers.
$ids = (new CartController())->getWishlistIds(current_customer_id(), get_ip());
$productCtrl = new ProductController();
$products = [];
foreach ($ids as $id) {
    $p = $productCtrl->getProductById($id);
    if ($p !== null) {
        $products[] = $p;
    }
}

$pageTitle = 'Wishlist | Coloured Yarns and More';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active">
  <div class="container" style="padding-top: 30px; padding-bottom: 10px;">
    <div class="breadcrumb-container">
      <a href="<?= url('index.php') ?>" class="breadcrumb-link">HOME</a>
      <span class="breadcrumb-separator">›</span>
      <span class="breadcrumb-active">WISHLIST</span>
    </div>
    <h1 class="section-title" style="margin-top: 25px; text-align: left;">Your Wishlist</h1>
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
        <i class="ri-heart-line" style="font-size: 3rem; color: var(--text-light); opacity: 0.5; margin-bottom: 20px; display: block;"></i>
        <h3 style="font-family: var(--font-body); font-weight: 500; margin-bottom: 10px;">Your wishlist is empty</h3>
        <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 25px;">Tap the heart on any piece to save it here.</p>
        <a class="btn btn-secondary" href="<?= url('views/all_products.php') ?>">Browse the Shop</a>
      </div>
    <?php endif; ?>
  </main>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
