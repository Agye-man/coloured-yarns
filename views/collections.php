<?php
/**
 * Collections: every visible collection with its story; the pieces are on each collection's own page.
 * Collections are managed in Admin > Products > Collections.
 */
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/CollectionController.php';

$collections = (new CollectionController())->forShop();

$pageTitle = 'Collections | Coloured Yarns and More';
$activeNav = 'collections';
$pageCss = ['css/collections.css'];
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active cl-page">

  <div class="container shop-wide">
    <div class="breadcrumb-container cl-breadcrumb">
      <a href="<?= url('index.php') ?>" class="breadcrumb-link">HOME</a>
      <span class="breadcrumb-separator">›</span>
      <span class="breadcrumb-active">COLLECTIONS</span>
    </div>

    <header class="cl-hero page-head">
      <h1 class="page-title">Collections</h1>
      <p class="page-lead">Each collection brings together pieces made the same way, by the same hands. Read how they're made, then find the one that's yours.</p>
      <?php if (count($collections) > 1): ?>
        <nav class="cl-index" aria-label="Jump to a collection">
          <?php foreach ($collections as $c): ?>
            <a href="#<?= e($c['slug']) ?>"><?= e($c['name']) ?></a>
          <?php endforeach; ?>
        </nav>
      <?php endif; ?>
    </header>
  </div>

  <?php if (!$collections): ?>
    <div class="container cl-empty">
      <p>New collections are on their way. In the meantime, take a look around the shop.</p>
      <a class="btn btn-primary" href="<?= url('views/all_products.php') ?>">Shop all pieces</a>
    </div>
  <?php endif; ?>

  <?php foreach ($collections as $i => $coll): ?>
    <section class="cl-section" id="<?= e($coll['slug']) ?>">
      <div class="container">
        <?php $c = $coll; $number = $i + 1; $headingTag = 'h2'; $showShopLink = true; require __DIR__ . '/layout/collection_head.php'; ?>

      </div>
    </section>
  <?php endforeach; ?>

</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
