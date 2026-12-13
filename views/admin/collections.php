<?php
/**
 * Admin > Products > Collections: the groups of pieces shown on the shop's Collections page.
 * The list is at the top; the form below adds a new collection or edits the one chosen (?edit_id=N).
 */
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/CollectionController.php';

$ctrl = new CollectionController();
$collections = $ctrl->getAll();
$products = (new ProductController())->getProducts(['sort' => 'category']);
$productsById = array_column($products, null, 'product_id');

$editId = int_param($_GET, 'edit_id');
$editing = $editId ? $ctrl->getById($editId) : null;
if ($editId && $editing === null) {
    flash('error', 'Collection not found.');
    redirect('views/admin/collections.php');
}
$isEdit = $editing !== null;
$showForm = $isEdit || isset($_GET['new']) || isset($_SESSION['old']['name']) || !$collections;

// Form values: last failed submit first, then the collection being edited, then blanks.
$hasOld = isset($_SESSION['old']['name']);
$val = [
    'name'       => $hasOld ? old('name') : (string) ($editing['name'] ?? ''),
    'tagline'    => $hasOld ? old('tagline') : (string) ($editing['tagline'] ?? ''),
    'story'      => $hasOld ? old('story') : (string) ($editing['story'] ?? ''),
    'cloth_note' => $hasOld ? old('cloth_note') : (string) ($editing['cloth_note'] ?? ''),
    'sort_order' => $hasOld ? old('sort_order') : (string) ($editing['sort_order'] ?? ''),
    'visible'    => $hasOld ? old('is_visible') === '1' : (bool) ($editing['is_visible'] ?? true),
    'ids'        => $hasOld ? array_map('intval', (array) ($_SESSION['old']['product_ids'] ?? [])) : ($editing['product_ids'] ?? []),
];
// Picker order: the collection's pieces first (in their order), then everything else by category.
$picked = array_values(array_filter($val['ids'], fn ($id) => isset($productsById[$id])));
$pickerOrder = array_merge($picked, array_values(array_diff(array_map('intval', array_keys($productsById)), $picked)));

$adminTitle = 'Collections';
$adminTab = 'collections';
$adminActions = $showForm && !$isEdit ? '' : '<a class="btn btn-primary btn-sm" href="' . url('views/admin/collections.php?new=1') . '#collectionForm"><i class="ri-add-line"></i> New collection</a>';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active">
  <?php require __DIR__ . '/../layout/admin_product_tabs.php'; ?>
  <p class="admin-intro-text">Collections group pieces under a short story, and show on the shop's <a href="<?= url('views/collections.php') ?>" target="_blank" rel="noopener">Collections page</a>. A piece can be in more than one collection.</p>

  <?php if ($collections): ?>
    <section class="dash-card colx-list-card">
      <div class="dash-card-head">
        <h2 class="dash-card-title">Your collections</h2>
        <span class="dash-card-meta"><?= count(array_filter($collections, fn ($c) => (int) $c['is_visible'])) ?> showing in the shop</span>
      </div>
      <ul class="colx-list">
        <?php foreach ($collections as $n => $c): $cid = (int) $c['collection_id']; ?>
          <?php
            $thumbs = [];
            foreach (array_slice($c['product_ids'], 0, 3) as $pid) {
                if (isset($productsById[$pid])) $thumbs[] = $productsById[$pid]['product_image'];
            }
            $cover = CollectionController::coverUrl($c);
          ?>
          <li class="colx-item<?= (int) $c['is_visible'] ? '' : ' is-hidden' ?><?= $isEdit && $cid === (int) $editing['collection_id'] ? ' is-editing' : '' ?>">
            <span class="colx-order" title="Position on the page"><?= $n + 1 ?></span>
            <div class="colx-thumbs">
              <?php if ($cover !== ''): ?>
                <img src="<?= e($cover) ?>" alt="" class="colx-cover" />
              <?php else: ?>
                <?php foreach ($thumbs as $t): ?><img src="<?= e(product_img($t)) ?>" alt="" /><?php endforeach; ?>
              <?php endif; ?>
            </div>
            <div class="colx-main">
              <div class="colx-name-row">
                <span class="colx-name"><?= e($c['name']) ?></span>
                <?php if (!(int) $c['is_visible']): ?><span class="colx-hidden-tag">Hidden</span><?php endif; ?>
              </div>
              <span class="colx-meta"><?= (int) $c['product_count'] ?> <?= (int) $c['product_count'] === 1 ? 'piece' : 'pieces' ?><?= $c['tagline'] ? ' · ' . e($c['tagline']) : '' ?></span>
            </div>
            <div class="admin-actions">
              <?php if ((int) $c['is_visible'] && $c['product_count'] > 0): ?>
                <a class="btn-action" href="<?= e(CollectionController::url($c['slug'])) ?>" target="_blank" rel="noopener" title="View in the shop"><i class="ri-external-link-line"></i></a>
              <?php endif; ?>
              <a class="btn-action edit" href="<?= url('views/admin/collections.php?edit_id=' . $cid) ?>#collectionForm" title="Edit collection"><i class="ri-edit-line"></i></a>
              <form action="<?= url('actions/collection_action.php') ?>" method="POST" class="inline-form js-confirm" data-confirm-ok="Delete" data-confirm="Delete the collection &quot;<?= e($c['name']) ?>&quot;? The pieces stay in the shop.">
                <?= csrf_field() ?>
                <input type="hidden" name="op" value="delete" />
                <input type="hidden" name="collection_id" value="<?= $cid ?>" />
                <button type="submit" class="btn-action delete" title="Delete collection"><i class="ri-delete-bin-line"></i></button>
              </form>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>

  <?php if ($showForm): ?>
    <form id="collectionForm" class="pf colx-form" action="<?= url('actions/collection_action.php') ?>" method="POST" enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="op" value="save" />
      <?php if ($isEdit): ?><input type="hidden" name="collection_id" value="<?= (int) $editing['collection_id'] ?>" /><?php endif; ?>

      <div class="pf-layout colx-layout">
        <div class="pf-main">
          <section class="admin-card pf-card">
            <h2 class="pf-title"><?= $isEdit ? 'Edit ' . e($editing['name']) : 'New collection' ?></h2>
            <div class="form-group-admin">
              <label for="colName">Name *</label>
              <input type="text" id="colName" name="name" maxlength="<?= CollectionController::NAME_MAX ?>" required placeholder="e.g. Tie &amp; Dye" value="<?= e($val['name']) ?>" />
            </div>
            <div class="form-group-admin">
              <label for="colTagline">Tagline <span class="pf-opt">optional, one short line</span></label>
              <input type="text" id="colTagline" name="tagline" maxlength="<?= CollectionController::TAGLINE_MAX ?>" placeholder="e.g. Folded, bound and dipped by hand" value="<?= e($val['tagline']) ?>" />
            </div>
            <div class="form-group-admin">
              <label for="colStory">The story *</label>
              <textarea id="colStory" name="story" rows="5" maxlength="<?= CollectionController::STORY_MAX ?>" required placeholder="A few lines about the collection: what the pieces have in common, the inspiration, who it's for."><?= e($val['story']) ?></textarea>
            </div>
            <div class="form-group-admin">
              <label for="colNote">About the cloth <span class="pf-opt">optional, opens under the story</span></label>
              <textarea id="colNote" name="cloth_note" rows="4" maxlength="<?= CollectionController::NOTE_MAX ?>" placeholder="How the fabric is made, where it comes from, how to care for it."><?= e($val['cloth_note']) ?></textarea>
            </div>
          </section>

          <section class="admin-card pf-card">
            <h2 class="pf-title">Pieces in this collection <small data-pick-count></small></h2>
            <div class="colx-pick-tools">
              <input type="search" class="colx-pick-search" placeholder="Find a piece…" aria-label="Find a piece" data-pick-search />
              <label class="colx-pick-only"><input type="checkbox" data-pick-only /> Show chosen only</label>
            </div>
            <div class="colx-pick" data-pick>
              <?php foreach ($pickerOrder as $pid): $p = $productsById[$pid]; $on = in_array($pid, $val['ids'], true); ?>
                <label class="colx-pick-item<?= $on ? ' is-on' : '' ?>" data-pick-item data-name="<?= e(mb_strtolower($p['product_title'] . ' ' . $p['cat_name'])) ?>">
                  <input type="checkbox" name="product_ids[]" value="<?= (int) $pid ?>"<?= $on ? ' checked' : '' ?> />
                  <span class="colx-pick-img"><img src="<?= e(product_img($p['product_image'])) ?>" alt="" loading="lazy" /></span>
                  <span class="colx-pick-text">
                    <strong><?= e($p['product_title']) ?></strong>
                    <small><?= e($p['cat_name']) ?> · <?= money((float) $p['product_price']) ?></small>
                  </span>
                  <i class="ri-check-line colx-pick-tick" aria-hidden="true"></i>
                </label>
              <?php endforeach; ?>
            </div>
            <small class="pf-gallery-note">Chosen pieces show in the order they appear here; the ones already in the collection are listed first.</small>
          </section>
        </div>

        <div class="pf-side">
          <section class="admin-card pf-card">
            <h2 class="pf-title">Cover photo <small>optional</small></h2>
            <?php $cover = $isEdit ? CollectionController::coverUrl($editing) : ''; ?>
            <label class="image-upload-zone colx-cover-zone">
              <input type="file" name="cover_image" class="js-image-input" accept="image/jpeg,image/png,image/gif,image/webp" />
              <img class="upload-preview<?= $cover !== '' ? ' show' : '' ?>" src="<?= e($cover) ?>" alt="" />
              <span class="upload-zone-prompt"><i class="ri-image-add-line"></i> <?= $cover !== '' ? 'Change photo' : 'Choose a wide photo (JPG, PNG or WEBP, max 5 MB)' ?></span>
            </label>
            <?php if ($cover !== ''): ?>
              <label class="adm-check colx-remove-cover"><input type="checkbox" name="remove_cover" value="1" /><span><strong>Remove cover photo</strong></span></label>
            <?php endif; ?>
            <small class="pf-gallery-note">Without a cover, the shop shows the back photos of the first two pieces side by side. A landscape photo (4:3) works best.</small>
          </section>

          <section class="admin-card pf-card">
            <h2 class="pf-title">Show</h2>
            <label class="adm-check">
              <input type="checkbox" name="is_visible" value="1"<?= $val['visible'] ? ' checked' : '' ?> />
              <span><strong>Show in the shop</strong><small>Untick to hide it while you work on it.</small></span>
            </label>
            <div class="form-group-admin colx-order-field">
              <label for="colOrder">Position on the page <span class="pf-opt">1 = first</span></label>
              <input type="number" id="colOrder" name="sort_order" min="0" max="999" step="1" placeholder="Last" value="<?= e($val['sort_order']) ?>" />
            </div>
          </section>
        </div>
      </div>

      <div class="pf-savebar">
        <span class="pf-savebar-name"><?= $isEdit ? 'Editing <strong>' . e($editing['name']) . '</strong>' : 'New collection' ?></span>
        <a class="btn btn-secondary" href="<?= url('views/admin/collections.php') ?>">Cancel</a>
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save collection' : 'Create collection' ?></button>
      </div>
    </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
