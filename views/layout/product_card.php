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
<div class="product-card fade-in<?= $soldOut ? ' is-sold-out' : '' ?>">
  <div class="product-img-wrapper" style="background-color: #EBEBEB;">
    <form action="<?= url('actions/wishlist_action.php') ?>" method="POST" class="wishlist-heart-form js-wishlist-form">
      <?= csrf_field() ?>
      <input type="hidden" name="product_id" value="<?= $pid ?>" />
      <button type="submit" class="wishlist-heart-btn" title="<?= $inWishlist ? 'Remove from wishlist' : 'Add to wishlist' ?>">
        <i class="<?= $inWishlist ? 'ri-heart-fill' : 'ri-heart-line' ?>"<?= $inWishlist ? ' style="color: var(--accent-terracotta);"' : '' ?>></i>
      </button>
    </form>

    <div class="product-badges">
      <?php if ($soldOut): ?>
        <span class="badge badge-sold-out">Sold out</span>
      <?php elseif ($badge !== ''): ?>
        <span class="badge <?= strtolower($badge) === 'sale' ? 'badge-sale' : 'badge-new' ?>"><?= e($badge) ?></span>
      <?php endif; ?>
    </div>

    <a href="<?= e($detailUrl) ?>" class="product-img-link" aria-label="<?= e($product['product_title']) ?>">
      <img class="product-img main-img" src="<?= e(product_img($product['product_image'])) ?>" alt="<?= e($product['product_title']) ?>" />
      <img class="product-img hover-img" src="<?= e(product_img($product['product_hover_image'] ?: $product['product_image'])) ?>" alt="<?= e($product['product_title']) ?> detail" />
      <?php if ($soldOut): ?><span class="sold-out-veil" aria-hidden="true"><span>Sold out</span></span><?php endif; ?>
    </a>

    <?php if (!$soldOut): ?>
    <div class="quick-add-container">
      <h4 class="quick-add-title">Quick Add</h4>
        <form action="<?= url('actions/add_to_cart_action.php') ?>" method="POST" class="quick-add-sizes">
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= $pid ?>" />
          <input type="hidden" name="color_id" value="<?= (int) $firstColor ?>" />
          <input type="hidden" name="qty" value="1" />
          <?php foreach ($product['sizes'] as $size): ?>
            <?php $sizeOut = isset($product['size_stock']) && (int) ($product['size_stock'][$size] ?? 0) <= 0; ?>
            <button type="submit" name="size" value="<?= e($size) ?>" class="size-btn quick-add-size-btn"<?= $sizeOut ? ' disabled title="Sold out in ' . e($size) . '"' : '' ?>><?= e($size) ?></button>
          <?php endforeach; ?>
        </form>
    </div>
    <?php endif; ?>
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
      <?php if ($soldOut): ?><span class="price-sold-out">Sold out</span><?php endif; ?>
    </div>
    <div class="product-swatches">
      <?php foreach ($product['colors'] as $i => $c): ?>
        <span class="swatch<?= $i === 0 ? ' active' : '' ?>" style="background-color: <?= e($c['color_hex']) ?>;" title="<?= e($c['color_name']) ?>"></span>
      <?php endforeach; ?>
    </div>
  </div>
</div>
