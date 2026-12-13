<?php
require_once __DIR__ . '/../core/core.php';

$pageTitle = 'Delivery & Returns | Coloured Yarns and More';
$pageCss = ['css/pages.css'];
$policyPage = 'returns';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active" id="returnsPage">
  <div class="container shop-wide page-top">
    <div class="breadcrumb-container">
      <a href="<?= url('index.php') ?>" class="breadcrumb-link">HOME</a>
      <span class="breadcrumb-separator">›</span>
      <span class="breadcrumb-active">DELIVERY &amp; RETURNS</span>
    </div>
    <header class="page-head">
      <h1 class="page-title">Delivery &amp; Returns</h1>
      <p class="page-lead">Last updated 13 December 2026</p>
    </header>
  </div>
  <section class="pg">
    <div class="container shop-wide pg-layout">
      <?php require __DIR__ . '/layout/policy_tabs.php'; ?>
      <div class="pg-main">

      <div class="pg-body">
        <div class="pg-summary">
          <ul>
            <li>Delivery is priced by your location at checkout. Pickup from the shop is free.</li>
            <li>You can cancel an order yourself until it is on its way, and we refund you in full.</li>
            <li>Changed your mind? Return unworn pieces with their tags within <strong>7 days</strong> for a refund.</li>
            <li>Faulty or wrong item? Tell us within 7 days and we'll put it right at no cost to you.</li>
          </ul>
        </div>

        <h2>Delivery</h2>
        <p><?= delivery_blurb() ?> You'll see the exact fee before you pay.</p>
        <p>We dispatch orders within 1–2 business days in Accra and 2–4 business days for other regions. After you order, we'll contact you by WhatsApp or phone to confirm your delivery day.</p>
        <p>Pieces made to order (custom orders) are sent when they're ready. We give you a ready-by date when you order.</p>

        <h2>Store pickup</h2>
        <p>Choose <strong>Store pickup</strong> at checkout to collect your order for free from our shop in <?= e(SHOP_LOCATION) ?>, <?= e(SHOP_HOURS) ?>. We'll let you know when it's ready. <a href="<?= e(SHOP_MAP_URL) ?>" target="_blank" rel="noopener">Get directions</a>.</p>

        <h2>Cancelling an order</h2>
        <p>You can cancel your order from your order page until we dispatch it. If you've already paid, we refund the full amount to the way you paid. Once an order is on its way it can't be cancelled, but you can return it (see below).</p>

        <h2>Returns and refunds</h2>
        <p>If you change your mind, you can return a piece within <strong>7 days</strong> of delivery or pickup for a full refund of the item price, or swap it for another size or piece if we have it in stock. The piece must be:</p>
        <ul>
          <li>unworn and unwashed</li>
          <li>with its tags still attached</li>
          <li>in the condition you received it</li>
        </ul>
        <p><strong>How to return:</strong> message us on WhatsApp at <a href="https://wa.me/<?= e(SHOP_PHONE_INTL) ?>" target="_blank" rel="noopener"><?= e(SHOP_PHONE) ?></a> or email <a href="mailto:<?= e(SHOP_EMAIL) ?>"><?= e(SHOP_EMAIL) ?></a> with your order number. You can bring the piece to the shop, or send it to us. You pay the cost of sending it back.</p>
        <p>Once we've received and checked the piece, we refund you to the way you paid (Mobile Money or card). It usually shows within a few days, depending on your bank or network. The original delivery fee is not refunded, unless the whole order was faulty or wrong.</p>

        <h2>Faulty or wrong items</h2>
        <p>If a piece arrives damaged, faulty or isn't what you ordered, tell us within 7 days, with a photo if you can. We'll replace it or refund you in full, including delivery, and we cover the cost of getting it back.</p>

        <h2>What can't be returned</h2>
        <ul>
          <li>Custom orders (pieces made in your colour, size or measurements), unless they're faulty or not made as you ordered.</li>
          <li>Pieces that have been worn, washed or altered, or have had their tags removed.</li>
        </ul>
        <p>Handmade dyeing means colours and patterns vary a little from piece to piece and from the photos. That's part of each piece being one of a kind, and isn't counted as a fault.</p>

        <h2>Gift boxes</h2>
        <p>Pieces from a gift box follow the same rules. Any refund goes back to the person who paid.</p>

        <h2>Questions</h2>
        <p>Call or WhatsApp <a href="tel:+<?= e(SHOP_PHONE_INTL) ?>"><?= e(SHOP_PHONE) ?></a> or email <a href="mailto:<?= e(SHOP_EMAIL) ?>"><?= e(SHOP_EMAIL) ?></a>. See also our <a href="<?= url('views/terms.php') ?>">Terms &amp; Conditions</a>.</p>
      </div>
      </div>
    </div>
  </section>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
