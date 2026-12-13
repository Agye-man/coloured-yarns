<?php
/**
 * Sidebar for the policy pages: links between them, "On this page" (filled from the page's headings by
 * main.js) and how to reach the shop. Set $policyPage to 'returns', 'terms' or 'privacy' before including.
 * On phones it becomes a row of tabs above the text.
 */
$policyLinks = [
    'returns' => ['views/returns.php', 'Delivery & Returns'],
    'terms'   => ['views/terms.php', 'Terms & Conditions'],
    'privacy' => ['views/privacy.php', 'Privacy Policy'],
];
?>
<aside class="pg-aside">
  <nav class="pg-tabs" aria-label="Shop policies">
    <span class="pg-aside-title">Policies</span>
    <?php foreach ($policyLinks as $key => [$path, $label]): ?>
      <a href="<?= url($path) ?>"<?= ($policyPage ?? '') === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <nav class="pg-toc" aria-label="On this page" data-toc hidden>
    <span class="pg-aside-title">On this page</span>
  </nav>
  <div class="pg-help">
    <span class="pg-aside-title">Questions?</span>
    <a href="https://wa.me/<?= e(SHOP_PHONE_INTL) ?>" target="_blank" rel="noopener"><i class="ri-whatsapp-line" aria-hidden="true"></i> <?= e(SHOP_PHONE) ?></a>
    <a href="mailto:<?= e(SHOP_EMAIL) ?>"><i class="ri-mail-line" aria-hidden="true"></i> <?= e(SHOP_EMAIL) ?></a>
  </div>
</aside>
