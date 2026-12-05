<?php
/**
 * Know Your Fabric (F10): the story, meaning and care of each cloth we use.
 * Content lives in data/fabrics.php.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/ProductController.php';

$fabrics = require APP_ROOT . '/data/fabrics.php';
$productCtrl = new ProductController();

// Up to three shop pieces for each fabric, found with the shop search.
foreach ($fabrics as &$f) {
    $f['pieces'] = $f['search'] ? array_slice($productCtrl->searchProducts($f['search']), 0, 3) : [];
}
unset($f);

$pageTitle = 'Know Your Fabric | Coloured Yarns and More';
$activeNav = 'fabrics';
$pageCss = ['css/fabrics.css'];
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active kf">
  <header class="kf-hero">
    <span class="kf-kicker">Know Your Fabric</span>
    <h1 class="kf-title">Every cloth tells a story</h1>
    <p class="kf-lead">Before it is a dress or a jacket, it is a cloth with a home, a maker and a meaning. Here is what our fabrics are, where they come from, and how to keep them beautiful.</p>
    <nav class="kf-index" aria-label="Fabrics on this page">
      <?php foreach ($fabrics as $f): ?>
        <a href="#<?= e($f['slug']) ?>"><span class="kf-index-dot kf-swatch--<?= e($f['swatch']) ?>" aria-hidden="true"></span><?= e($f['name']) ?></a>
      <?php endforeach; ?>
    </nav>
  </header>

  <?php foreach ($fabrics as $i => $f): ?>
    <article class="kf-fabric<?= $i % 2 ? ' is-flipped' : '' ?>" id="<?= e($f['slug']) ?>">
      <figure class="kf-media">
        <?php if ($f['image']): ?>
          <img src="<?= e(url('images/' . $f['image'])) ?>" alt="<?= e($f['name']) ?>" loading="lazy" style="object-position: <?= e($f['focus']) ?>;" />
        <?php else: ?>
          <div class="kf-swatch kf-swatch--<?= e($f['swatch']) ?>" role="img" aria-label="<?= e($f['name']) ?> pattern"></div>
        <?php endif; ?>
        <figcaption class="kf-technique"><?= e($f['technique']) ?></figcaption>
      </figure>

      <div class="kf-body">
        <span class="kf-num"><?= sprintf('%02d', $i + 1) ?></span>
        <h2 class="kf-name"><?= e($f['name']) ?></h2>
        <?php if ($f['also']): ?><p class="kf-also">Also called <?= e($f['also']) ?></p><?php endif; ?>
        <p class="kf-origin"><i class="ri-map-pin-line" aria-hidden="true"></i> <?= e($f['origin']) ?></p>
        <p class="kf-intro"><?= e($f['intro']) ?></p>
        <p class="kf-story"><?= e($f['story']) ?></p>

        <?php if ($f['meanings']): ?>
          <div class="kf-meanings">
            <h3>What it means</h3>
            <ul>
              <?php foreach ($f['meanings'] as $m): ?>
                <li>
                  <?php if (!empty($m[2])): ?><span class="kf-dot" style="background: <?= e($m[2]) ?>;" aria-hidden="true"></span><?php endif; ?>
                  <strong><?= e($m[0]) ?></strong> <span><?= e($m[1]) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <dl class="kf-facts">
          <div><dt><i class="ri-hand-heart-line" aria-hidden="true"></i> How it feels</dt><dd><?= e($f['feel']) ?></dd></div>
          <div><dt><i class="ri-drop-line" aria-hidden="true"></i> Caring for it</dt><dd><?= e($f['care']) ?></dd></div>
        </dl>

        <?php if ($f['pieces']): ?>
          <div class="kf-pieces">
            <div class="kf-pieces-thumbs">
              <?php foreach ($f['pieces'] as $p): ?>
                <a href="<?= url('views/single_product.php?id=' . (int) $p['product_id']) ?>" title="<?= e($p['product_title']) ?>">
                  <img src="<?= e(product_img($p['product_image'])) ?>" alt="<?= e($p['product_title']) ?>" loading="lazy" />
                </a>
              <?php endforeach; ?>
            </div>
            <a class="kf-link" href="<?= url('views/search_results.php?q=' . urlencode($f['search'])) ?>">Shop <?= e($f['name']) ?> pieces <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
          </div>
        <?php else: ?>
          <a class="kf-link" href="<?= url('views/all_products.php') ?>">Want a piece in <?= e($f['name']) ?>? Customise any piece <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>

  <section class="kf-cta">
    <span class="kf-kicker">Made for you</span>
    <h2>Found the cloth you love?</h2>
    <p>Open any piece in the shop and choose <strong>Customise this piece</strong> to have it made in another fabric, colour or size.</p>
    <a class="btn btn-primary" href="<?= url('views/all_products.php') ?>">Browse the shop</a>
  </section>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
