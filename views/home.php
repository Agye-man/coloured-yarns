<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/ProductController.php';
require_once APP_ROOT . '/controllers/CollectionController.php';

$pageTitle = 'Coloured Yarns and More | Handmade African Fashion & Accessories';
$activeNav = 'home';
$pageCss = ['css/home.css'];

$productCtrl = new ProductController();
$newest = array_values(array_filter($productCtrl->getProducts(['sort' => 'newest']), fn ($p) => (int) $p['product_stock'] > 0));

// Hero: a row of real garments (their photos are on white, so they read as cut-outs), one per clothing
// category where possible, newest first. Accessories are left out: a purse next to a maxi dress looks tiny.
$heroPieces = [];
$seenCats = [];
foreach ($newest as $p) {
    if ((int) $p['product_cat'] === ACCESSORIES_CAT_ID || isset($seenCats[$p['product_cat']])) {
        continue;
    }
    $heroPieces[] = $p;
    $seenCats[$p['product_cat']] = true;
    if (count($heroPieces) === 5) {
        break;
    }
}
foreach ($newest as $p) {   // fewer than five categories: fill up with other clothing
    if (count($heroPieces) >= 5) break;
    if ((int) $p['product_cat'] !== ACCESSORIES_CAT_ID && !in_array($p, $heroPieces, true)) {
        $heroPieces[] = $p;
    }
}

// The New in carousel: the pieces marked New (like the New In page), newest first. If only a few are
// marked, the newest other pieces fill the row up to four.
$newIn = array_values(array_filter($newest, fn ($p) => $p['product_badge'] === 'New'));
foreach ($newest as $p) {
    if (count($newIn) >= 4) break;
    if ($p['product_badge'] !== 'New') $newIn[] = $p;
}
$newIn = array_slice($newIn, 0, 12);
$collections = (new CollectionController())->forShop();   // every one, in the ring carousel

require __DIR__ . '/layout/header.php';
?>
<div class="page-container active" id="homePage">

  <?php require __DIR__ . '/layout/home_hero.php'; ?>

  <?php if ($festive['banner']): ?>
    <section class="xmas-edit">
      <div class="container xmas-edit-inner">
        <div class="xmas-edit-text">
          <span class="xmas-edit-kicker"><i class="ri-sparkling-2-line" aria-hidden="true"></i> The Christmas Edit</span>
          <h2 class="xmas-edit-title">Give something handmade this Christmas</h2>
          <p class="xmas-edit-lead">Fill a gift box with pieces they'll love, add a note in your own words, and we'll wrap it for free. Want it in their size or favourite colour? We can make it for them.</p>
          <div class="xmas-edit-cta">
            <a href="<?= url('views/gift_box.php') ?>" class="btn xmas-btn-gold">Build a gift box</a>
            <a href="<?= url('views/all_products.php') ?>" class="xmas-edit-link">Shop all pieces <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
          </div>
          <ul class="xmas-edit-points">
            <li><i class="ri-gift-2-line" aria-hidden="true"></i> Free gift wrapping</li>
            <li><i class="ri-quill-pen-line" aria-hidden="true"></i> Your note, inside the box</li>
            <li><i class="ri-scissors-cut-line" aria-hidden="true"></i> Made to their size</li>
          </ul>
        </div>
        <a class="xmas-edit-photo" href="<?= url('views/gift_box.php') ?>" tabindex="-1" aria-hidden="true">
          <img src="<?= url('images/giftbox/box_closed.jpg') ?>" alt="" loading="lazy" />
          <span class="xmas-tag">Wrapped<br>with love</span>
        </a>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($newIn): ?>
    <section class="section-padding container hm-new" data-carousel>
      <div class="hm-section-head">
        <h2 class="section-title" id="newInTitle">New in</h2>
        <div class="hm-head-right">
          <a class="hm-more" href="<?= url('views/all_products.php') ?>">Shop all <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
          <div class="hm-arrows">
            <button type="button" class="hm-arrow" data-carousel-prev aria-label="Previous pieces"><i class="ri-arrow-left-line" aria-hidden="true"></i></button>
            <button type="button" class="hm-arrow" data-carousel-next aria-label="More pieces"><i class="ri-arrow-right-line" aria-hidden="true"></i></button>
          </div>
        </div>
      </div>
      <div class="hm-track" data-carousel-track tabindex="0" role="region" aria-labelledby="newInTitle">
        <?php foreach ($newIn as $product): ?>
          <div class="hm-slide">
            <?php require __DIR__ . '/layout/product_card.php'; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if ($collections): ?>
    <section class="section-padding hm-collections">
      <div class="container">
        <div class="hm-section-head">
          <h2 class="section-title">The Collections</h2>
          <a class="hm-more" href="<?= url('views/collections.php') ?>">All collections <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
        </div>
      </div>

      <!--
        A ring of collections: the one in the middle pops out, its neighbours peek in at the sides.
        Swipe, drag, the arrows, the arrow keys or the dots turn it; after the last comes the first.
        Without JavaScript the cards are a row that scrolls sideways.
      -->
      <div class="hm-ring" data-ring aria-roledescription="carousel" aria-label="Collections">
        <div class="hm-ring-track">
          <?php foreach ($collections as $i => $c): $cover = CollectionController::coverUrl($c); $count = count($c['products']); ?>
            <a class="hm-col hm-ring-slide" href="<?= e(CollectionController::url($c['slug'])) ?>"
               aria-roledescription="slide" aria-label="<?= e($c['name']) ?>, <?= $i + 1 ?> of <?= count($collections) ?>">
              <div class="hm-col-pic<?= $cover !== '' ? ' has-cover' : '' ?>">
                <?php if ($cover !== ''): ?>
                  <img src="<?= e($cover) ?>" alt="" draggable="false" loading="lazy" />
                <?php else: ?>
                  <?php foreach (array_slice($c['products'], 0, 3) as $p): ?>
                    <img src="<?= e(product_img($p['product_image'])) ?>" alt="" draggable="false" loading="lazy" />
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
              <h3 class="hm-col-name"><?= e($c['name']) ?></h3>
              <?php if ($c['tagline']): ?><p class="hm-col-tagline"><?= e($c['tagline']) ?></p><?php endif; ?>
              <span class="hm-col-count"><?= $count ?> <?= $count === 1 ? 'piece' : 'pieces' ?> <i class="ri-arrow-right-line" aria-hidden="true"></i></span>
            </a>
          <?php endforeach; ?>
        </div>
        <?php if (count($collections) > 1): ?>
          <button type="button" class="hm-ring-arrow is-prev" data-ring-step="-1" aria-label="Previous collection"><i class="ri-arrow-left-line"></i></button>
          <button type="button" class="hm-ring-arrow is-next" data-ring-step="1" aria-label="Next collection"><i class="ri-arrow-right-line"></i></button>
          <div class="hm-ring-dots" role="group" aria-label="Choose a collection">
            <?php foreach ($collections as $i => $c): ?>
              <button type="button" class="hm-ring-dot" data-ring-go="<?= $i ?>" aria-label="<?= e($c['name']) ?>"></button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
  <?php endif; ?>

  <section class="section-padding hm-visit" id="visit" aria-labelledby="visitTitle">
    <div class="container hm-visit-inner">
      <div class="hm-visit-text">
        <span class="hm-kicker">Visit us</span>
        <h2 class="hm-visit-title" id="visitTitle">Come and see the pieces in person</h2>
        <p class="hm-visit-lead">See the colours in daylight, or collect your order: choose <strong>Store pickup</strong> at checkout and there's no delivery fee.</p>
        <dl class="hm-visit-list">
          <div><dt><i class="ri-map-pin-line" aria-hidden="true"></i> Address</dt><dd><?= e(SHOP_LOCATION) ?></dd></div>
          <div><dt><i class="ri-time-line" aria-hidden="true"></i> Opening hours</dt><dd><?= e(SHOP_HOURS) ?></dd></div>
          <div><dt><i class="ri-whatsapp-line" aria-hidden="true"></i> Call or WhatsApp</dt><dd><a href="tel:+<?= e(SHOP_PHONE_INTL) ?>"><?= e(SHOP_PHONE) ?></a></dd></div>
        </dl>
        <div class="hm-actions hm-visit-actions">
          <a class="btn btn-primary" href="<?= e(SHOP_MAP_URL) ?>" target="_blank" rel="noopener">Get directions</a>
          <a class="btn btn-secondary" href="https://wa.me/<?= e(SHOP_PHONE_INTL) ?>" target="_blank" rel="noopener">WhatsApp us</a>
        </div>
      </div>
      <div class="hm-visit-map">
        <iframe src="https://www.google.com/maps?q=<?= e(rawurlencode(SHOP_MAP_PIN)) ?>&amp;z=16&amp;output=embed"
                title="Map: <?= e(SHOP_NAME) ?>, <?= e(SHOP_LOCATION) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
      </div>
    </div>
  </section>

</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
