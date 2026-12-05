<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/ProductController.php';

$productCtrl = new ProductController();
$categories = $productCtrl->getCategoriesWithCounts();

// Edit mode when ?edit_id=N is present, otherwise the form adds a new category.
$editId = int_param($_GET, 'edit_id');
$editing = $editId ? $productCtrl->getCategoryById($editId) : null;
if ($editId && $editing === null) {
    flash('error', 'Category not found.');
    redirect('views/admin/categories.php');
}
$isEdit = $editing !== null;
$nameValue = isset($_SESSION['old']['cat_name']) ? old('cat_name') : (string) ($editing['cat_name'] ?? '');

$adminTitle = 'Categories';
$adminTab = 'categories';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active">
  <?php require __DIR__ . '/../layout/admin_product_tabs.php'; ?>
  <div class="admin-panel-header">
    <h3 class="visually-hidden">Categories</h3>
    <span class="cat-total"><?= count($categories) ?> categor<?= count($categories) === 1 ? 'y' : 'ies' ?></span>
  </div>

  <div class="admin-card cat-form-card<?= $isEdit ? ' is-editing' : '' ?>" id="categoryForm">
    <h4 class="cat-form-title"><?= $isEdit ? 'Rename "' . e($editing['cat_name']) . '"' : 'Add a category' ?></h4>
    <form class="cat-form" action="<?= url($isEdit ? 'actions/update_category_action.php' : 'actions/add_category_action.php') ?>" method="POST" novalidate>
      <?= csrf_field() ?>
      <?php if ($isEdit): ?>
        <input type="hidden" name="cat_id" value="<?= (int) $editing['cat_id'] ?>" />
      <?php endif; ?>
      <div class="form-group-admin cat-form-field">
        <label for="catNameInput">Category name *</label>
        <input type="text" id="catNameInput" name="cat_name" required minlength="2" maxlength="100"
               placeholder="e.g. Head Wraps" value="<?= e($nameValue) ?>"<?= $isEdit ? ' autofocus' : '' ?> />
      </div>
      <div class="cat-form-buttons">
        <button type="submit" class="btn btn-primary btn-sm">
          <i class="<?= $isEdit ? 'ri-save-line' : 'ri-add-line' ?>"></i> <?= $isEdit ? 'Save name' : 'Add category' ?>
        </button>
        <?php if ($isEdit): ?>
          <a class="btn btn-secondary btn-sm" href="<?= url('views/admin/categories.php') ?>">Cancel</a>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <div class="admin-table-wrapper">
    <table class="admin-table">
      <thead>
        <tr><th>Category</th><th>Products</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if (!$categories): ?>
          <tr><td colspan="3" style="text-align: center;" class="placeholder-text">No categories yet. Add the first one above.</td></tr>
        <?php endif; ?>
        <?php foreach ($categories as $cat):
            $catId = (int) $cat['cat_id'];
            $count = (int) $cat['product_count'];
            $isAccessories = $catId === ACCESSORIES_CAT_ID;
            $canDelete = $count === 0 && !$isAccessories;
        ?>
          <tr<?= $isEdit && $catId === (int) $editing['cat_id'] ? ' class="cat-row-editing"' : '' ?>>
            <td style="font-weight: 600;">
              <?= e($cat['cat_name']) ?>
              <?php if ($isAccessories): ?>
                <span class="cat-tag" title="Shown as the Accessories tab in the shop">Shop tab</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if ($count > 0): ?>
                <a class="cat-count-link" href="<?= url('views/all_products.php?type[]=' . $catId) ?>" target="_blank" rel="noopener" title="See these products in the shop">
                  <?= $count ?> product<?= $count === 1 ? '' : 's' ?>
                </a>
              <?php else: ?>
                <span class="placeholder-text">None</span>
              <?php endif; ?>
            </td>
            <td>
              <div class="admin-actions">
                <a class="btn-action edit" href="<?= url('views/admin/categories.php?edit_id=' . $catId) ?>#categoryForm" title="Rename category"><i class="ri-edit-line"></i></a>
                <?php if ($canDelete): ?>
                  <form action="<?= url('actions/delete_category_action.php') ?>" method="POST" class="inline-form js-confirm" data-confirm="Delete the category &quot;<?= e($cat['cat_name']) ?>&quot;?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="cat_id" value="<?= $catId ?>" />
                    <button type="submit" class="btn-action delete" title="Delete category"><i class="ri-delete-bin-line"></i></button>
                  </form>
                <?php else: ?>
                  <span class="btn-action is-disabled" title="<?= e($isAccessories ? 'Used by the shop\'s Accessories tab, so it can\'t be deleted' : 'Move its products to another category before deleting') ?>"><i class="ri-delete-bin-line"></i></span>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="cat-note">A category can only be deleted once no products use it. To move a product, edit it on the Products page and pick a new category.</p>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
