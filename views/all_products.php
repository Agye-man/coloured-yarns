<?php
require_once __DIR__ . '/../core/core.php';
require_once APP_ROOT . '/controllers/ProductController.php';

$productCtrl = new ProductController();
$categories = $productCtrl->getAllCategories();
$priceCeiling = $productCtrl->getPriceCeiling();

// ---- Read the filters from the URL ----
$sections = ['all' => 'All', 'women' => 'Women', 'men' => 'Men', 'accessories' => 'Accessories'];
$sorts = ['featured' => 'Featured', 'price-low-high' => 'Price: Low to High', 'price-high-low' => 'Price: High to Low', 'alpha-a-z' => 'Alphabetically: A-Z'];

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

$pageTitle = 'Shop | Coloured Yarns and More';
$activeNav = 'shop';
require __DIR__ . '/layout/header.php';
?>
<div class="page-container active" id="catalogPage">

  <div class="container shop-wide" style="padding-top: 30px; padding-bottom: 10px;">
    <div class="breadcrumb-container">
      <a href="<?= url('index.php') ?>" class="breadcrumb-link">HOME</a>
      <span class="breadcrumb-separator">›</span>
      <span class="breadcrumb-active">PRODUCTS</span>
    </div>
  </div>

  <div class="container shop-wide shop-layout">

    <!-- Left: Filter & Sort. A sidebar on desktop, a slide-in panel on small screens.
         It is a normal GET form, so every filtered view has its own link. -->
    <aside class="shop-filters drawer left" id="filterDrawer" aria-label="Filter and sort">
      <form method="GET" action="<?= url('views/all_products.php') ?>" class="shop-filters-form" id="shopFilterForm">
        <div class="sf-head">
          <h2 class="sf-title">Filter &amp; Sort</h2>
          <?php if ($hasFilters || $sort !== 'featured'): ?>
            <a class="sf-clear" href="<?= url('views/all_products.php') ?>">Clear All</a>
          <?php endif; ?>
          <button type="button" class="sf-close" id="filterDrawerCloseBtn" aria-label="Close filters"><i class="ri-close-line"></i></button>
        </div>

        <div class="sf-body">
          <div class="sf-group">
            <button type="button" class="sf-group-header filter-accordion-header active">
              <span>Sort By</span><i class="ri-arrow-up-s-line"></i>
            </button>
            <div class="sf-group-body filter-accordion-body active">
              <?php foreach ($sorts as $key => $label): ?>
                <label class="sf-radio">
                  <input type="radio" name="sort" value="<?= e($key) ?>" class="js-filter-auto"<?= $sort === $key ? ' checked' : '' ?> />
                  <span class="sf-radio-mark"></span><?= e($label) ?>
                </label>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="sf-group">
            <button type="button" class="sf-group-header filter-accordion-header<?= $section !== 'all' ? ' active' : '' ?>">
              <span>Category</span><i class="ri-arrow-up-s-line"></i>
            </button>
            <div class="sf-group-body filter-accordion-body<?= $section !== 'all' ? ' active' : '' ?>">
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
              <span>Product Type</span><i class="ri-arrow-up-s-line"></i>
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
                  <span><?= e(CURRENCY_SYMBOL) ?></span>
                  <input type="number" name="min" id="priceMinInput" value="<?= $minPrice ?>" min="0" max="<?= $priceCeiling ?>" class="js-filter-auto" aria-label="Minimum price" />
                </label>
                <span class="sf-price-divider">to</span>
                <label class="sf-price-input">
                  <span><?= e(CURRENCY_SYMBOL) ?></span>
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
        <button type="button" class="shop-filter-btn" id="filterOpenBtn">
          <i class="ri-equalizer-line"></i> Filter &amp; Sort
        </button>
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
