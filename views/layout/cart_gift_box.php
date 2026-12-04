<?php
/**
 * A gift box in the bag drawer: one grouped item with its pieces listed underneath.
 * Expects $giftBox from CartController::summarize(). Removing it removes the whole box.
 */
?>
<div class="cart-item cart-gift-box">
  <div class="cart-gift-thumb" aria-hidden="true"><i class="ri-gift-2-line"></i></div>
  <div class="cart-item-info">
    <div>
      <h4 class="cart-item-title"><?= e($giftBox['name']) ?></h4>
      <ul class="cart-gift-pieces">
        <?php foreach ($giftBox['items'] as $piece): ?>
          <li><?= e($piece['product_title']) ?> <span><?= $piece['color_name'] ? e($piece['color_name']) . ' / ' : '' ?><?= e($piece['size']) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php if ($giftBox['to'] !== '' || $giftBox['from'] !== ''): ?>
        <p class="cart-gift-tag"><i class="ri-price-tag-3-line"></i> <?= $giftBox['to'] !== '' ? 'For ' . e($giftBox['to']) : '' ?><?= $giftBox['to'] !== '' && $giftBox['from'] !== '' ? ' · ' : '' ?><?= $giftBox['from'] !== '' ? 'From ' . e($giftBox['from']) : '' ?></p>
      <?php endif; ?>
      <?php if ($giftBox['message'] !== ''): ?>
        <p class="cart-gift-note"><span>Note inside:</span> &ldquo;<?= e($giftBox['message']) ?>&rdquo;</p>
      <?php endif; ?>
      <?php if ($giftBox['hide_prices']): ?>
        <p class="cart-gift-flag"><i class="ri-eye-off-line"></i> Prices hidden in the box</p>
      <?php endif; ?>
      <?php if (!$giftBox['complete']): ?>
        <p class="cart-gift-warning">A piece in this box is no longer available. Remove the box and build it again.</p>
      <?php endif; ?>
    </div>
    <div class="cart-item-actions">
      <form action="<?= url('actions/remove_from_cart_action.php') ?>" method="POST" class="inline-form">
        <?= csrf_field() ?>
        <input type="hidden" name="cart_id" value="<?= (int) $giftBox['first_cart_id'] ?>" />
        <button type="submit" class="item-remove">Remove box</button>
      </form>
    </div>
  </div>
  <div style="text-align: right;">
    <span class="cart-item-price"><?= money($giftBox['items_total'] + $giftBox['wrap_fee']) ?></span>
  </div>
</div>
