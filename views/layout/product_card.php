<?php
/**
 * One product card. Expects $product (with 'sizes' and 'colors'), and $wishlistIds from header.php.
 * Quick Add sizes and the wishlist heart are small POST forms.
 */
$pid = (int) $product['product_id'];
$detailUrl = url('views/single_product.php?id=' . $pid);
$soldOut = (int) $product['product_stock'] <= 0;
$inWishlist = in_array($pid, $wishlistIds, true);
$firstColor = $product['colors'][0]['color_id'] ?? 0;
$badge = trim((string) $product['product_badge']);
?>
<div class="product-card fade-in">
  <div class="product-img-wrapper" style="background-color: #EBEBEB;">
    <form action="<?= url('actions/wishlist_action.php') ?>" method="POST" class="wishlist-heart-form">
      <?= csrf_field() ?>
      <input type="hidden" name="product_id" value="<?= $pid ?>" />
      <button type="submit" class="wishlist-heart-btn" title="<?= $inWishlist ? 'Remove from wishlist' : 'Add to wishlist' ?>">
        <i class="<?= $inWishlist ? 'ri-heart-fill' : 'ri-heart-line' ?>"<?= $inWishlist ? ' style="color: var(--accent-terracotta);"' : '' ?>></i>
      </button>
    </form>

    <div class="product-badges">
      <?php if ($soldOut): ?>
        <span class="badge badge-sale" style="background-color: var(--text-muted); color: #fff;">SOLD OUT</span>
      <?php elseif ($badge !== ''): ?>
        <span class="badge <?= strtolower($badge) === 'sale' ? 'badge-sale' : 'badge-new' ?>"><?= e($badge) ?></span>
      <?php endif; ?>
    </div>

    <a href="<?= e($detailUrl) ?>" class="product-img-link" aria-label="<?= e($product['product_title']) ?>">
      <img class="product-img main-img" src="<?= e(product_img($product['product_image'])) ?>" alt="<?= e($product['product_title']) ?>" />
      <img class="product-img hover-img" src="<?= e(product_img($product['product_hover_image'] ?: $product['product_image'])) ?>" alt="<?= e($product['product_title']) ?> detail" />
    </a>

    <div class="quick-add-container">
      <h4 class="quick-add-title">Quick Add</h4>
      <?php if ($soldOut): ?>
        <div class="quick-add-sizes">
          <span style="font-size: 0.72rem; color: #fff; opacity: 0.8; padding: 4px 0;">Out of Stock</span>
        </div>
      <?php else: ?>
        <form action="<?= url('actions/add_to_cart_action.php') ?>" method="POST" class="quick-add-sizes">
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= $pid ?>" />
          <input type="hidden" name="color_id" value="<?= (int) $firstColor ?>" />
          <input type="hidden" name="qty" value="1" />
          <?php foreach ($product['sizes'] as $size): ?>
            <button type="submit" name="size" value="<?= e($size) ?>" class="size-btn quick-add-size-btn"><?= e($size) ?></button>
          <?php endforeach; ?>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="product-info">
    <a href="<?= e($detailUrl) ?>" class="product-title"><?= e($product['product_title']) ?></a>
    <div class="product-price-row">
      <?php if ($product['product_old_price'] !== null): ?>
        <span class="price-sale"><?= money($product['product_price']) ?></span>
        <span class="price-old"><?= money($product['product_old_price']) ?></span>
      <?php else: ?>
        <span class="price-regular"><?= money($product['product_price']) ?></span>
      <?php endif; ?>
    </div>
    <div class="product-swatches">
      <?php foreach ($product['colors'] as $i => $c): ?>
        <span class="swatch<?= $i === 0 ? ' active' : '' ?>" style="background-color: <?= e($c['color_hex']) ?>;" title="<?= e($c['color_name']) ?>"></span>
      <?php endforeach; ?>
    </div>
  </div>
</div>
