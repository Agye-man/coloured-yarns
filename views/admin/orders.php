<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/OrderController.php';

$orderCtrl = new OrderController();
$status = (string) ($_GET['status'] ?? 'all');
$search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$orders = $orderCtrl->getAllOrders($status, $search);
$counts = $orderCtrl->countByStatus();
$filters = ['all' => 'All', 'pending' => 'Pending', 'confirmed' => 'Confirmed', 'dispatched' => 'Dispatched', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'];
if ($counts['refund'] > 0 || $status === 'refund') {
    $filters['refund'] = 'Refund due';
}
if (!array_key_exists($status, $filters)) {
    $status = 'all';
}

$statusIcons = ['pending' => 'ri-time-line', 'confirmed' => 'ri-check-line', 'dispatched' => 'ri-truck-line', 'delivered' => 'ri-checkbox-circle-line', 'cancelled' => 'ri-close-circle-line'];
$adminTitle = 'Orders';
$adminTab = 'orders';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active">
  <div class="admin-panel-header">
    <h3 class="visually-hidden">Orders</h3>
  </div>

  <div class="admin-control-bar orders-control-bar">
    <form class="search-input-wrapper" method="GET" action="<?= url('views/admin/orders.php') ?>">
      <i class="ri-search-line"></i>
      <?php if ($status !== 'all'): ?><input type="hidden" name="status" value="<?= e($status) ?>" /><?php endif; ?>
      <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search orders by ref or customer name..." />
    </form>

    <div class="orders-status-filters">
      <?php foreach ($filters as $key => $label): ?>
        <a class="filter-pill<?= $status === $key ? ' active' : '' ?>" href="<?= url('views/admin/orders.php?' . http_build_query(array_filter(['status' => $key === 'all' ? null : $key, 'q' => $search ?: null]))) ?>">
          <?= e($label) ?> <span class="filter-count"><?= (int) $counts[$key] ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="admin-table-wrapper">
    <table class="admin-table ord-table">
      <thead>
        <tr><th>Ref</th><th>Date</th><th>Customer</th><th>Items</th><th>Total</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (!$orders): ?>
          <tr><td colspan="7" style="text-align: center;" class="placeholder-text">No orders found.</td></tr>
        <?php endif; ?>
        <?php foreach ($orders as $o): ?>
          <tr>
            <td class="ord-ref" style="font-weight: 600; font-family: monospace;">#<?= e($o['order_ref']) ?></td>
            <td class="ord-date"><?= e(date('M j, Y g:i A', strtotime($o['order_date']))) ?></td>
            <td class="ord-cust" style="font-weight: 500;"><?= e($o['ship_name']) ?></td>
            <td class="ord-items"><?= (int) $o['item_count'] ?> <?= (int) $o['item_count'] === 1 ? 'item' : 'items' ?></td>
            <td class="ord-total" style="font-weight: 600;"><?= money($o['total']) ?></td>
            <td class="ord-status"><span class="dash-status is-<?= e($o['order_status']) ?>"><i class="<?= $statusIcons[$o['order_status']] ?? 'ri-time-line' ?>" aria-hidden="true"></i> <?= e(ucfirst($o['order_status'])) ?></span>
              <?php if ($o['order_status'] === 'pending' && ($o['payment_status'] ?? '') === 'paid'): ?><small class="ord-paid-tag">Paid &middot; ready to pack</small><?php endif; ?>
              <?php if (is_pickup($o) && in_array($o['order_status'], ['pending', 'confirmed'], true)): ?><small class="ord-pickup-tag"><i class="ri-store-2-line" aria-hidden="true"></i> Store pickup</small><?php endif; ?>
              <?php if (OrderController::refundDue($o)): ?><small class="ord-refund-tag">Refund due &middot; <?= money($o['total']) ?></small>
              <?php elseif (($o['refund_status'] ?? 'none') === 'requested'): ?><small class="ord-paid-tag">Refund on its way</small>
              <?php elseif (($o['refund_status'] ?? 'none') === 'refunded'): ?><small class="ord-paid-tag">Refunded</small><?php endif; ?></td>
            <td class="ord-open"><a class="btn btn-secondary btn-sm" href="<?= url('views/admin/order.php?id=' . (int) $o['order_id']) ?>">Open</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
