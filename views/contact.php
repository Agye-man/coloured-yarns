<?php
require_once __DIR__ . '/../core/core.php';
require_page_enabled('contact');

$pageTitle = 'Contact | Coloured Yarns and More';
$activeNav = 'contact';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active" id="contactPage">
  <div class="editorial-banner" style="background-image: linear-gradient(to bottom, rgba(26,26,26,0.35), rgba(26,26,26,0.65)), url('<?= url('images/about_mood_editorial.png') ?>'); background-position: 50% 65%;">
    <div class="editorial-banner-content">
      <span class="editorial-banner-subtitle">Connect With Us</span>
      <h1 class="editorial-banner-title">Workshop Accra</h1>
    </div>
  </div>

  <div class="editorial-container" style="padding-top: 20px;">
    <div class="contact-grid">
      <div class="contact-info-column">
        <div class="contact-card-premium">
          <h2>Reach Out</h2>
          <p class="contact-lead-text">Whether you have a sizing question, a custom fit request, or simply want to learn more about our pieces, we're here to help.</p>

          <ul class="contact-details-list">
            <li>
              <span class="contact-label">WhatsApp:</span>
              <a href="https://wa.me/<?= e(SHOP_PHONE_INTL) ?>" target="_blank" rel="noopener" class="contact-link"><i class="ri-whatsapp-line"></i> <?= e(SHOP_PHONE) ?></a>
            </li>
            <li>
              <span class="contact-label">Email:</span>
              <a href="mailto:<?= e(SHOP_EMAIL) ?>" class="contact-link"><i class="ri-mail-line"></i> <?= e(SHOP_EMAIL) ?></a>
            </li>
            <li>
              <span class="contact-label">Instagram:</span>
              <a href="https://www.instagram.com/<?= e(SHOP_INSTAGRAM) ?>/" target="_blank" rel="noopener" class="contact-link"><i class="ri-instagram-line"></i> @<?= e(SHOP_INSTAGRAM) ?></a>
            </li>
          </ul>

          <div class="contact-location-info">
            <h3>Our Shop</h3>
            <p>Adjiringanor, Legon<br>Accra, Ghana</p>
            <p class="working-hours">Open Monday – Saturday: 10:00 AM – 7:00 PM</p>
            <a href="<?= e(SHOP_MAP_URL) ?>" target="_blank" rel="noopener" class="contact-link"><i class="ri-map-pin-line"></i> Get directions</a>
          </div>
        </div>
      </div>

      <div class="contact-map-column">
        <div class="map-container-premium">
          <div class="map-tag">Adjiringanor, Legon</div>
          <iframe
            src="https://www.google.com/maps?q=<?= e(rawurlencode(SHOP_MAP_PIN)) ?>&amp;z=16&amp;output=embed"
            width="100%" height="530" style="border:0; filter: grayscale(1) contrast(1.1);"
            allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Shop location map">
          </iframe>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
