<?php
require_once __DIR__ . '/../core/core.php';
require_page_enabled('about');

$pageTitle = 'About | Coloured Yarns and More';
$activeNav = 'about';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active" id="aboutPage">
  <div class="editorial-banner" style="background-image: linear-gradient(to bottom, rgba(26,26,26,0.35), rgba(26,26,26,0.65)), url('<?= url('images/about_mood_editorial.png') ?>');">
    <div class="editorial-banner-content">
      <span class="editorial-banner-subtitle">The Brand Story</span>
      <h1 class="editorial-banner-title">Coloured Yarns</h1>
    </div>
  </div>

  <div class="editorial-container" style="padding-top: 20px;">
    <div class="about-grid">
      <div class="about-text-column">
        <p class="about-lead"><span class="drop-cap">B</span>ridging the rich textile heritage of West Africa with modern everyday style. Handmade pieces for the modern wardrobe.</p>
        <p>Coloured Yarns and More brings African prints and standard fabrics together in clothing that is cut and sewn by hand. Based in Accra, Ghana, our tailors make everyday wear and occasion wear that honours our craft while fitting the way people live and dress today.</p>

        <blockquote class="editorial-quote">
          "Threads of identity, woven into modern form."
        </blockquote>

        <p>Every piece is made in small runs by local tailors, with care for quality over speed, texture over mass production, and heritage over passing trends.</p>
      </div>
      <div class="about-image-column" style="margin-top: 15px;">
        <div class="brand-values" style="border-top: none; padding-top: 0; margin-top: 0;">
          <div class="craft-pillar">
            <span class="craft-num">01</span>
            <div class="craft-body">
              <h4>Heritage Fabrics</h4>
              <p>Genuine African prints and handloom cloth, alongside quality standard fabrics, each with its own story.</p>
            </div>
          </div>
          <div class="craft-pillar">
            <span class="craft-num">02</span>
            <div class="craft-body">
              <h4>Made to Fit</h4>
              <p>Every pattern is cut to sit well and last, from everyday pieces to premium occasion wear.</p>
            </div>
          </div>
          <div class="craft-pillar">
            <span class="craft-num">03</span>
            <div class="craft-body">
              <h4>Slow Fashion</h4>
              <p>Small, careful runs, with offcuts turned into accessories so less fabric goes to waste.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
