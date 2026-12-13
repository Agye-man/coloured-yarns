<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/ProductController.php';

$productCtrl = new ProductController();
$categories = $productCtrl->getAllCategories();
$priceCeiling = $productCtrl->getPriceCeiling();

// ---- Read the filters from the URL ----
$sections = ['all' => 'All', 'women' => 'Women', 'men' => 'Men', 'accessories' => 'Accessories'];
$sorts = ['featured' => 'Featured', 'newest' => 'New In', 'price-low-high' => 'Price: Low to High', 'price-high-low' => 'Price: High to Low', 'alpha-a-z' => 'Alphabetically: A-Z'];

$section = array_key_exists($_GET['section'] ?? '', $sections) ? $_GET['section'] : 'all';
$sort = array_key_exists($_GET['sort'] ?? '', $sorts) ? $_GET['sort'] : 'featured';
$validCatIds = array_map('intval', array_column($categories, 'cat_id'));
$types = array_values(array_intersect($validCatIds, array_map('intval', (array) ($_GET['type'] ?? []))));
$minPrice = max(0, (int) ($_GET['min'] ?? 0));
$maxPrice = isset($_GET['max']) && $_GET['max'] !== '' ? max($minPrice, (int) $_GET['max']) : $priceCeiling;
$inStockOnly = !empty($_GET['in_stock']);

$products = $productCtrl->getProducts([
    'section'       => $section === 'all' ? '' : $section,
    'cat_ids'       => $types,
    'min_price'     => $minPrice,
    'max_price'     => $maxPrice,
    'in_stock_only' => $inStockOnly,
    'sort'          => $sort,
    'new_only'      => $sort === 'newest',   // "New In" shows only pieces with the New badge, newest first
]);

$state = ['section' => $section, 'type' => $types, 'min' => $minPrice, 'max' => $maxPrice, 'sort' => $sort, 'in_stock' => $inStockOnly ? 1 : 0];

/** Link to this page with some filters changed. Default values are left out of the URL. */
function shop_url(array $state, array $changes, int $ceiling): string
{
    $s = array_merge($state, $changes);
    $q = [];
    if ($s['section'] !== 'all') $q['section'] = $s['section'];
    if ($s['type']) $q['type'] = array_values($s['type']);
    if ($s['min'] > 0) $q['min'] = $s['min'];
    if ($s['max'] < $ceiling) $q['max'] = $s['max'];
    if ($s['sort'] !== 'featured') $q['sort'] = $s['sort'];
    if ($s['in_stock']) $q['in_stock'] = 1;
    return url('views/all_products.php') . ($q ? '?' . http_build_query($q) : '');
}

$catNames = array_column($categories, 'cat_name', 'cat_id');
$hasFilters = $section !== 'all' || $types || $minPrice > 0 || $maxPrice < $priceCeiling || $inStockOnly;

// Page heading and category chips. The heading names what is being shown when it is one simple choice.
$shopMenu = $productCtrl->shopMenu();
$onlyCat = count($types) === 1 ? ($catNames[$types[0]] ?? '') : '';
$otherFilters = $minPrice > 0 || $maxPrice < $priceCeiling || $inStockOnly;
if ($section === 'accessories' && !$types) {
    $heading = 'Bags & Clutches';
    $intro = 'Krobo bead clutches and frame purses, beaded, woven and crocheted by hand.';
} elseif ($onlyCat !== '' && $section === 'all') {
    $heading = $onlyCat;
    $intro = $onlyCat === 'Tops'
        ? 'Handmade tops in wax print and soft faux suede, cut and sewn in Ghana.'
        : 'Handmade ' . mb_strtolower($onlyCat) . ' in tie-dye, batik and wax print, cut and sewn in Ghana.';
} elseif ($sort === 'newest' && !$types && $section === 'all') {
    $heading = 'New In';
    $intro = 'Our latest pieces, fresh from the workshop.';
} else {
    $heading = $section === 'all' ? 'Shop All' : $sections[$section];
    $intro = 'Hand-dyed tie-dye, batik and wax print pieces, and beaded bags, made in Ghana.';
}
// Chips: [label, url, active]
$plain = ['section' => 'all', 'type' => [], 'min' => 0, 'max' => $priceCeiling, 'in_stock' => 0, 'sort' => 'featured'];
$chips = [
    ['All', shop_url($state, $plain, $priceCeiling), $section === 'all' && !$types && $sort !== 'newest' && !$otherFilters],
    ['New In', shop_url($state, array_merge($plain, ['sort' => 'newest']), $priceCeiling), $section === 'all' && !$types && $sort === 'newest'],
];
foreach ($shopMenu['clothing'] as $cat) {
    $chips[] = [$cat['name'], shop_url($state, array_merge($plain, ['type' => [$cat['id']]]), $priceCeiling), $types === [$cat['id']] && $section === 'all'];
}
if ($shopMenu['accessories']) {
    $chips[] = ['Bags & Clutches', shop_url($state, array_merge($plain, ['section' => 'accessories']), $priceCeiling), $section === 'accessories' && !$types];
}

$pageTitle = ($heading === 'Shop All' ? 'Shop' : $heading) . ' | Coloured Yarns and More';
$activeNav = 'shop';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active" id="catalogPage">

  <div class="container shop-wide" style="padding-top: 30px; padding-bottom: 10px;">
    <div class="breadcrumb-container">
      <a href="<?= url('index.php') ?>" class="breadcrumb-link">HOME</a>
      <span class="breadcrumb-separator">›</span>
      <?php if ($heading === 'Shop All'): ?>
        <span class="breadcrumb-active">SHOP</span>
      <?php else: ?>
        <a href="<?= url('views/all_products.php') ?>" class="breadcrumb-link">SHOP</a>
        <span class="breadcrumb-separator">›</span>
        <span class="breadcrumb-active"><?= e(mb_strtoupper($heading)) ?></span>
      <?php endif; ?>
    </div>

    <div class="shop-hero">
      <div class="shop-hero-text">
        <h1 class="page-title"><?= e($heading) ?></h1>
        <p class="page-lead"><?= e($intro) ?></p>
      </div>
      <nav class="shop-chips" aria-label="Shop by category">
        <?php foreach ($chips as [$label, $href, $active]): ?>
          <a class="shop-chip<?= $active ? ' is-active' : '' ?>" href="<?= e($href) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
      </nav>
    </div>
  </div>

  <div class="container shop-wide shop-layout">

    <!-- Left: Filters. A sidebar on desktop, a slide-in panel on small screens.
         It is a normal GET form, so every filtered view has its own link. -->
    <aside class="shop-filters drawer left" id="filterDrawer" aria-label="Filters">
      <form method="GET" action="<?= url('views/all_products.php') ?>" class="shop-filters-form" id="shopFilterForm">
        <?php if ($sort !== 'featured'): ?>
          <input type="hidden" name="sort" value="<?= e($sort) ?>" />
        <?php endif; ?>
        <div class="sf-head">
          <h2 class="sf-title">Filters</h2>
          <?php if ($hasFilters): ?>
            <a class="sf-clear" href="<?= e(shop_url(array_merge($state, ['section' => 'all', 'type' => [], 'min' => 0, 'max' => $priceCeiling, 'in_stock' => 0]), [], $priceCeiling)) ?>">Clear All</a>
          <?php endif; ?>
          <button type="button" class="sf-close" id="filterDrawerCloseBtn" aria-label="Close filters"><i class="ri-close-line"></i></button>
        </div>

        <div class="sf-body">
          <!-- Shop For is the main choice, so it is always open. -->
          <div class="sf-group sf-group-main">
            <h3 class="sf-group-title">Shop For</h3>
            <div class="sf-group-body">
              <?php foreach ($sections as $key => $label): ?>
                <label class="sf-radio">
                  <input type="radio" name="section" value="<?= e($key) ?>" class="js-filter-auto"<?= $section === $key ? ' checked' : '' ?> />
                  <span class="sf-radio-mark"></span><?= e($label) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="sf-group">
            <button type="button" class="sf-group-header filter-accordion-header<?= $types ? ' active' : '' ?>">
              <span>Category</span><i class="ri-arrow-up-s-line"></i>
            </button>
            <div class="sf-group-body filter-accordion-body<?= $types ? ' active' : '' ?>">
              <?php foreach ($categories as $cat): ?>
                <label class="sf-check">
                  <input type="checkbox" name="type[]" value="<?= (int) $cat['cat_id'] ?>" class="js-filter-auto"<?= in_array((int) $cat['cat_id'], $types, true) ? ' checked' : '' ?> />
                  <span class="sf-check-mark"></span><?= e($cat['cat_name']) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <?php $priceActive = $minPrice > 0 || $maxPrice < $priceCeiling; ?>
          <div class="sf-group">
            <button type="button" class="sf-group-header filter-accordion-header<?= $priceActive ? ' active' : '' ?>">
              <span>Price</span><i class="ri-arrow-up-s-line"></i>
            </button>
            <div class="sf-group-body filter-accordion-body<?= $priceActive ? ' active' : '' ?>">
              <input type="range" class="sf-range js-filter-auto" id="priceRangeSlider" min="0" max="<?= $priceCeiling ?>" step="5" value="<?= $maxPrice ?>" aria-label="Maximum price" />
              <div class="sf-price-row">
                <label class="sf-price-input">
                  <span><?= e(CY_CURRENCY) ?></span>
                  <input type="number" name="min" id="priceMinInput" value="<?= $minPrice ?>" min="0" max="<?= $priceCeiling ?>" class="js-filter-auto" aria-label="Minimum price" />
                </label>
                <span class="sf-price-divider">to</span>
                <label class="sf-price-input">
                  <span><?= e(CY_CURRENCY) ?></span>
                  <input type="number" name="max" id="priceMaxInput" value="<?= $maxPrice ?>" min="0" max="<?= $priceCeiling ?>" class="js-filter-auto" aria-label="Maximum price" />
                </label>
              </div>
            </div>
          </div>

          <div class="sf-group">
            <button type="button" class="sf-group-header filter-accordion-header<?= $inStockOnly ? ' active' : '' ?>">
              <span>Availability</span><i class="ri-arrow-up-s-line"></i>
            </button>
            <div class="sf-group-body filter-accordion-body<?= $inStockOnly ? ' active' : '' ?>">
              <label class="sf-check">
                <input type="checkbox" name="in_stock" value="1" class="js-filter-auto"<?= $inStockOnly ? ' checked' : '' ?> />
                <span class="sf-check-mark"></span>In stock only
              </label>
            </div>
          </div>
        </div>

        <!-- Small screens (and no-JS): choices are applied with this button. -->
        <div class="sf-foot">
          <button type="submit" class="sf-apply">View results</button>
        </div>
      </form>
    </aside>

    <main class="shop-results">
      <div class="shop-toolbar">
        <span class="shop-count"><?= count($products) ?> <?= count($products) === 1 ? 'product' : 'products' ?></span>
        <div class="shop-toolbar-right">
          <button type="button" class="shop-filter-btn" id="filterOpenBtn">
            <i class="ri-equalizer-line"></i> Filters
          </button>
          <!-- Sort keeps the current filters by carrying them as hidden fields. -->
          <form method="GET" action="<?= url('views/all_products.php') ?>" class="shop-sort">
            <?php if ($section !== 'all'): ?><input type="hidden" name="section" value="<?= e($section) ?>" /><?php endif; ?>
            <?php foreach ($types as $t): ?><input type="hidden" name="type[]" value="<?= (int) $t ?>" /><?php endforeach; ?>
            <?php if ($minPrice > 0): ?><input type="hidden" name="min" value="<?= $minPrice ?>" /><?php endif; ?>
            <?php if ($maxPrice < $priceCeiling): ?><input type="hidden" name="max" value="<?= $maxPrice ?>" /><?php endif; ?>
            <?php if ($inStockOnly): ?><input type="hidden" name="in_stock" value="1" /><?php endif; ?>
            <label for="shopSortSelect" class="visually-hidden">Sort by</label>
            <select id="shopSortSelect" name="sort" class="shop-sort-select js-auto-submit">
              <?php foreach ($sorts as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= $sort === $key ? ' selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <noscript><button type="submit" class="btn btn-secondary btn-sm">Go</button></noscript>
          </form>
        </div>
      </div>

      <?php if ($hasFilters): ?>
        <div class="active-filters-summary shop-active-filters">
          <?php if ($section !== 'all'): ?>
            <a class="active-filter-tag" href="<?= e(shop_url($state, ['section' => 'all'], $priceCeiling)) ?>"><?= e($sections[$section]) ?> <i class="ri-close-line"></i></a>
          <?php endif; ?>
          <?php foreach ($types as $t): ?>
            <a class="active-filter-tag" href="<?= e(shop_url($state, ['type' => array_diff($types, [$t])], $priceCeiling)) ?>"><?= e($catNames[$t] ?? '') ?> <i class="ri-close-line"></i></a>
          <?php endforeach; ?>
          <?php if ($minPrice > 0 || $maxPrice < $priceCeiling): ?>
            <a class="active-filter-tag" href="<?= e(shop_url($state, ['min' => 0, 'max' => $priceCeiling], $priceCeiling)) ?>"><?= money($minPrice) ?> - <?= money($maxPrice) ?> <i class="ri-close-line"></i></a>
          <?php endif; ?>
          <?php if ($inStockOnly): ?>
            <a class="active-filter-tag" href="<?= e(shop_url($state, ['in_stock' => 0], $priceCeiling)) ?>">In stock <i class="ri-close-line"></i></a>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if ($products): ?>
        <div class="products-grid">
          <?php foreach ($products as $product): ?>
            <?php require __DIR__ . '/layout/product_card.php'; ?>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="catalog-empty-state" style="text-align: center; padding: 60px 0;">
          <i class="ri-error-warning-line" style="font-size: 3rem; color: var(--text-light); opacity: 0.5; margin-bottom: 20px; display: block;"></i>
          <h3 style="font-family: var(--font-body); font-weight: 500; margin-bottom: 10px;">No matches found</h3>
          <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 25px;">Adjust your filters or price range.</p>
          <a class="btn btn-secondary" href="<?= url('views/all_products.php') ?>">Clear All Filters</a>
        </div>
      <?php endif; ?>
    </main>
  </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
