<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/CustomerController.php';

$search = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$customers = (new CustomerController())->getCustomersForAdmin($search);

$adminTitle = 'Customers';
$adminTab = 'customers';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active">
  <div class="adm-toolbar">
    <form class="search-input-wrapper" method="GET" action="<?= url('views/admin/customers.php') ?>" role="search">
      <i class="ri-search-line" aria-hidden="true"></i>
      <input type="search" name="q" value="<?= e($search) ?>" placeholder="Search by name, email or phone..." aria-label="Search customers" />
    </form>
    <span class="adm-toolbar-meta"><?= count($customers) ?> <?= count($customers) === 1 ? 'customer' : 'customers' ?><?= $search !== '' ? ' found' : '' ?></span>
  </div>

  <section class="dash-card" style="margin-top: 0;">
    <div class="dash-table-wrap">
      <table class="dash-table">
        <thead>
          <tr><th>Customer</th><th>Phone</th><th>Region</th><th>Joined</th><th class="num">Orders</th><th class="num">Spent</th><th>Last Order</th></tr>
        </thead>
        <tbody>
          <?php if (!$customers): ?>
            <tr><td colspan="7" class="dash-empty"><?= $search !== '' ? 'No customers match your search.' : 'No customers have signed up yet.' ?></td></tr>
          <?php endif; ?>
          <?php foreach ($customers as $c): ?>
            <tr>
              <td>
                <?= e($c['customer_name']) ?>
                <a class="dash-sub" href="mailto:<?= e($c['customer_email']) ?>"><?= e($c['customer_email']) ?></a>
              </td>
              <td><?= $c['customer_contact'] ? '<a class="dash-tel" href="tel:' . e($c['customer_contact']) . '">' . e($c['customer_contact']) . '</a>' : '-' ?></td>
              <td><?= e($c['customer_city'] ?: '-') ?></td>
              <td><?= e(date('d.m.Y', strtotime($c['created_at']))) ?></td>
              <td class="num">
                <?php if ((int) $c['order_count'] > 0): ?>
                  <a class="dash-ref" href="<?= url('views/admin/orders.php?q=' . urlencode($c['customer_name'])) ?>"><?= (int) $c['order_count'] ?></a>
                <?php else: ?>0<?php endif; ?>
              </td>
              <td class="num"><?= money($c['spent']) ?></td>
              <td><?= $c['last_order'] ? e(date('d.m.Y', strtotime($c['last_order']))) : '-' ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
  <p class="dash-footnote">Spent leaves out cancelled orders. The order link searches orders by the customer's name.</p>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
