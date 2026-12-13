<?php
/**
 * One collection: its story and every piece in it, then links to the other collections.
 * Address: views/collection.php?c=<slug>
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/CollectionController.php';

$collectionCtrl = new CollectionController();
$c = $collectionCtrl->getForShop((string) ($_GET['c'] ?? ''));
if ($c === null || !$c['products']) {
    flash('error', 'That collection could not be found.');
    redirect('views/collections.php');
}
$others = array_values(array_filter($collectionCtrl->forShop(), fn ($o) => $o['slug'] !== $c['slug']));

$pageTitle = $c['name'] . ' Collection | Coloured Yarns and More';
$activeNav = 'collections';
$pageCss = ['css/collections.css'];
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active cl-page cl-page--one">

  <div class="container">
    <div class="breadcrumb-container cl-breadcrumb">
      <a href="<?= url('index.php') ?>" class="breadcrumb-link">HOME</a>
      <span class="breadcrumb-separator">›</span>
      <a href="<?= url('views/collections.php') ?>" class="breadcrumb-link">COLLECTIONS</a>
      <span class="breadcrumb-separator">›</span>
      <span class="breadcrumb-active"><?= e(mb_strtoupper($c['name'])) ?></span>
    </div>
  </div>

  <section class="cl-section cl-section--one">
    <div class="container">
      <?php $number = 0; $headingTag = 'h1'; $showShopLink = false; require __DIR__ . '/layout/collection_head.php'; ?>

      <div class="cl-grid-head">
        <h2 class="cl-grid-title">The pieces</h2>
        <span class="cl-grid-count"><?= count($c['products']) ?> <?= count($c['products']) === 1 ? 'piece' : 'pieces' ?></span>
      </div>
      <div class="products-grid cl-pieces">
        <?php foreach ($c['products'] as $product): ?>
          <?php require __DIR__ . '/layout/product_card.php'; ?>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php if ($others): ?>
    <section class="cl-others">
      <div class="container">
        <h2 class="cl-others-title">More collections</h2>
        <div class="cl-others-grid">
          <?php foreach ($others as $o): ?>
            <?php $oc = CollectionController::coverUrl($o); $op = $o['products'][0]; ?>
            <a class="cl-other" href="<?= e(CollectionController::url($o['slug'])) ?>">
              <span class="cl-other-img"><img src="<?= e($oc !== '' ? $oc : product_img($op['product_image'])) ?>" alt="" loading="lazy" /></span>
              <span class="cl-other-name"><?= e($o['name']) ?></span>
              <span class="cl-other-meta"><?= count($o['products']) ?> <?= count($o['products']) === 1 ? 'piece' : 'pieces' ?> <i class="ri-arrow-right-line" aria-hidden="true"></i></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
