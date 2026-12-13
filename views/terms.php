<?php
require_once __DIR__ . '/../core/core.php';

$pageTitle = 'Terms & Conditions | Coloured Yarns and More';
$pageCss = ['css/pages.css'];
$policyPage = 'terms';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active" id="termsPage">
  <div class="container shop-wide page-top">
    <div class="breadcrumb-container">
      <a href="<?= url('index.php') ?>" class="breadcrumb-link">HOME</a>
      <span class="breadcrumb-separator">›</span>
      <span class="breadcrumb-active">TERMS &amp; CONDITIONS</span>
    </div>
    <header class="page-head">
      <h1 class="page-title">Terms &amp; Conditions</h1>
      <p class="page-lead">Last updated 13 December 2026</p>
    </header>
  </div>
  <section class="pg">
    <div class="container shop-wide pg-layout">
      <?php require __DIR__ . '/layout/policy_tabs.php'; ?>
      <div class="pg-main">

      <div class="pg-body">
        <p>These terms apply when you use this website or buy from <?= e(SHOP_NAME) ?> ("we", "us"), <?= e(SHOP_LOCATION) ?>. By placing an order or creating an account, you agree to them. Please read them together with our <a href="<?= url('views/returns.php') ?>">Delivery &amp; Returns</a> and <a href="<?= url('views/privacy.php') ?>">Privacy Policy</a>.</p>

        <h2>1. Your account</h2>
        <p>You can shop as a guest or with an account. If you create one, please give correct details and keep your password to yourself; you're responsible for orders placed with your account. You can change your details or delete your account at any time from My Account.</p>

        <h2>2. Our pieces</h2>
        <p>Our pieces are dyed and made by hand, so colours, patterns and beadwork vary a little from piece to piece and may look slightly different from the photos on your screen. Each product page has a size guide; contact us before you order if you're unsure.</p>

        <h2>3. Prices</h2>
        <p>Prices are in Ghana cedis (GH₵). Delivery is added at checkout based on your location. The price you pay is the one shown when you place your order. If a price on the site is clearly wrong, we'll contact you before going ahead, and you can cancel for a full refund.</p>

        <h2>4. Orders and payment</h2>
        <p>You pay when you place your order, by Mobile Money or card. Payments are handled securely by Paystack; we never see or keep your card details. Your order is confirmed once payment has gone through, and we'll email you a confirmation.</p>
        <p>Our stock is small. If a piece sells out after you've paid, we'll tell you and either make it for you, offer something else, or refund you in full; the choice is yours.</p>

        <h2>5. Custom orders</h2>
        <p>When you ask for a piece in another colour or size, or made to your measurements, the price is shown before you pay, together with an estimated ready-by date. Please check your size or measurements carefully: custom pieces are made just for you and can only be returned if they're faulty or not made as you ordered.</p>

        <h2>6. Delivery, cancelling and returns</h2>
        <p>Delivery times, store pickup, cancelling, returns and refunds are explained on our <a href="<?= url('views/returns.php') ?>">Delivery &amp; Returns</a> page, which forms part of these terms. In short: you can cancel until your order is dispatched, and return unworn pieces with tags within 7 days for a refund.</p>

        <h2>7. Gift boxes and notes</h2>
        <p>If you add a gift note, we include it as you wrote it. Please don't include anything offensive or unlawful; we may decline to include a note that is.</p>

        <h2>8. Using this website</h2>
        <p>The photos, designs, text and logo on this site belong to <?= e(SHOP_NAME) ?>. You're welcome to share links to our pieces, but please don't copy our photos or designs for commercial use without asking us. Please don't misuse the site, for example by trying to get into other people's accounts or disrupting it.</p>

        <h2>9. Our responsibility</h2>
        <p>We take care to describe our pieces accurately and deliver on time, but we're not responsible for delays caused by things outside our control, such as severe weather or network outages. Nothing in these terms takes away your rights as a consumer under the laws of Ghana.</p>

        <h2>10. Changes to these terms</h2>
        <p>We may update these terms from time to time. The date at the top shows the latest version. The terms in place when you placed your order are the ones that apply to it.</p>

        <h2>11. Law</h2>
        <p>These terms are governed by the laws of the Republic of Ghana.</p>

        <h2>12. Contact us</h2>
        <p><?= e(SHOP_NAME) ?>, <?= e(SHOP_LOCATION) ?><br>
          Phone / WhatsApp: <a href="tel:+<?= e(SHOP_PHONE_INTL) ?>"><?= e(SHOP_PHONE) ?></a><br>
          Email: <a href="mailto:<?= e(SHOP_EMAIL) ?>"><?= e(SHOP_EMAIL) ?></a></p>
      </div>
      </div>
    </div>
  </section>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
