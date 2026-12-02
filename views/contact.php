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
              <a href="https://wa.me/233200000000" target="_blank" rel="noopener" class="contact-link"><i class="ri-whatsapp-line"></i> +233 20 000 0000</a>
            </li>
            <li>
              <span class="contact-label">Email:</span>
              <a href="mailto:info@colouredyarns.com" class="contact-link"><i class="ri-mail-line"></i> info@colouredyarns.com</a>
            </li>
            <li>
              <span class="contact-label">Instagram:</span>
              <a href="https://instagram.com/" target="_blank" rel="noopener" class="contact-link"><i class="ri-instagram-line"></i> @colouredyarns</a>
            </li>
            <li>
              <span class="contact-label">TikTok:</span>
              <a href="https://www.tiktok.com/" target="_blank" rel="noopener" class="contact-link"><i class="ri-tiktok-line"></i> @colouredyarns</a>
            </li>
          </ul>

          <div class="contact-location-info">
            <h3>Our Workshop</h3>
            <p>Ring Road Central, Near Cantonments<br>Accra, Ghana</p>
            <p class="working-hours">Open Monday – Saturday: 10:00 AM – 7:00 PM</p>
          </div>
        </div>
      </div>

      <div class="contact-map-column">
        <div class="map-container-premium">
          <div class="map-tag">Accra Workshop</div>
          <iframe
            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3970.6728031024345!2d-0.1834241249767664!3d5.5857241943953535!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0xfdf9a7008cf1457%3A0xe9f79b6348c68eb9!2sRing%20Rd%20Central%2C%20Accra!5e0!3m2!1sen!2sgh!4v1718371287411!5m2!1sen!2sgh"
            width="100%" height="530" style="border:0; filter: grayscale(1) contrast(1.1);"
            allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Workshop location map">
          </iframe>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
