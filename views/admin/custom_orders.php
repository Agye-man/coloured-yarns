<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/CustomOrderController.php';
require_once APP_ROOT . '/controllers/SettingsController.php';

$ctrl = new CustomOrderController();
$filters = ['all' => 'All', 'requested' => 'New', 'quoted' => 'Awaiting payment', 'ordered' => 'Ordered', 'declined' => 'Declined', 'cancelled' => 'Cancelled'];
$status = (string) ($_GET['status'] ?? 'all');
if (!array_key_exists($status, $filters)) {
    $status = 'all';
}
// ?tailor=N: one tailor's jobs (linked from the Tailors page).
require_once APP_ROOT . '/controllers/TailorController.php';
$tailorId = int_param($_GET, 'tailor');
$tailor = $tailorId ? (new TailorController())->getById($tailorId) : null;
$tailorId = $tailor ? $tailorId : 0;
$requests = $ctrl->getAll($status, $tailorId);
$counts = $ctrl->countByStatus();

$adminTitle = 'Custom Orders';
$adminTab = 'custom';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active">
  <div class="admin-panel-header">
    <h3 class="visually-hidden">Custom Orders</h3>
  </div>
  <?php if (SettingsController::customPricing()['auto']): ?>
    <p class="admin-intro-text">Customers asking for a piece in another colour or size, or made to their measurements. The price is worked out from your <a href="<?= url('views/admin/settings.php#custom') ?>">custom order prices</a> and they pay straight away. Once paid, open the request to give it to a tailor.</p>
  <?php else: ?>
    <p class="admin-intro-text">Customers asking for a piece in another colour or size, or made to their measurements. Open a <strong>New</strong> request to send a price and ready-by time and give it to a tailor; the customer then pays from their account.</p>
  <?php endif; ?>

  <div class="admin-control-bar orders-control-bar">
    <div class="orders-status-filters">
      <?php foreach ($filters as $key => $label): ?>
        <a class="filter-pill<?= $status === $key ? ' active' : '' ?>" href="<?= url('views/admin/custom_orders.php' . (($q = http_build_query(array_filter(['status' => $key === 'all' ? null : $key, 'tailor' => $tailorId ?: null]))) ? '?' . $q : '')) ?>">
          <?= e($label) ?> <span class="filter-count"><?= (int) $counts[$key] ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if ($tailor): ?>
    <p class="ct-filter-note"><i class="ri-user-line" aria-hidden="true"></i> Showing jobs given to <strong><?= e($tailor['tailor_name']) ?></strong> &middot; <a href="<?= url('views/admin/custom_orders.php' . ($status !== 'all' ? '?status=' . $status : '')) ?>">Show everyone's</a></p>
  <?php endif; ?>

  <div class="admin-table-wrapper">
    <table class="admin-table">
      <thead>
        <tr><th>#</th><th>Sent</th><th>Customer</th><th>Piece</th><th>Asked for</th><th>Tailor</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (!$requests): ?>
          <tr><td colspan="8" style="text-align: center;" class="placeholder-text">No custom orders found.</td></tr>
        <?php endif; ?>
        <?php foreach ($requests as $r): ?>
          <tr>
            <td style="font-weight: 600; font-family: monospace;"><?= (int) $r['request_id'] ?></td>
            <td><?= e(date('M j, Y', strtotime($r['created_at']))) ?></td>
            <td style="font-weight: 500;"><?= e($r['customer_name']) ?></td>
            <td>
              <div style="display: flex; align-items: center; gap: 12px;">
                <img class="admin-table-thumb" src="<?= e(product_img($r['product_image'])) ?>" alt="" />
                <span><?= e($r['product_title']) ?><?= (int) $r['qty'] > 1 ? ' &times; ' . (int) $r['qty'] : '' ?></span>
              </div>
            </td>
            <td class="admin-custom-asked"><?= e(implode(' · ', array_map(fn ($k, $v) => $k . ': ' . $v, array_keys(CustomOrderController::spec($r)), CustomOrderController::spec($r)))) ?></td>
            <td><?= $r['tailor_name'] ? e($r['tailor_name']) : '<span class="ct-unassigned">Not given</span>' ?></td>
            <td>
              <?php [$nowLabel, $nowClass] = CustomOrderController::currentStatus($r, true); ?>
              <span class="badge-status <?= e($nowClass) ?>"><?= e($nowLabel) ?></span>
              <?php if ($r['order_ref']): ?><div class="admin-custom-ref">#<?= e($r['order_ref']) ?></div><?php endif; ?>
            </td>
            <td><a class="btn btn-<?= $r['status'] === 'requested' ? 'primary' : 'secondary' ?> btn-sm" href="<?= url('views/admin/custom_order.php?id=' . (int) $r['request_id']) ?>"><?= $r['status'] === 'requested' ? 'Send Quote' : ($r['status'] === 'ordered' && !in_array($r['order_status'], ['delivered', 'cancelled'], true) ? 'Manage' : 'View') ?></a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
