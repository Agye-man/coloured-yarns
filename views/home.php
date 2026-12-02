<?php
require_once __DIR__ . '/../core/core.php';

$pageTitle = 'Coloured Yarns and More | Handmade African Fashion & Accessories';
$activeNav = 'home';

$heroSlides = [
    ['image' => 'hero_ankara_luxe.png', 'subtitle' => 'NEW SEASON DESIGNS',        'title' => 'Urban Elegance:<br>Ankara Reimagined', 'button' => 'Shop the Collection'],
    ['image' => 'hero_kente_luxe.png',  'subtitle' => 'TRADITION MEETS LUXURY',    'title' => 'Hand-Woven Bonwire Kente Blazers',     'button' => 'Explore Craftsmanship'],
    ['image' => 'hero_linen_luxe.png',  'subtitle' => 'ORGANIC SUMMER COLLECTION', 'title' => 'Fluid Yoruba Linen Kaftans',           'button' => 'Shop Raw Linen'],
];

$collections = [
    ['title' => 'Osun Silk',      'image' => 'images/products/osun_silk_wrap_1.png', 'link' => 'views/all_products.php?type[]=1', 'desc' => 'Hand-painted metallic dyes on premium mulberry silk canvases.'],
    ['title' => 'Kente Luxe',     'image' => 'images/hero/hero_kente_luxe.png',     'link' => 'views/all_products.php?type[]=2', 'desc' => 'Tailored cropped jackets loomed by master weavers in Bonwire.'],
    ['title' => 'Organic Linen',  'image' => 'images/products/linen_kaftan_1.png',  'link' => 'views/search_results.php?q=linen',  'desc' => 'Minimalist, fluid kaftans adorned with hand-stitched embroidery.'],
];

require __DIR__ . '/layout/header.php';
?>
<div class="page-container active" id="homePage">

  <section class="hero" id="heroSliderSection">
    <div class="hero-slider" id="heroSliderContainer">
      <?php foreach ($heroSlides as $i => $slide): ?>
        <div class="hero-slide<?= $i === 0 ? ' active' : '' ?>" data-index="<?= $i ?>">
          <div class="hero-bg" style="background-image: url('<?= url('images/hero/' . $slide['image']) ?>');"></div>
          <div class="hero-overlay"></div>
          <div class="hero-content-wrapper">
            <span class="hero-subtitle"><?= e($slide['subtitle']) ?></span>
            <h1 class="hero-title"><?= $slide['title'] /* fixed text with a line break, not user input */ ?></h1>
            <div class="hero-actions">
              <a href="<?= url('views/all_products.php') ?>" class="btn btn-primary"><?= e($slide['button']) ?></a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="slider-nav">
      <div class="nav-arrow" id="heroPrevBtn"><i class="ri-arrow-left-line"></i></div>
      <div class="nav-arrow" id="heroNextBtn"><i class="ri-arrow-right-line"></i></div>
    </div>

    <div class="slider-dots" id="heroDotsContainer">
      <?php foreach ($heroSlides as $i => $slide): ?>
        <div class="dot<?= $i === 0 ? ' active' : '' ?>" data-index="<?= $i ?>"></div>
      <?php endforeach; ?>
    </div>

    <div class="scroll-down">
      <span>Scroll Down</span>
      <div class="scroll-line"></div>
    </div>
  </section>

  <section class="section-padding container">
    <div class="text-center">
      <h2 class="section-title">The Collections</h2>
      <p class="section-subtitle">A curated exploration of heritage textiles and modern silhouettes</p>
    </div>

    <div class="collections-grid">
      <?php foreach ($collections as $col): ?>
        <a class="collection-card" href="<?= url($col['link']) ?>">
          <div class="collection-img" style="background-image: url('<?= url($col['image']) ?>');"></div>
          <div class="collection-overlay">
            <h3 class="collection-title"><?= e($col['title']) ?></h3>
            <p class="collection-desc"><?= e($col['desc']) ?></p>
            <span class="collection-link">Shop Collection <i class="ri-arrow-right-line"></i></span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="section-padding brand-story">
    <div class="container brand-story-wrapper">
      <div class="brand-story-icon">
        <i class="ri-double-quotes-l"></i>
      </div>
      <p class="brand-story-text">
        "Coloured Yarns was born out of a desire to see African print garments woven seamlessly into the everyday wardrobe. We don't just sell clothes; we celebrate the weavers, printmakers and tailors who sew stories of heritage into every single yarn."
      </p>
      <p class="brand-story-signature">Della Owusu, Creative Director</p>
    </div>
  </section>

</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
