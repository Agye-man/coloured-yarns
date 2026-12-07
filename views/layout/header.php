<?php
/**
 * Shared page header (View layout). Include after core.php.
 * Optional variables set by the page before including:
 *   $pageTitle  - text for <title>
 *   $activeNav  - 'home' | 'shop' | 'gift' | 'fabrics' | 'about' | 'contact'
 *   $pageCss    - extra stylesheets for this page only, e.g. ['css/giftbox.css']
 *   $bodyClass  - extra class on <body>
 * Also adds the Christmas decorations (lights here, snow and snowmen in footer.php) when they are on.
 */
require_once APP_ROOT . '/controllers/CartController.php';
require_once APP_ROOT . '/controllers/SettingsController.php';

$pageTitle = $pageTitle ?? 'Coloured Yarns and More | Handmade African Fashion & Accessories';
$activeNav = $activeNav ?? '';
$bodyClass = $bodyClass ?? '';
$pageCss = $pageCss ?? [];

// Christmas theme (switched on in Admin > Settings). Body classes let festive.css place each part.
$festive = SettingsController::festive();
if ($festive['on']) {
    $pageCss[] = 'css/festive.css';
    $bodyClass = trim($bodyClass . ' is-festive'
        . ($festive['bar'] ? ' xmas-has-bar' : '')
        . ($festive['lights'] ? ' xmas-decor' : ''));
}

$cartCtrl = new CartController();
$shopperId = current_customer_id();
$cartItems = $cartCtrl->getCartItems($shopperId, get_ip());
$cartCount = array_sum(array_column($cartItems, 'qty'));
$wishlistIds = $cartCtrl->getWishlistIds($shopperId, get_ip());
$firstName = is_logged_in() ? explode(' ', (string) $_SESSION['customer_name'])[0] : '';
$searchQuery = isset($_GET['q']) ? (string) $_GET['q'] : '';

function nav_active(string $name, string $active): string
{
    return $name === $active ? ' active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="Coloured Yarns and More - handmade everyday and occasion wear that blends African prints with modern tailoring, made in Accra, Ghana." />
  <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet" />
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>" />
  <link rel="stylesheet" href="<?= asset('css/additions.css') ?>" />
  <link rel="stylesheet" href="<?= asset('css/auth.css') ?>" />
  <link rel="stylesheet" href="<?= asset('css/shop.css') ?>" />
  <?php foreach ($pageCss as $css): ?>
    <link rel="stylesheet" href="<?= asset($css) ?>" />
  <?php endforeach; ?>
</head>
<body class="<?= e($bodyClass) ?>" data-base-url="<?= e(BASE_URL) ?>">

  <header class="header" id="mainHeader">
    <?php if ($festive['bar']): ?>
      <div class="xmas-bar">
        <i class="ri-snowflake-line" aria-hidden="true"></i>
        <span class="xmas-bar-text"><?= e($festive['message']) ?></span>
        <a class="xmas-bar-link" href="<?= url('views/gift_box.php') ?>">Build a gift box <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
        <i class="ri-snowflake-line" aria-hidden="true"></i>
      </div>
    <?php endif; ?>
    <form class="mobile-search-bar" id="mobileSearchBar" action="<?= url('views/search_results.php') ?>" method="GET" role="search" hidden>
      <i class="ri-search-line" aria-hidden="true"></i>
      <input type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="What are you looking for?" maxlength="100" required aria-label="Search products" />
      <button type="button" class="mobile-search-close" id="mobileSearchClose" aria-label="Close search"><i class="ri-close-line"></i></button>
    </form>
    <div class="container header-container">

      <div class="menu-toggle" id="menuToggleBtn">
        <i class="ri-menu-line"></i>
      </div>

      <a class="logo" href="<?= url('index.php') ?>">
        <div class="logo-name">COLOURED YARNS</div>
      </a>

      <nav class="nav-menu">
        <a href="<?= url('index.php') ?>" class="nav-link<?= nav_active('home', $activeNav) ?>">Home</a>
        <a href="<?= url('views/all_products.php') ?>" class="nav-link<?= nav_active('shop', $activeNav) ?>">Shop</a>
        <a href="<?= url('views/gift_box.php') ?>" class="nav-link<?= nav_active('gift', $activeNav) ?>">Gift Box</a>
        <a href="<?= url('views/fabrics.php') ?>" class="nav-link<?= nav_active('fabrics', $activeNav) ?>">Fabrics</a>
        <?php if (page_enabled('about')): ?>
          <a href="<?= url('views/about.php') ?>" class="nav-link<?= nav_active('about', $activeNav) ?>">About</a>
        <?php endif; ?>
        <?php if (page_enabled('contact')): ?>
          <a href="<?= url('views/contact.php') ?>" class="nav-link<?= nav_active('contact', $activeNav) ?>">Contact</a>
        <?php endif; ?>
      </nav>

      <div class="header-actions">
        <form class="header-searchbox" action="<?= url('views/search_results.php') ?>" method="GET" role="search">
          <button type="submit" class="header-searchbox-btn" aria-label="Search"><i class="ri-search-line"></i></button>
          <input type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="What are you looking for?" maxlength="100" required aria-label="Search products" />
        </form>

        <!-- Phones / tablets: the search box above is hidden, so a magnifier opens one under the header -->
        <button type="button" class="header-icon-link header-search-toggle" id="mobileSearchToggle" aria-label="Search" aria-controls="mobileSearchBar" aria-expanded="false">
          <i class="ri-search-line"></i>
        </button>

        <a href="<?= url('views/wishlist.php') ?>" class="header-icon-link header-wishlist-link" id="wishlistToggleBtn" title="Wishlist">
          <i class="<?= $wishlistIds ? 'ri-heart-fill' : 'ri-heart-line' ?>"></i>
        </a>

        <span class="header-icon-link" id="cartToggleBtn" title="Shopping Bag">
          <i class="ri-shopping-bag-line"></i>
          <?php if ($cartCount > 0): ?>
            <span class="cart-badge" id="cartBadgeCount"><?= (int) $cartCount ?></span>
          <?php endif; ?>
        </span>

        <div class="header-account-wrapper">
          <a href="<?= url(is_logged_in() ? 'views/account/my_account.php' : 'views/login.php') ?>" class="header-icon-link header-account-link" id="userAuthToggleBtn" title="Customer Account">
            <span class="header-account-icon">
              <i class="ri-user-3-line"></i>
            </span>
            <?php if (is_logged_in()): ?>
              <span class="header-welcome">
                <small>Welcome</small>
                <span class="header-welcome-name"><?= e($firstName) ?></span>
              </span>
            <?php endif; ?>
          </a>

          <div class="account-hover-dropdown" id="accountHoverDropdown">
            <?php if (!is_logged_in()): ?>
              <div>
                <div class="dropdown-title">Welcome</div>
                <div class="dropdown-subtitle">Sign in to manage your orders &amp; profile.</div>
                <a href="<?= url('views/login.php') ?>" class="btn-dropdown-primary">LOG IN</a>
                <div class="dropdown-footer">
                  New here? <a href="<?= url('views/register.php') ?>">Create an account</a>
                </div>
              </div>
            <?php else: ?>
              <div>
                <div class="dropdown-title">Hello, <?= e($firstName) ?></div>
                <div class="dropdown-subtitle"><?= is_admin() ? 'Staff account' : 'Member account' ?></div>
                <ul class="dropdown-menu-list">
                  <li class="dropdown-menu-item">
                    <a href="<?= url('views/account/my_account.php') ?>"><i class="ri-user-settings-line"></i> Profile Details</a>
                  </li>
                  <li class="dropdown-menu-item">
                    <a href="<?= url('views/account/my_account.php?tab=orders') ?>"><i class="ri-file-list-3-line"></i> Order History</a>
                  </li>
                  <?php if (is_admin()): ?>
                    <li class="dropdown-menu-item">
                      <a href="<?= url('views/admin/dashboard.php') ?>"><i class="ri-dashboard-line"></i> Staff Dashboard</a>
                    </li>
                  <?php endif; ?>
                </ul>
                <a href="<?= url('logout.php') ?>" class="btn-dropdown-signout">Sign Out</a>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <?php if ($festive['lights']): ?>
      <div class="xmas-roof" aria-hidden="true">
        <div class="xmas-snowline"></div>
        <div class="xmas-lights"><?php for ($b = 0; $b < 40; $b++): ?><i><b></b></i><?php endfor; ?></div>
        <div class="xmas-baubles">
          <?php foreach ([['l', 3, 46, 'red'], ['l', 7.5, 92, 'gold'], ['r', 3, 70, 'green'], ['r', 7.5, 38, 'red']] as [$side, $pos, $drop, $tone]): ?>
            <span class="xmas-bauble is-<?= $tone ?>" style="<?= $side === 'l' ? 'left' : 'right' ?>: <?= $pos ?>%; --drop: <?= $drop ?>px;"><b></b></span>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </header>

  <div id="storefrontView" class="view-panel">
