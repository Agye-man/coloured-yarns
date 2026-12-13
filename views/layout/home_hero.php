<?php
/** Home hero: real garments standing on the shop's name, on linen. Uses $heroPieces, from views/home.php. */
?>
  <section class="hm-hero">
    <div class="container hm-hero-inner">
      <span class="hm-kicker">Handmade in Accra</span>
      <div class="hm-stage">
        <?php if ($heroPieces): ?>
          <div class="hm-garments" aria-hidden="true">
            <?php foreach ($heroPieces as $i => $p): ?>
              <a class="hm-garment hm-garment--<?= $i + 1 ?>" href="<?= url('views/single_product.php?id=' . (int) $p['product_id']) ?>" tabindex="-1">
                <img src="<?= e(product_img($p['product_image'])) ?>" alt="" <?= $i < 3 ? 'fetchpriority="high"' : 'loading="lazy"' ?> />
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <h1 class="hm-wordmark">Coloured Yarns<span class="visually-hidden"> and More: handmade African fashion and accessories</span></h1>
      </div>
      <div class="hm-hero-foot">
        <p class="hm-lead">Tie-dye, batik and Krobo beads, made by hand and made to wear every day. Not quite your size or colour? We'll make it for you.</p>
        <div class="hm-actions">
          <a href="<?= url('views/all_products.php') ?>" class="btn btn-primary">Shop all pieces</a>
          <a href="<?= url('views/gift_box.php') ?>" class="btn btn-secondary">Build a gift box</a>
        </div>
      </div>
    </div>
  </section>
