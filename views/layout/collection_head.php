<?php
/**
 * A collection's header, used on views/collections.php and views/collection.php.
 * Expects $c (a collection with 'products'), $number (1-based position, or 0 to leave it out),
 * $headingTag ('h1' or 'h2') and $showShopLink (bool).
 *
 * Editorial layout: a row of the collection's garments (their photos are on white, so they read as
 * cut-outs) standing on the collection's name, set very large in a serif. With a cover photo
 * uploaded in the admin, that photo is shown as a wide banner instead of the garment row.
 */
$cover = CollectionController::coverUrl($c);
$pieces = count($c['products']);
$garments = [];
if ($cover === '') {
    foreach (array_slice($c['products'], 0, 4) as $p) {
        $garments[] = $p['product_image'];
    }
}
// Size the name to fill the row whatever its length (longer names get smaller letters).
$nameLength = max(4, mb_strlen($c['name']));
?>
<div class="cl-head">
  <span class="cl-meta"><?= $number ? 'Collection ' . str_pad((string) $number, 2, '0', STR_PAD_LEFT) . ' · ' : '' ?><?= $pieces ?> <?= $pieces === 1 ? 'piece' : 'pieces' ?></span>

  <div class="cl-stage">
    <?php if ($cover !== ''): ?>
      <div class="cl-banner"><img src="<?= e($cover) ?>" alt="<?= e($c['name']) ?>" loading="lazy" /></div>
    <?php elseif ($garments): ?>
      <div class="cl-garments cl-garments--n<?= count($garments) ?>" aria-hidden="true">
        <?php foreach ($garments as $img): ?>
          <img class="cl-garment" src="<?= e(product_img($img)) ?>" alt="" loading="lazy" />
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <<?= $headingTag ?> class="cl-name" style="--cl-len: <?= $nameLength ?>;"><?= e($c['name']) ?></<?= $headingTag ?>>
  </div>

  <div class="cl-text">
    <?php if ($c['tagline']): ?><p class="cl-tagline"><?= e($c['tagline']) ?></p><?php endif; ?>
    <p class="cl-story"><?= nl2br(e($c['story'])) ?></p>
    <?php if ($c['cloth_note']): ?>
      <details class="cl-cloth">
        <summary><i class="ri-scissors-cut-line" aria-hidden="true"></i> About the cloth <i class="ri-arrow-down-s-line cl-cloth-caret" aria-hidden="true"></i></summary>
        <p><?= nl2br(e($c['cloth_note'])) ?></p>
      </details>
    <?php endif; ?>
    <?php if ($showShopLink): ?>
      <a class="btn btn-primary cl-shop-btn" href="<?= e(CollectionController::url($c['slug'])) ?>">Shop the collection</a>
    <?php endif; ?>
  </div>
</div>
