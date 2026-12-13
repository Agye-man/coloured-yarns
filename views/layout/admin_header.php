<?php
/**
 * Admin layout top half. Every admin view calls require_admin() BEFORE including this file.
 * Variables:
 *   $adminTitle    page heading
 *   $adminTab      'dashboard' | 'products' | 'stock' | 'categories' | 'collections' | 'orders' | 'custom' | 'tailors' | 'customers' | 'reports' | 'settings'
 *   $adminActions  optional HTML for the right side of the heading row (e.g. the dashboard period filter)
 */
$adminTitle = $adminTitle ?? 'Dashboard';
$adminTab = $adminTab ?? 'dashboard';
$adminActions = $adminActions ?? '';

function admin_nav(string $tab, string $active): string
{
    return $tab === $active ? ' active' : '';
}

// Small count next to "Custom Orders" while requests are waiting for a quote.
require_once APP_ROOT . '/classes/CustomOrderClass.php';
$adminCustomWaiting = (new CustomOrderClass())->countByStatus()['requested'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($adminTitle) ?> | Coloured Yarns Admin</title>
  <link rel="icon" type="image/png" href="<?= asset('images/logo/favicon-64.png') ?>" />
  <link rel="apple-touch-icon" href="<?= asset('images/logo/favicon-180.png') ?>" />
  <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet" />
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>" />
  <link rel="stylesheet" href="<?= asset('css/additions.css') ?>" />
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>" />
</head>
<body class="admin-theme" data-base-url="<?= e(BASE_URL) ?>">
  <div class="admin-layout">
    <aside class="admin-sidebar">
      <a class="admin-brand" href="<?= url('views/admin/dashboard.php') ?>" aria-label="<?= e(SHOP_NAME) ?> admin">
        <?= brand_logo('Admin') ?>
      </a>
      <button type="button" class="admin-menu-toggle" aria-expanded="false" aria-controls="adminMenu" data-admin-menu>
        <i class="ri-menu-line" aria-hidden="true"></i> Menu
      </button>

      <div class="admin-menu" id="adminMenu">
      <nav class="admin-nav-menu" aria-label="Admin">
        <a class="admin-nav-item<?= admin_nav('dashboard', $adminTab) ?>" href="<?= url('views/admin/dashboard.php') ?>">Dashboard</a>
        <?php $inProducts = in_array($adminTab, ['products', 'stock', 'categories', 'collections'], true); ?>
        <div class="admin-nav-group<?= $inProducts ? ' open' : '' ?>">
          <a class="admin-nav-item<?= $inProducts ? ' active' : '' ?>" href="<?= url('views/admin/products.php') ?>">Products</a>
          <div class="admin-subnav">
            <a class="admin-subnav-item<?= admin_nav('products', $adminTab) ?>" href="<?= url('views/admin/products.php') ?>">All Products</a>
            <a class="admin-subnav-item<?= admin_nav('stock', $adminTab) ?>" href="<?= url('views/admin/stock.php') ?>">Stock</a>
            <a class="admin-subnav-item<?= admin_nav('categories', $adminTab) ?>" href="<?= url('views/admin/categories.php') ?>">Categories</a>
            <a class="admin-subnav-item<?= admin_nav('collections', $adminTab) ?>" href="<?= url('views/admin/collections.php') ?>">Collections</a>
          </div>
        </div>
        <a class="admin-nav-item<?= admin_nav('orders', $adminTab) ?>" href="<?= url('views/admin/orders.php') ?>">Orders</a>
        <a class="admin-nav-item<?= admin_nav('custom', $adminTab) ?>" href="<?= url('views/admin/custom_orders.php') ?>">
          Custom Orders<?php if ($adminCustomWaiting > 0): ?> <span class="admin-nav-count" title="Waiting for a quote"><?= (int) $adminCustomWaiting ?></span><?php endif; ?>
        </a>
        <a class="admin-nav-item<?= admin_nav('tailors', $adminTab) ?>" href="<?= url('views/admin/tailors.php') ?>">Tailors</a>
        <a class="admin-nav-item<?= admin_nav('customers', $adminTab) ?>" href="<?= url('views/admin/customers.php') ?>">Customers</a>
        <a class="admin-nav-item<?= admin_nav('reports', $adminTab) ?>" href="<?= url('views/admin/reports.php') ?>">Reports</a>
        <a class="admin-nav-item<?= admin_nav('settings', $adminTab) ?>" href="<?= url('views/admin/settings.php') ?>">Settings</a>
      </nav>

      <div class="admin-sidebar-footer">
        <a href="<?= url('index.php') ?>" class="admin-footer-link">View Storefront</a>
        <a href="<?= url('logout.php') ?>" class="admin-footer-link">Sign Out</a>
      </div>
      </div>
    </aside>

    <main class="admin-main">
      <header class="admin-header">
        <h1 class="admin-page-title"><?= e($adminTitle) ?></h1>
        <div class="admin-header-actions">
          <?php if ($adminActions !== ''): ?>
            <?= $adminActions ?>
          <?php else: ?>
            <div class="admin-user-info">
              <span class="user-status"><?= e($_SESSION['customer_name'] ?? '') ?></span>
              <span class="user-role">Administrator</span>
            </div>
          <?php endif; ?>
        </div>
      </header>

      <div class="admin-content">
