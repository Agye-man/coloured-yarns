<?php
/** Small product card for the recommendation rows. Expects $rp (a product with colours attached). */
?>
<?php $rpSoldOut = (int) $rp['product_stock'] <= 0; ?>
<a class="product-card<?= $rpSoldOut ? ' is-sold-out' : '' ?>" href="<?= url('views/single_product.php?id=' . (int) $rp['product_id']) ?>">
  <div class="product-img-wrapper" style="background-color: #EBEBEB; aspect-ratio: 3/4; position: relative;">
    <img class="product-img main-img" src="<?= e(product_img($rp['product_image'])) ?>" alt="<?= e($rp['product_title']) ?>" />
    <img class="product-img hover-img" src="<?= e(product_img($rp['product_hover_image'] ?: $rp['product_image'])) ?>" alt="<?= e($rp['product_title']) ?> detail" />
    <?php if ($rpSoldOut): ?><span class="sold-out-veil" aria-hidden="true"><span>Sold out</span></span><?php endif; ?>
  </div>
  <div class="product-info" style="padding-top: 15px; text-align: left;">
    <span class="product-title" style="font-size: 0.78rem; font-weight: 600; letter-spacing: 0.05em; text-transform: uppercase;"><?= e($rp['product_title']) ?></span>
    <div class="product-price-row" style="margin-top: 4px; font-size: 0.75rem; font-weight: 500; color: var(--text-muted);">
      <?php if ($rp['product_old_price'] !== null): ?>
        <span class="price-sale"><?= money($rp['product_price']) ?></span>
        <span class="price-old" style="text-decoration: line-through; color: var(--text-light); font-size: 0.85rem; margin-left: 8px;"><?= money($rp['product_old_price']) ?></span>
      <?php else: ?>
        <span class="price-regular"><?= money($rp['product_price']) ?></span>
      <?php endif; ?>
      <?php if ($rpSoldOut): ?><span class="price-sold-out">Sold out</span><?php endif; ?>
    </div>
    <div class="rp-swatches">
      <?php foreach ($rp['colors'] as $i => $c): ?>
        <span class="rp-swatch<?= $i === 0 ? ' active' : '' ?>" style="background-color: <?= e($c['color_hex']) ?>;" title="<?= e($c['color_name']) ?>"></span>
      <?php endforeach; ?>
    </div>
  </div>
</a>
