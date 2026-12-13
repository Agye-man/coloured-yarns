<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/TailorController.php';

$ctrl = new TailorController();
$tailors = $ctrl->getAll();
$specialtyOptions = $ctrl->getSpecialtyOptions();

// Edit mode when ?edit_id=N is present, otherwise the form adds a new tailor.
$editId = int_param($_GET, 'edit_id');
$editing = $editId ? $ctrl->getById($editId) : null;
if ($editId && $editing === null) {
    flash('error', 'Tailor not found.');
    redirect('views/admin/tailors.php');
}
$isEdit = $editing !== null;

// Form values: last failed submit first, then the tailor being edited, then blanks.
$hasOld = isset($_SESSION['old']['tailor_name']);
$val = [
    'name'    => $hasOld ? old('tailor_name') : (string) ($editing['tailor_name'] ?? ''),
    'phone'   => $hasOld ? old('tailor_phone') : (string) ($editing['tailor_phone'] ?? ''),
    'notes'   => $hasOld ? old('tailor_notes') : (string) ($editing['tailor_notes'] ?? ''),
    'active'  => $hasOld ? old('is_active') === '1' : (bool) ($editing['is_active'] ?? true),
    'cat_ids' => $hasOld ? array_map('intval', (array) ($_SESSION['old']['cat_ids'] ?? [])) : ($editing['cat_ids'] ?? []),
];
$activeCount = count(array_filter($tailors, fn ($t) => (int) $t['is_active']));

$adminTitle = 'Tailors';
$adminTab = 'tailors';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active">
  <p class="admin-intro-text">The tailors who sew for Coloured Yarns and the kinds of clothing each one is best at. Give custom orders to a tailor from the custom order's page.</p>

  <div class="tl-layout">
    <section class="dash-card tl-form-card" id="tailorForm">
      <div class="dash-card-head">
        <h2 class="dash-card-title"><?= $isEdit ? 'Edit ' . e($editing['tailor_name']) : 'Add a tailor' ?></h2>
        <?php if ($isEdit): ?><a class="dash-card-link" href="<?= url('views/admin/tailors.php') ?>">Cancel</a><?php endif; ?>
      </div>
      <form action="<?= url('actions/tailor_action.php') ?>" method="POST" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="op" value="save" />
        <?php if ($isEdit): ?><input type="hidden" name="tailor_id" value="<?= (int) $editing['tailor_id'] ?>" /><?php endif; ?>

        <?php $photo = $isEdit ? tailor_img($editing['tailor_photo']) : ''; ?>
        <div class="tl-photo-field">
          <label class="tl-photo-zone image-upload-zone" title="Choose a photo">
            <input type="file" name="tailor_photo" class="js-image-input" accept="image/jpeg,image/png,image/gif,image/webp" />
            <img class="upload-preview<?= $photo !== '' ? ' show' : '' ?>" src="<?= e($photo) ?>" alt="" />
            <span class="tl-photo-empty"><i class="ri-camera-line" aria-hidden="true"></i></span>
          </label>
          <div class="tl-photo-text">
            <strong>Photo</strong>
            <small>A clear face photo, JPG, PNG or WEBP up to 5 MB.</small>
            <?php if ($photo !== ''): ?>
              <label class="tl-photo-remove"><input type="checkbox" name="remove_photo" value="1" /> Remove photo</label>
            <?php endif; ?>
          </div>
        </div>

        <div class="form-group-admin">
          <label for="tailorName">Name *</label>
          <input type="text" id="tailorName" name="tailor_name" required maxlength="100" placeholder="e.g. Ama Mensah" value="<?= e($val['name']) ?>" />
        </div>
        <div class="form-group-admin">
          <label for="tailorPhone">Phone (WhatsApp) *</label>
          <input type="tel" id="tailorPhone" name="tailor_phone" required maxlength="20" placeholder="e.g. 024 123 4567" value="<?= e($val['phone']) ?>" />
        </div>
        <fieldset class="form-group-admin tl-fieldset">
          <legend>Specialises in</legend>
          <div class="tl-chips">
            <?php foreach ($specialtyOptions as $cat): ?>
              <label class="tl-chip">
                <input type="checkbox" name="cat_ids[]" value="<?= (int) $cat['cat_id'] ?>"<?= in_array((int) $cat['cat_id'], $val['cat_ids'], true) ? ' checked' : '' ?> />
                <span><?= e($cat['cat_name']) ?></span>
              </label>
            <?php endforeach; ?>
          </div>
          <small class="tl-hint">Leave all unticked for a general tailor.</small>
        </fieldset>
        <div class="form-group-admin">
          <label for="tailorNotes">Notes</label>
          <textarea id="tailorNotes" name="tailor_notes" rows="2" maxlength="255" placeholder="e.g. Works from Kumasi. Best with Kente and structured jackets."><?= e($val['notes']) ?></textarea>
        </div>
        <label class="adm-check">
          <input type="checkbox" name="is_active" value="1"<?= $val['active'] ? ' checked' : '' ?> />
          <span><strong>Taking new work</strong><small>Untick to stop giving this tailor new custom orders.</small></span>
        </label>
        <button type="submit" class="btn btn-primary tl-submit"><?= $isEdit ? 'Save changes' : 'Add tailor' ?></button>
      </form>
    </section>

    <section class="dash-card tl-list-card">
      <div class="dash-card-head">
        <h2 class="dash-card-title">Our Tailors</h2>
        <span class="dash-card-meta"><?= $activeCount ?> taking work<?= count($tailors) > $activeCount ? ' · ' . (count($tailors) - $activeCount) . ' paused' : '' ?></span>
      </div>

      <?php if (!$tailors): ?>
        <p class="dash-empty">No tailors yet. Add the first one with the form.</p>
      <?php endif; ?>

      <ul class="tl-list">
        <?php foreach ($tailors as $t): $tid = (int) $t['tailor_id']; ?>
          <li class="tl-item<?= (int) $t['is_active'] ? '' : ' is-paused' ?><?= $isEdit && $tid === (int) $editing['tailor_id'] ? ' is-editing' : '' ?>">
            <?php if ($t['tailor_photo']): ?>
              <img class="tl-avatar" src="<?= e(tailor_img($t['tailor_photo'])) ?>" alt="<?= e($t['tailor_name']) ?>" />
            <?php else: ?>
              <div class="tl-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($t['tailor_name'], 0, 1))) ?></div>
            <?php endif; ?>
            <div class="tl-main">
              <div class="tl-name-row">
                <span class="tl-name"><?= e($t['tailor_name']) ?></span>
                <?php if (!(int) $t['is_active']): ?><span class="tl-paused">Paused</span><?php endif; ?>
              </div>
              <div class="tl-contact">
                <a href="tel:<?= e($t['tailor_phone']) ?>"><?= e($t['tailor_phone']) ?></a>
                &middot; <a href="https://wa.me/<?= e(TailorController::waNumber($t['tailor_phone'])) ?>" target="_blank" rel="noopener"><i class="ri-whatsapp-line" aria-hidden="true"></i> WhatsApp</a>
              </div>
              <div class="tl-tags">
                <?php if ($t['cat_names']): ?>
                  <?php foreach ($t['cat_names'] as $name): ?><span class="tl-tag"><?= e($name) ?></span><?php endforeach; ?>
                <?php else: ?>
                  <span class="tl-tag is-general">General tailoring</span>
                <?php endif; ?>
              </div>
              <?php if ($t['tailor_notes']): ?><p class="tl-notes"><?= e($t['tailor_notes']) ?></p><?php endif; ?>
            </div>
            <div class="tl-side">
              <a class="tl-jobs" href="<?= url('views/admin/custom_orders.php?tailor=' . $tid) ?>">
                <strong><?= (int) $t['open_jobs'] ?></strong>
                <span>open <?= (int) $t['open_jobs'] === 1 ? 'job' : 'jobs' ?></span>
              </a>
              <div class="admin-actions">
                <a class="btn-action edit" href="<?= url('views/admin/tailors.php?edit_id=' . $tid) ?>#tailorForm" title="Edit tailor"><i class="ri-edit-line"></i></a>
                <?php if ((int) $t['total_jobs'] === 0): ?>
                  <form action="<?= url('actions/tailor_action.php') ?>" method="POST" class="inline-form js-confirm" data-confirm-ok="Remove" data-confirm="Remove <?= e($t['tailor_name']) ?> from your tailors?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="delete" />
                    <input type="hidden" name="tailor_id" value="<?= $tid ?>" />
                    <button type="submit" class="btn-action delete" title="Remove tailor"><i class="ri-delete-bin-line"></i></button>
                  </form>
                <?php else: ?>
                  <span class="btn-action is-disabled" title="Has custom orders, so they can't be removed. Untick &quot;Taking new work&quot; instead."><i class="ri-delete-bin-line"></i></span>
                <?php endif; ?>
              </div>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
