<?php
require_once __DIR__ . '/../core/core.php';

$pageTitle = 'Privacy Policy | Coloured Yarns and More';
$pageCss = ['css/pages.css'];
$policyPage = 'privacy';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active" id="privacyPage">
  <div class="container shop-wide page-top">
    <div class="breadcrumb-container">
      <a href="<?= url('index.php') ?>" class="breadcrumb-link">HOME</a>
      <span class="breadcrumb-separator">›</span>
      <span class="breadcrumb-active">PRIVACY POLICY</span>
    </div>
    <header class="page-head">
      <h1 class="page-title">Privacy Policy</h1>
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
            <li>We only collect what we need to make, sell and deliver your order.</li>
            <li>We never sell your details, and we don't use advertising or tracking cookies.</li>
            <li>Card payments go through Paystack; we never see your card number.</li>
            <li>You can change or delete your account yourself, any time.</li>
          </ul>
        </div>

        <p>This policy explains what <?= e(SHOP_NAME) ?> ("we", "us") collects when you use this website, why, and what you can do about it. We handle your information in line with Ghana's Data Protection Act, 2012 (Act 843).</p>

        <h2>What we collect</h2>
        <ul>
          <li><strong>Your account:</strong> your name, email, phone number and password, and a profile photo if you add one. Your password is stored scrambled (hashed), so no one at the shop can read it. If you sign in with Google, we receive your name and email from Google.</li>
          <li><strong>Your orders:</strong> the name, phone number and delivery address you give, the pieces you order, any gift note, and the payment status and reference from Paystack.</li>
          <li><strong>Custom orders:</strong> the colour, size or measurements and notes you send us.</li>
          <li><strong>Your bag and wishlist:</strong> the pieces you save, so they're there when you come back.</li>
          <li><strong>Stock alerts:</strong> your email, if you ask us to tell you when a piece is back.</li>
        </ul>

        <h2>Why we use it</h2>
        <ul>
          <li>To take payment, make your pieces, and deliver or hand them over.</li>
          <li>To contact you about your order, by email, phone or WhatsApp.</li>
          <li>To run your account, including password resets.</li>
          <li>To send emails you've asked for, like back-in-stock alerts. If you have an account and leave pieces in your bag, we may send you a reminder.</li>
          <li>To keep records of sales for our accounts.</li>
        </ul>
        <p>We don't send marketing emails you haven't asked for, and we never sell or rent your details.</p>

        <h2>Who we share it with</h2>
        <p>Only the services we need to run the shop:</p>
        <ul>
          <li><strong>Paystack</strong>, to take Mobile Money and card payments.</li>
          <li><strong>Whoever delivers your order</strong>, who gets your name, phone number and address.</li>
          <li><strong>Our email provider</strong>, to send order and account emails.</li>
          <li><strong>Google</strong>, if you choose to sign in with Google. Our map and fonts are also loaded from Google.</li>
        </ul>
        <p>We may also share information if the law requires it.</p>

        <h2>Cookies</h2>
        <p>We use a few small cookies to make the shop work. We don't use advertising or tracking cookies.</p>
        <ul>
          <li><strong>Session cookie:</strong> keeps you signed in and remembers your bag while you browse. It ends when you close your browser.</li>
          <li><strong>cy_shopper:</strong> keeps your bag if you shop without an account (60 days).</li>
          <li><strong>cy_recent:</strong> remembers pieces you've looked at, for "Recently viewed" (60 days).</li>
        </ul>

        <h2>How long we keep it</h2>
        <p>We keep your account until you delete it. When you do, your account, bag, wishlist and stock alerts are removed. We keep records of past orders, because we need them for our accounts, but they're no longer linked to an account.</p>

        <h2>Your choices</h2>
        <ul>
          <li>See and change your details in <a href="<?= url('views/account/my_account.php') ?>">My Account</a>.</li>
          <li>Delete your account from My Account, at any time.</li>
          <li>Ask us for a copy of the information we hold about you, or ask us to correct or remove it, by emailing <a href="mailto:<?= e(SHOP_EMAIL) ?>"><?= e(SHOP_EMAIL) ?></a>.</li>
        </ul>

        <h2>Keeping it safe</h2>
        <p>Passwords are stored hashed, only staff who run the shop can see orders, and card details are handled by Paystack, not by us.</p>

        <h2>Changes</h2>
        <p>If we change this policy, we'll update the date at the top of this page.</p>

        <h2>Contact us</h2>
        <p><?= e(SHOP_NAME) ?>, <?= e(SHOP_LOCATION) ?><br>
          Phone / WhatsApp: <a href="tel:+<?= e(SHOP_PHONE_INTL) ?>"><?= e(SHOP_PHONE) ?></a><br>
          Email: <a href="mailto:<?= e(SHOP_EMAIL) ?>"><?= e(SHOP_EMAIL) ?></a></p>
      </div>
      </div>
    </div>
  </section>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
