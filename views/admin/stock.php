<?php
/**
 * Admin > Products > Stock: the stock sheet. Every product under its category, one column per size,
 * with a total per product, per category and overall. Change any number of cells and save them together,
 * or download the sheet as a CSV for Excel / Google Sheets.
 */
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/ProductController.php';

$sheet = (new ProductController())->getStockSheet();
$cols = $sheet['sizes'];
$colCount = count($cols) + 2;

$adminActions = '<a class="btn btn-secondary btn-sm" href="' . url('actions/export_stock_action.php') . '"><i class="ri-download-2-line"></i> Export to Excel (CSV)</a>';
$adminTitle = 'Stock';
$adminTab = 'stock';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active">
  <?php require __DIR__ . '/../layout/admin_product_tabs.php'; ?>

  <form id="stockSheetForm" class="stk-form js-stock-sheet" action="<?= url('actions/stock_sheet_action.php') ?>" method="POST" data-low="<?= LOW_STOCK_LIMIT ?>">
    <?= csrf_field() ?>

    <div class="admin-control-bar stk-bar">
      <div class="search-input-wrapper">
        <i class="ri-search-line"></i>
        <input type="search" id="stkSearch" placeholder="Find a product..." aria-label="Find a product" autocomplete="off" />
      </div>
      <label class="stk-lowonly">
        <input type="checkbox" id="stkLowOnly"<?= isset($_GET['low']) ? ' checked' : '' ?> />
        <span>Only pieces running low (under <?= LOW_STOCK_LIMIT ?> in a size)</span>
      </label>
      <p class="stk-summary"><?= (int) $sheet['products'] ?> products · <strong data-stk-grand><?= (int) $sheet['total'] ?></strong> pieces in stock</p>
    </div>

    <?php if (!$sheet['categories']): ?>
      <p class="stk-empty">No products yet. <a href="<?= url('views/admin/product.php') ?>">Add your first product</a>.</p>
    <?php else: ?>
      <div class="stk-wrap">
        <table class="stk-table">
          <thead>
            <tr>
              <th scope="col" class="stk-product">Product</th>
              <?php foreach ($cols as $size): ?><th scope="col" class="stk-num"><?= e($size) ?></th><?php endforeach; ?>
              <th scope="col" class="stk-num stk-total">Total</th>
            </tr>
          </thead>
          <?php foreach ($sheet['categories'] as $cat): ?>
            <tbody class="stk-cat" data-cat="<?= (int) $cat['cat_id'] ?>">
              <tr class="stk-cat-head">
                <th colspan="<?= $colCount ?>" scope="colgroup"><?= e($cat['cat_name']) ?> <span><?= count($cat['products']) ?> product<?= count($cat['products']) === 1 ? '' : 's' ?></span></th>
              </tr>
              <?php foreach ($cat['products'] as $p): $pid = (int) $p['product_id']; ?>
                <tr class="stk-row" data-name="<?= e(mb_strtolower($p['product_title'])) ?>">
                  <th scope="row" class="stk-product">
                    <a href="<?= url('views/admin/product.php?id=' . $pid) ?>" title="Edit <?= e($p['product_title']) ?>">
                      <img src="<?= e(product_img($p['product_image'])) ?>" alt="" loading="lazy" />
                      <span><?= e($p['product_title']) ?></span>
                    </a>
                  </th>
                  <?php foreach ($cols as $size): ?>
                    <?php if (array_key_exists($size, $p['sizes'])): $n = (int) $p['sizes'][$size]; ?>
                      <td class="stk-num">
                        <input type="number" class="stk-input<?= $n === 0 ? ' is-out' : ($n < LOW_STOCK_LIMIT ? ' is-low' : '') ?>"
                               name="stock[<?= $pid ?>][<?= e($size) ?>][<?= $n ?>]" value="<?= $n ?>" data-orig="<?= $n ?>" data-size="<?= e($size) ?>"
                               min="0" max="<?= ProductController::STOCK_SHEET_MAX ?>" step="1" inputmode="numeric"
                               aria-label="<?= e($p['product_title']) ?>, size <?= e($size) ?>" />
                      </td>
                    <?php else: ?>
                      <td class="stk-num stk-na" data-size="<?= e($size) ?>"><span aria-label="Not made in this size">–</span></td>
                    <?php endif; ?>
                  <?php endforeach; ?>
                  <td class="stk-num stk-total" data-stk-row-total><?= (int) $p['total'] ?></td>
                </tr>
              <?php endforeach; ?>
              <tr class="stk-cat-total">
                <th scope="row" class="stk-product"><?= e($cat['cat_name']) ?> total</th>
                <?php foreach ($cols as $size): ?><td class="stk-num" data-stk-col="<?= e($size) ?>"><?= (int) $cat['by_size'][$size] ?></td><?php endforeach; ?>
                <td class="stk-num stk-total" data-stk-cat-total><?= (int) $cat['total'] ?></td>
              </tr>
            </tbody>
          <?php endforeach; ?>
          <tfoot>
            <tr>
              <th scope="row" class="stk-product">All products</th>
              <?php foreach ($cols as $size): ?><td class="stk-num" data-stk-grand-col="<?= e($size) ?>"><?= (int) $sheet['by_size'][$size] ?></td><?php endforeach; ?>
              <td class="stk-num stk-total" data-stk-grand><?= (int) $sheet['total'] ?></td>
            </tr>
          </tfoot>
        </table>
      </div>

      <div class="stk-savebar">
        <p class="stk-hint">Type the number you have of each size. Enter moves down a row. A dash means the piece isn't made in that size; add sizes on the product's edit page.</p>
        <span class="stk-dirty" id="stkDirty" aria-live="polite">No changes yet</span>
        <button type="submit" class="btn btn-primary">Save stock</button>
      </div>
    <?php endif; ?>
  </form>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
