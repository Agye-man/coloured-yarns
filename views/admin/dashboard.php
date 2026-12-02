<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/OrderController.php';
require_once APP_ROOT . '/controllers/ProductController.php';

$stats = (new OrderController())->getDashboardStats();
$lowStock = (new ProductController())->getLowStockProducts();
$firstName = explode(' ', (string) $_SESSION['customer_name'])[0];

$adminTitle = 'Dashboard Overview';
$adminTab = 'dashboard';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active">
  <div class="admin-welcome-card">
    <h1 style="margin-bottom: 8px;">Welcome Back, <?= e($firstName) ?></h1>
    <p style="margin: 0; max-width: 600px;">Monitor your sales, update stock, and move orders along from the Coloured Yarns staff dashboard.</p>
  </div>

  <div class="admin-stats-grid">
    <div class="admin-stat-card">
      <div class="stat-icon"><i class="ri-money-dollar-circle-line"></i></div>
      <div class="stat-info">
        <span class="stat-label">Revenue (last 24 hours)</span>
        <h3 class="stat-value"><?= money($stats['revenue_today']) ?></h3>
      </div>
    </div>
    <a class="admin-stat-card" href="<?= url('views/admin/orders.php?status=pending') ?>" style="color: inherit; text-decoration: none;">
      <div class="stat-icon"><i class="ri-shopping-cart-line"></i></div>
      <div class="stat-info">
        <span class="stat-label">Pending Orders</span>
        <h3 class="stat-value"><?= (int) $stats['pending_orders'] ?></h3>
      </div>
    </a>
    <div class="admin-stat-card">
      <div class="stat-icon"><i class="ri-alert-line"></i></div>
      <div class="stat-info">
        <span class="stat-label">Low Stock Items</span>
        <h3 class="stat-value"><?= count($lowStock) ?></h3>
      </div>
    </div>
  </div>

  <?php if ($lowStock): ?>
    <div class="admin-card stock-alerts-card" style="margin-top: 24px;">
      <h4 style="font-size: 0.78rem; font-weight: 600; color: var(--accent-terracotta); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 12px; display: flex; align-items: center; gap: 8px; margin-top: 0;">
        <i class="ri-error-warning-line"></i> Low Stock Alerts (Stock &lt; <?= LOW_STOCK_LIMIT ?>)
      </h4>
      <div class="admin-table-wrapper" style="border: 1px solid rgba(200, 75, 49, 0.15); margin-bottom: 0;">
        <table class="admin-table">
          <thead>
            <tr><th>Product</th><th>Category</th><th>Available Stock</th><th>Action</th></tr>
          </thead>
          <tbody>
            <?php foreach ($lowStock as $p): ?>
              <tr>
                <td>
                  <div style="display: flex; align-items: center; gap: 12px;">
                    <img class="admin-table-thumb" src="<?= e(product_img($p['product_image'])) ?>" alt="" />
                    <span style="font-weight: 600;"><?= e($p['product_title']) ?></span>
                  </div>
                </td>
                <td><?= e($p['cat_name']) ?></td>
                <td style="font-weight: 600; color: var(--accent-terracotta);"><?= (int) $p['product_stock'] ?></td>
                <td><a class="btn btn-secondary btn-sm" href="<?= url('views/admin/product.php?edit_id=' . (int) $p['product_id']) ?>">Restock</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
