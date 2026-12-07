<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/SettingsController.php';

$festive = SettingsController::festiveForm();

$adminActions = '<a class="btn btn-secondary btn-sm" href="' . url('index.php') . '" target="_blank" rel="noopener"><i class="ri-external-link-line"></i> View shop</a>';
$adminTitle = 'Settings';
$adminTab = 'settings';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active">
  <section class="dash-card set-card">
    <form action="<?= url('actions/settings_action.php') ?>" method="POST" class="set-form">
      <?= csrf_field() ?>
      <div class="set-head">
        <div>
          <h2 class="set-title"><i class="ri-snowflake-line" aria-hidden="true"></i> Christmas theme</h2>
          <p class="set-lead">Dress the shop up for the season. The shop keeps its layout; only shoppers see the decorations, and the admin pages stay plain.</p>
        </div>
        <label class="set-switch">
          <input type="checkbox" name="festive_on" value="1" id="festiveOn"<?= $festive['on'] ? ' checked' : '' ?> />
          <span class="set-switch-track" aria-hidden="true"></span>
          <span class="set-switch-label"><?= $festive['on'] ? 'On' : 'Off' ?></span>
        </label>
      </div>

      <fieldset class="set-parts" id="festiveParts">
        <legend>Show</legend>
        <?php foreach (SettingsController::FESTIVE_PARTS as $key => [$label, $hint]): ?>
          <label class="adm-check">
            <input type="checkbox" name="festive_<?= e($key) ?>" value="1"<?= $festive[$key] ? ' checked' : '' ?> />
            <span><strong><?= e($label) ?></strong><small><?= e($hint) ?></small></span>
          </label>
        <?php endforeach; ?>

        <div class="set-field">
          <label for="festiveMessage">Message bar text</label>
          <input type="text" id="festiveMessage" name="festive_message" maxlength="<?= SettingsController::MESSAGE_MAX ?>" value="<?= e($festive['message']) ?>" placeholder="<?= e(SettingsController::DEFAULT_MESSAGE) ?>" />
          <small>Up to <?= SettingsController::MESSAGE_MAX ?> characters, e.g. your last order date for Christmas delivery. A "Build a gift box" link is added after it.</small>
        </div>

        <p class="set-note">Visitors who have "reduce motion" turned on in their phone or computer settings won't see the falling snow, and nothing else moves.</p>
      </fieldset>

      <button type="submit" class="btn btn-primary">Save</button>
    </form>
  </section>
</div>
<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
