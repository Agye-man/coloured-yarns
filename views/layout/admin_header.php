<?php
/**
 * Admin layout top half. Every admin view calls require_admin() BEFORE including this file.
 * Variables: $adminTitle (heading), $adminTab ('dashboard' | 'products' | 'categories' | 'orders')
 */
$adminTitle = $adminTitle ?? 'Dashboard Overview';
$adminTab = $adminTab ?? 'dashboard';

function admin_nav(string $tab, string $active): string
{
    return $tab === $active ? ' active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($adminTitle) ?> | Coloured Yarns Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/remixicon@4.2.0/fonts/remixicon.css" rel="stylesheet" />
  <link rel="stylesheet" href="<?= asset('css/style.css') ?>" />
  <link rel="stylesheet" href="<?= asset('css/additions.css') ?>" />
</head>
<body class="admin-theme" data-base-url="<?= e(BASE_URL) ?>">
  <div class="admin-layout">
    <aside class="admin-sidebar">
      <div class="admin-sidebar-header">
        <div class="admin-brand">CY ADMIN</div>
        <div class="admin-badge">Staff</div>
      </div>

      <nav class="admin-nav-menu">
        <a class="admin-nav-item<?= admin_nav('dashboard', $adminTab) ?>" href="<?= url('views/admin/dashboard.php') ?>">
          <i class="ri-dashboard-line"></i> <span>Dashboard</span>
        </a>
        <?php $inProducts = in_array($adminTab, ['products', 'categories'], true); ?>
        <div class="admin-nav-group<?= $inProducts ? ' open' : '' ?>">
          <a class="admin-nav-item<?= $inProducts ? ' active' : '' ?>" href="<?= url('views/admin/products.php') ?>">
            <i class="ri-shirt-line"></i> <span>Products</span>
          </a>
          <div class="admin-subnav">
            <a class="admin-subnav-item<?= admin_nav('products', $adminTab) ?>" href="<?= url('views/admin/products.php') ?>">All Products</a>
            <a class="admin-subnav-item<?= admin_nav('categories', $adminTab) ?>" href="<?= url('views/admin/categories.php') ?>">Categories</a>
          </div>
        </div>
        <a class="admin-nav-item<?= admin_nav('orders', $adminTab) ?>" href="<?= url('views/admin/orders.php') ?>">
          <i class="ri-file-list-3-line"></i> <span>Orders</span>
        </a>
      </nav>

      <div class="admin-sidebar-footer">
        <a href="<?= url('index.php') ?>" class="admin-footer-link">
          <i class="ri-store-line"></i> <span>View Storefront</span>
        </a>
        <a href="<?= url('logout.php') ?>" class="admin-footer-link btn-logout">
          <i class="ri-logout-box-line"></i> <span>Secure Logout</span>
        </a>
      </div>
    </aside>

    <main class="admin-main">
      <header class="admin-header">
        <h2><?= e($adminTitle) ?></h2>
        <div class="admin-header-actions">
          <div class="admin-user-info">
            <span class="user-status"><?= e($_SESSION['customer_name'] ?? '') ?></span>
            <span class="user-role">Administrator</span>
          </div>
        </div>
      </header>

      <div class="admin-content">
