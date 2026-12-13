<?php
require_once __DIR__ . '/../core/core.php';
require_page_enabled('about');

$pageTitle = 'About | Coloured Yarns and More';
$activeNav = 'about';
$pageCss = ['css/pages.css'];
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active" id="aboutPage">
  <div class="container shop-wide page-top">
    <div class="breadcrumb-container">
      <a href="<?= url('index.php') ?>" class="breadcrumb-link">HOME</a>
      <span class="breadcrumb-separator">›</span>
      <span class="breadcrumb-active">ABOUT</span>
    </div>

    <header class="page-head">
      <h1 class="page-title">Our Story</h1>
      <p class="page-lead">Coloured Yarns and More is a small fashion shop in Adjiringanor, Legon. We make tie-dye, batik and Krobo bead pieces by hand: clothes and accessories you can wear every day, not only on special occasions.</p>
      <p class="page-lead">Every piece is dyed, cut and sewn in small batches, so no two prints come out exactly the same. If something isn't quite your size or colour, tell us and we'll make it for you.</p>
    </header>

    <div class="pg-body pg-about">
      <section>
        <h2>How our pieces are made</h2>
        <p>Our tie-dye and batik are dyed by hand, and our accessories are finished with Krobo beads, so every piece has its own character.</p>
      </section>
      <section>
        <h2>Made for you</h2>
        <p>Because we make everything ourselves, we can make it your way. Choose a piece you like and ask for it in another colour or size, or send us your own measurements. You'll see the price before you pay, along with a date for when it will be ready.</p>
      </section>
      <section>
        <h2>Something to give</h2>
        <p>Our pieces make thoughtful gifts. Build a gift box with the pieces you choose, add a note in your own words, and we'll pack it for you, ready to hand over.</p>
      </section>
      <section>
        <h2>Find us at fairs and events</h2>
        <p>You'll also find us at fairs and events, where you can see our pieces up close. Follow us on Instagram at <a href="https://www.instagram.com/<?= e(SHOP_INSTAGRAM) ?>/" target="_blank" rel="noopener">@<?= e(SHOP_INSTAGRAM) ?></a> to see where we'll be next.</p>
      </section>
    </div>
  </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
