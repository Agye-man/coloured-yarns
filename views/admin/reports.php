<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/ReportsController.php';
require_once __DIR__ . '/../layout/admin_helpers.php';

$w = ReportsController::readPeriod($_GET);
if ($w['error'] !== null) {
    flash('error', $w['error']);
}
$report = (new ReportsController())->getReport($w);
$s = $report['summary'];
$chart = $report['chart'];
$periodQuery = ReportsController::periodQuery($w);
$compare = 'vs previous ' . ($w['period'] === 'custom' ? 'period' : strtolower(str_replace('Last ', '', $w['label'])));
$bucketName = count($w['buckets']) && str_starts_with($w['buckets'][0]['label'], 'Week') ? 'week'
    : (count($w['buckets']) && preg_match('/^[A-Z][a-z]+ \d{4}$/', $w['buckets'][0]['label']) ? 'month' : 'day');

/**
 * One breakdown as labelled bars (one colour, longest first) with the amount and share printed on each row.
 * $countKey/$countWord: the small count under the name, e.g. pieces or orders.
 */
function report_bars(array $rows, string $countKey, string $countWord, string $emptyText): string
{
    if (!$rows) {
        return '<p class="dash-empty">' . e($emptyText) . '</p>';
    }
    $html = '<ul class="rep-bars">';
    foreach ($rows as $r) {
        $n = (int) $r[$countKey];
        $html .= '<li title="' . e($r['name'] . ': ' . money($r['revenue']) . ', ' . $r['share'] . '% of sales') . '">'
            . '<div class="rep-bar-label"><span class="rep-bar-name">' . e($r['name']) . '</span>'
            . '<span class="rep-bar-count">' . $n . ' ' . e($countWord . ($n === 1 ? '' : 's')) . '</span></div>'
            . '<div class="rep-bar-track"><span class="rep-bar-fill" style="width: ' . max(0.8, (float) $r['bar']) . '%"></span></div>'
            . '<div class="rep-bar-value"><strong>' . money($r['revenue']) . '</strong><span>' . e(rtrim(rtrim(number_format($r['share'], 1), '0'), '.')) . '%</span></div>'
            . '</li>';
    }
    return $html . '</ul>';
}

// Heading row: the period picker (presets, or two dates)
ob_start();
?>
<form class="admin-period rep-period" method="GET" action="<?= url('views/admin/reports.php') ?>" id="repPeriodForm">
  <label for="repPeriod" class="admin-period-label"><i class="ri-calendar-line" aria-hidden="true"></i> Period</label>
  <div class="admin-select">
    <select id="repPeriod" name="period">
      <?php foreach (ReportsController::PERIODS as $key => $label): ?>
        <option value="<?= e($key) ?>"<?= $key === $w['period'] ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <i class="ri-arrow-down-s-line" aria-hidden="true"></i>
  </div>
  <div class="rep-dates" id="repDates"<?= $w['period'] === 'custom' ? '' : ' hidden' ?>>
    <label class="visually-hidden" for="repFrom">From</label>
    <input type="date" id="repFrom" name="from" value="<?= e($w['from_input']) ?>" max="<?= date('Y-m-d') ?>" />
    <span aria-hidden="true">–</span>
    <label class="visually-hidden" for="repTo">To</label>
    <input type="date" id="repTo" name="to" value="<?= e($w['to_input']) ?>" max="<?= date('Y-m-d') ?>" />
    <button type="submit" class="btn btn-primary btn-sm">Apply</button>
  </div>
  <noscript><button type="submit" class="btn btn-secondary btn-sm">Apply</button></noscript>
</form>
<?php
$adminActions = ob_get_clean();
$adminTitle = 'Sales Reports';
$adminTab = 'reports';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active dash rep">

  <p class="rep-range">
    <?= e($w['from']->format('j M Y')) ?> – <?= e($w['to']->modify('-1 day')->format('j M Y')) ?>
    <span>· compared with the <?= $w['from']->diff($w['to'])->days ?> days before</span>
  </p>

  <div class="dash-stats">
    <div class="dash-stat">
      <div class="dash-stat-head"><span>Total sales</span><i class="ri-line-chart-line" aria-hidden="true"></i></div>
      <div class="dash-stat-value"><?= money($s['sales']) ?></div>
      <?= stat_change($report['changes']['sales'], $compare, 'No sales in this or the previous period') ?>
    </div>
    <div class="dash-stat">
      <div class="dash-stat-head"><span>Orders</span><i class="ri-archive-line" aria-hidden="true"></i></div>
      <div class="dash-stat-value"><?= number_format($s['orders']) ?></div>
      <?= stat_change($report['changes']['orders'], $compare, 'No orders in this or the previous period') ?>
    </div>
    <div class="dash-stat">
      <div class="dash-stat-head"><span>Average order</span><i class="ri-shopping-basket-line" aria-hidden="true"></i></div>
      <div class="dash-stat-value"><?= money($report['aov']) ?></div>
      <?= stat_change($report['changes']['aov'], $compare, 'No orders to average') ?>
    </div>
    <div class="dash-stat">
      <div class="dash-stat-head"><span>Pieces sold</span><i class="ri-t-shirt-line" aria-hidden="true"></i></div>
      <div class="dash-stat-value"><?= number_format($s['pieces']) ?></div>
      <?= stat_change($report['changes']['pieces'], $compare, 'Nothing sold in this or the previous period') ?>
    </div>
  </div>

  <dl class="rep-makeup" aria-label="What the total sales are made of">
    <div><dt>Pieces</dt><dd><?= money($s['pieces_value']) ?></dd></div>
    <span aria-hidden="true">+</span>
    <div><dt>Gift wrapping</dt><dd><?= money($s['gift_wrap']) ?></dd></div>
    <span aria-hidden="true">+</span>
    <div><dt>Delivery fees</dt><dd><?= money($s['delivery']) ?></dd></div>
    <span aria-hidden="true">=</span>
    <div class="is-total"><dt>Total sales</dt><dd><?= money($s['sales']) ?></dd></div>
    <div class="rep-makeup-extra"><dt>Customers</dt><dd><?= number_format($s['customers']) ?></dd></div>
  </dl>
  <p class="dash-footnote">Sales leave out cancelled orders. The orders and order lines downloads include every status, with a Status column.</p>

  <div class="dash-row">
    <section class="dash-card dash-chart-card">
      <div class="dash-card-head">
        <h2 class="dash-card-title">Sales over time</h2>
        <span class="dash-card-meta">per <?= $bucketName ?> &middot; <?= e($w['label']) ?></span>
      </div>
      <div class="dash-chart" id="salesChart">
        <svg viewBox="0 0 <?= $chart['w'] ?> <?= $chart['h'] ?>" role="img" tabindex="0"
             aria-label="Sales per <?= $bucketName ?>, <?= e($w['label']) ?>. Total <?= e(money($chart['total'])) ?>. Use the left and right arrow keys to read each <?= $bucketName ?>.">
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

    <section class="dash-card rep-downloads">
      <div class="dash-card-head">
        <h2 class="dash-card-title">Download CSV</h2>
        <span class="dash-card-meta"><?= e($w['label']) ?></span>
      </div>
      <p class="rep-downloads-lead">Opens in Excel, Google Sheets or Numbers. Each file covers the period chosen above.</p>
      <ul class="rep-files">
        <?php foreach (ReportsController::EXPORTS as $type => [$name, $hint]): ?>
          <li>
            <a class="rep-file" href="<?= url('actions/export_report_action.php?type=' . $type . '&' . $periodQuery) ?>" download>
              <i class="ri-file-excel-2-line" aria-hidden="true"></i>
              <span><strong><?= e($name) ?></strong><small><?= e($hint) ?></small></span>
              <i class="ri-download-2-line rep-file-dl" aria-hidden="true"></i>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>

      <h3 class="rep-mini-title">Orders by status</h3>
      <ul class="rep-status">
        <?php foreach (['pending', 'confirmed', 'dispatched', 'delivered', 'cancelled'] as $st):
            $row = $report['status'][$st] ?? ['n' => 0, 'value' => 0.0]; ?>
          <li>
            <a href="<?= url('views/admin/orders.php?status=' . $st) ?>"><span class="dash-status is-<?= e($st) ?>"><?= e(ucfirst($st)) ?></span></a>
            <span class="rep-status-n"><?= $row['n'] ?></span>
            <span class="rep-status-v"><?= money($row['value']) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>

  <div class="dash-row rep-row">
    <section class="dash-card">
      <div class="dash-card-head"><h2 class="dash-card-title">Sales by category</h2><span class="dash-card-meta">Pieces only</span></div>
      <?= report_bars($report['category'], 'pieces', 'piece', 'Nothing sold in this period.') ?>
    </section>
    <section class="dash-card">
      <div class="dash-card-head"><h2 class="dash-card-title">How pieces were bought</h2><span class="dash-card-meta">Pieces only</span></div>
      <?= report_bars($report['kind'], 'pieces', 'piece', 'Nothing sold in this period.') ?>
    </section>
  </div>

  <div class="dash-row rep-row">
    <section class="dash-card">
      <div class="dash-card-head"><h2 class="dash-card-title">Sales by region</h2><span class="dash-card-meta">Order totals</span></div>
      <?= report_bars($report['region'], 'orders', 'order', 'No orders in this period.') ?>
    </section>
    <section class="dash-card">
      <div class="dash-card-head"><h2 class="dash-card-title">Payment method</h2><span class="dash-card-meta">Order totals</span></div>
      <?= report_bars($report['payment'], 'orders', 'order', 'No orders in this period.') ?>
    </section>
  </div>

  <section class="dash-card">
    <div class="dash-card-head">
      <h2 class="dash-card-title">Best sellers</h2>
      <a class="dash-card-link" href="<?= url('actions/export_report_action.php?type=products&' . $periodQuery) ?>" download>All products as CSV <i class="ri-download-2-line" aria-hidden="true"></i></a>
    </div>
    <div class="dash-table-wrap">
      <table class="dash-table">
        <thead>
          <tr><th>#</th><th>Product</th><th>Category</th><th class="num">Pieces</th><th class="num">Orders</th><th class="num">Sales</th><th class="num">Share</th></tr>
        </thead>
        <tbody>
          <?php if (!$report['products']): ?>
            <tr><td colspan="7" class="dash-empty">Nothing sold in this period.</td></tr>
          <?php endif; ?>
          <?php foreach ($report['products'] as $i => $p):
              $share = $s['pieces_value'] > 0 ? (float) $p['revenue'] / $s['pieces_value'] * 100 : 0; ?>
            <tr>
              <td class="rep-rank"><?= $i + 1 ?></td>
              <td>
                <div class="dash-product-cell">
                  <img src="<?= e(product_img($p['product_image'])) ?>" alt="" />
                  <?php if ($p['product_id'] !== null): ?>
                    <a class="dash-ref" href="<?= url('views/admin/product.php?edit_id=' . (int) $p['product_id']) ?>"><?= e($p['product_title']) ?></a>
                  <?php else: ?>
                    <span><?= e($p['product_title']) ?></span>
                  <?php endif; ?>
                </div>
              </td>
              <td><?= e($p['cat_name']) ?></td>
              <td class="num"><?= (int) $p['pieces'] ?></td>
              <td class="num"><?= (int) $p['orders'] ?></td>
              <td class="num"><?= money($p['revenue']) ?></td>
              <td class="num"><?= e(rtrim(rtrim(number_format($share, 1), '0'), '.')) ?>%</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
