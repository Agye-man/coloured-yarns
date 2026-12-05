<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/DashboardController.php';

$period = DashboardController::validPeriod((string) ($_GET['period'] ?? ''));
$dash = (new DashboardController())->getDashboard($period);
$chart = $dash['chart'];
$compare = 'vs previous ' . strtolower(str_replace('Last ', '', $dash['period_label']));

/** "↑ +5.3% vs previous 30 days" line under a figure. */
function stat_change(array $c, string $compare, string $noneText): string
{
    if ($c['dir'] === 'none') {
        return '<span class="stat-change is-muted">' . e($noneText) . '</span>';
    }
    if ($c['dir'] === 'new') {
        return '<span class="stat-change"><span class="is-up"><i class="ri-arrow-up-line" aria-hidden="true"></i> New</span> ' . e($compare) . '</span>';
    }
    if ($c['dir'] === 'flat') {
        return '<span class="stat-change"><span class="is-flat"><i class="ri-subtract-line" aria-hidden="true"></i> 0%</span> ' . e($compare) . '</span>';
    }
    $up = $c['dir'] === 'up';
    return '<span class="stat-change"><span class="' . ($up ? 'is-up' : 'is-down') . '">'
        . '<i class="' . ($up ? 'ri-arrow-up-line' : 'ri-arrow-down-line') . '" aria-hidden="true"></i> '
        . ($up ? '+' : '&minus;') . e(rtrim(rtrim(number_format($c['pct'], 1), '0'), '.')) . '%</span> ' . e($compare) . '</span>';
}

$statusIcons = [
    'pending'    => 'ri-time-line',
    'confirmed'  => 'ri-check-line',
    'dispatched' => 'ri-truck-line',
    'delivered'  => 'ri-checkbox-circle-line',
    'cancelled'  => 'ri-close-circle-line',
];
$bucketName = $period === '12m' ? 'month' : ($period === '90d' ? 'week' : 'day');

// Period filter, shown on the right of the page heading. It scopes every figure on the page.
ob_start();
?>
<form class="admin-period" method="GET" action="<?= url('views/admin/dashboard.php') ?>">
  <label for="dashPeriod" class="admin-period-label"><i class="ri-calendar-line" aria-hidden="true"></i> Period</label>
  <div class="admin-select">
    <select id="dashPeriod" name="period" class="js-autosubmit">
      <?php foreach (DashboardController::PERIODS as $key => $label): ?>
        <option value="<?= e($key) ?>"<?= $key === $period ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
  </div>
  <noscript><button type="submit" class="btn btn-secondary btn-sm">Apply</button></noscript>
</form>
<?php
$adminActions = ob_get_clean();
$adminTitle = 'Admin Dashboard';
$adminTab = 'dashboard';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active dash">

  <div class="dash-stats">
    <div class="dash-stat">
      <div class="dash-stat-head"><span>Total Sales</span><i class="ri-line-chart-line" aria-hidden="true"></i></div>
      <div class="dash-stat-value"><?= money($dash['sales']) ?></div>
      <?= stat_change($dash['sales_change'], $compare, 'No sales in this or the previous period') ?>
    </div>
    <div class="dash-stat">
      <div class="dash-stat-head"><span>Total Orders</span><i class="ri-archive-line" aria-hidden="true"></i></div>
      <div class="dash-stat-value"><?= number_format($dash['orders']) ?></div>
      <?= stat_change($dash['orders_change'], $compare, 'No orders in this or the previous period') ?>
    </div>
    <a class="dash-stat" href="<?= url('views/admin/products.php') ?>">
      <div class="dash-stat-head"><span>Total Products</span><i class="ri-shopping-bag-3-line" aria-hidden="true"></i></div>
      <div class="dash-stat-value"><?= number_format($dash['products']) ?></div>
      <?php if ($dash['low_stock']): ?>
        <span class="stat-change"><span class="is-down"><i class="ri-error-warning-line" aria-hidden="true"></i> <?= count($dash['low_stock']) ?></span> low on stock</span>
      <?php else: ?>
        <span class="stat-change"><span class="is-up"><i class="ri-check-line" aria-hidden="true"></i></span> All in stock</span>
      <?php endif; ?>
    </a>
    <a class="dash-stat" href="<?= url('views/admin/customers.php') ?>">
      <div class="dash-stat-head"><span>Total Customers</span><i class="ri-group-line" aria-hidden="true"></i></div>
      <div class="dash-stat-value"><?= number_format($dash['customers']) ?></div>
      <?php if ($dash['new_customers'] > 0): ?>
        <span class="stat-change"><span class="is-up"><i class="ri-arrow-up-line" aria-hidden="true"></i> <?= (int) $dash['new_customers'] ?> new</span> in the <?= e(strtolower($dash['period_label'])) ?></span>
      <?php else: ?>
        <span class="stat-change is-muted">No new sign-ups in the <?= e(strtolower($dash['period_label'])) ?></span>
      <?php endif; ?>
    </a>
  </div>
  <p class="dash-footnote">Sales and orders leave out cancelled orders.</p>

  <?php if ($dash['pending'] || $dash['custom_new'] || $dash['low_stock']): ?>
    <div class="dash-attention">
      <span class="dash-attention-title">Needs attention</span>
      <?php if ($dash['pending']): ?>
        <a href="<?= url('views/admin/orders.php?status=pending') ?>"><i class="ri-time-line" aria-hidden="true"></i> <?= (int) $dash['pending'] ?> <?= $dash['pending'] === 1 ? 'order' : 'orders' ?> to confirm</a>
      <?php endif; ?>
      <?php if ($dash['custom_new']): ?>
        <a href="<?= url('views/admin/custom_orders.php?status=requested') ?>"><i class="ri-scissors-cut-line" aria-hidden="true"></i> <?= (int) $dash['custom_new'] ?> custom <?= $dash['custom_new'] === 1 ? 'request' : 'requests' ?> to quote</a>
      <?php endif; ?>
      <?php if ($dash['low_stock']): ?>
        <a href="#lowStock"><i class="ri-error-warning-line" aria-hidden="true"></i> <?= count($dash['low_stock']) ?> low on stock</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <div class="dash-row">
    <section class="dash-card dash-chart-card">
      <div class="dash-card-head">
        <h2 class="dash-card-title">Sales Details</h2>
        <span class="dash-card-meta"><?= money($chart['total']) ?> &middot; <?= e($dash['period_label']) ?></span>
      </div>

      <div class="dash-chart" id="salesChart">
        <svg viewBox="0 0 <?= $chart['w'] ?> <?= $chart['h'] ?>" role="img" tabindex="0"
             aria-label="Sales per <?= $bucketName ?>, <?= e(strtolower($dash['period_label'])) ?>. Total <?= e(money($chart['total'])) ?>. Use the left and right arrow keys to read each <?= $bucketName ?>.">
          <defs>
            <linearGradient id="salesWash" x1="0" y1="0" x2="0" y2="1">
              <stop offset="0" stop-color="#1A1A1A" stop-opacity="0.10" />
              <stop offset="1" stop-color="#1A1A1A" stop-opacity="0" />
            </linearGradient>
          </defs>
          <?php foreach ($chart['ticks'] as $t): ?>
            <line class="dash-grid" x1="<?= $chart['left'] ?>" x2="<?= $chart['right'] ?>" y1="<?= $t['y'] ?>" y2="<?= $t['y'] ?>" />
            <text class="dash-axis" x="<?= $chart['left'] - 10 ?>" y="<?= $t['y'] + 4 ?>" text-anchor="end"><?= e($t['label']) ?></text>
          <?php endforeach; ?>
          <?php foreach ($chart['points'] as $p): if (!$p['show_axis']) continue; ?>
            <text class="dash-axis" x="<?= $p['x'] ?>" y="<?= $chart['base'] + 20 ?>" text-anchor="middle"><?= e($p['axis']) ?></text>
          <?php endforeach; ?>
          <path d="<?= e($chart['area']) ?>" fill="url(#salesWash)" />
          <path class="dash-line" d="<?= e($chart['line']) ?>" />
          <line class="dash-crosshair" x1="0" x2="0" y1="<?= $chart['top'] ?>" y2="<?= $chart['base'] ?>" />
          <circle class="dash-dot" r="5" cx="0" cy="0" />
          <rect class="dash-hit" x="<?= $chart['left'] - 10 ?>" y="0" width="<?= $chart['right'] - $chart['left'] + 20 ?>" height="<?= $chart['base'] ?>" />
        </svg>
        <div class="dash-tooltip" aria-hidden="true"><strong></strong><span></span></div>
        <script type="application/json" class="dash-chart-data"><?= json_encode(array_map(fn ($p) => [
            'x' => $p['x'], 'y' => $p['y'], 'label' => $p['label'], 'value' => money($p['value']),
        ], $chart['points']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
        <p class="visually-hidden dash-chart-live" aria-live="polite"></p>
      </div>

      <details class="dash-table-view">
        <summary>View as table</summary>
        <table>
          <thead><tr><th><?= ucfirst($bucketName) ?></th><th class="num">Sales</th></tr></thead>
          <tbody>
            <?php foreach ($chart['points'] as $p): ?>
              <tr><td><?= e($p['label']) ?></td><td class="num"><?= money($p['value']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </details>
    </section>

    <section class="dash-card">
      <div class="dash-card-head">
        <h2 class="dash-card-title">Popular Products</h2>
      </div>
      <?php if (!$dash['popular']): ?>
        <p class="dash-empty">Nothing sold in the <?= e(strtolower($dash['period_label'])) ?>.</p>
      <?php endif; ?>
      <ul class="dash-popular">
        <?php foreach ($dash['popular'] as $p): ?>
          <li>
            <img src="<?= e(product_img($p['product_image'])) ?>" alt="" />
            <div class="dash-popular-info">
              <?php if ($p['product_id'] !== null): ?>
                <a class="dash-popular-name" href="<?= url('views/admin/product.php?edit_id=' . (int) $p['product_id']) ?>"><?= e($p['product_title']) ?></a>
              <?php else: ?>
                <span class="dash-popular-name"><?= e($p['product_title']) ?></span>
              <?php endif; ?>
              <span class="dash-popular-sub"><?= (int) $p['pieces'] ?> <?= (int) $p['pieces'] === 1 ? 'sale' : 'sales' ?></span>
            </div>
            <div class="dash-popular-money">
              <strong><?= money($p['revenue']) ?></strong>
              <span>Revenue</span>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>

  <section class="dash-card">
    <div class="dash-card-head">
      <h2 class="dash-card-title">Recent Orders</h2>
      <a class="dash-card-link" href="<?= url('views/admin/orders.php') ?>">All orders <i class="ri-arrow-right-line" aria-hidden="true"></i></a>
    </div>
    <div class="dash-table-wrap">
      <table class="dash-table">
        <thead>
          <tr><th>Order</th><th>Customer</th><th>Order Date</th><th>Status</th><th class="num">Products</th><th class="num">Amount</th></tr>
        </thead>
        <tbody>
          <?php if (!$dash['recent']): ?>
            <tr><td colspan="6" class="dash-empty">No orders yet.</td></tr>
          <?php endif; ?>
          <?php foreach ($dash['recent'] as $o): ?>
            <tr>
              <td><a class="dash-ref" href="<?= url('views/admin/order.php?id=' . (int) $o['order_id']) ?>">#<?= e($o['order_ref']) ?></a></td>
              <td><?= e($o['ship_name']) ?></td>
              <td><?= e(date('d.m.Y', strtotime($o['order_date']))) ?></td>
              <td><span class="dash-status is-<?= e($o['order_status']) ?>"><i class="<?= $statusIcons[$o['order_status']] ?? 'ri-time-line' ?>" aria-hidden="true"></i> <?= e(ucfirst($o['order_status'])) ?></span></td>
              <td class="num"><?= (int) $o['item_count'] ?></td>
              <td class="num"><?= money($o['total']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <?php if ($dash['low_stock']): ?>
    <section class="dash-card" id="lowStock">
      <div class="dash-card-head">
        <h2 class="dash-card-title">Low Stock</h2>
        <span class="dash-card-meta">Fewer than <?= LOW_STOCK_LIMIT ?> left</span>
      </div>
      <div class="dash-table-wrap">
        <table class="dash-table">
          <thead><tr><th>Product</th><th>Category</th><th class="num">In Stock</th><th class="num"><span class="visually-hidden">Action</span></th></tr></thead>
          <tbody>
            <?php foreach ($dash['low_stock'] as $p): ?>
              <tr>
                <td>
                  <div class="dash-product-cell">
                    <img src="<?= e(product_img($p['product_image'])) ?>" alt="" />
                    <span><?= e($p['product_title']) ?></span>
                  </div>
                </td>
                <td><?= e($p['cat_name']) ?></td>
                <td class="num"><span class="dash-status is-cancelled"><i class="ri-error-warning-line" aria-hidden="true"></i> <?= (int) $p['product_stock'] ?></span></td>
                <td class="num"><a class="dash-card-link" href="<?= url('views/admin/product.php?edit_id=' . (int) $p['product_id']) ?>">Restock</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
