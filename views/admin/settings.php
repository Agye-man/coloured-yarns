<?php
require_once __DIR__ . '/../../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/SettingsController.php';
require_once APP_ROOT . '/controllers/StoreListsController.php';

$festive = SettingsController::festiveForm();
$customPrices = SettingsController::customPricing();

// Delivery areas, with one empty row for adding a new one (save, and another appears).
$freeOver = StoreListsController::freeDeliveryOver();
$zoneRows = StoreListsController::zones();
$zoneRows[] = ['zone_id' => 0, 'zone_name' => '', 'zone_areas' => '', 'fee' => 0];

$adminActions = '<a class="btn btn-secondary btn-sm" href="' . url('index.php') . '" target="_blank" rel="noopener"><i class="ri-external-link-line"></i> View shop</a>';
$adminTitle = 'Settings';
$adminTab = 'settings';
require __DIR__ . '/../layout/admin_header.php';
?>
<div class="admin-tab-panel active set-page">
  <!-- Delivery areas and prices -->
  <section class="dash-card set-card" id="delivery">
    <form action="<?= url('actions/settings_action.php') ?>" method="POST" class="set-form" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="section" value="delivery" />
      <div class="set-head">
        <div>
          <h2 class="set-title"><i class="ri-truck-line" aria-hidden="true"></i> Delivery locations &amp; prices</h2>
          <p class="set-lead">Customers pick their location at checkout and pay its fee.</p>
        </div>
      </div>

      <div class="set-field set-field--inline">
        <label for="freeDeliveryOver">Free delivery on orders over (<?= e(CURRENCY_SYMBOL) ?>)</label>
        <input type="number" id="freeDeliveryOver" name="free_delivery_over" min="0" step="0.01" inputmode="decimal"
               value="<?= e(number_format($freeOver, 2, '.', '')) ?>" />
        <small>0 turns free delivery off.</small>
      </div>

      <div class="set-table" role="table" aria-label="Delivery locations">
        <div class="set-row set-row--head set-row--zone" role="row">
          <span>Location</span><span>Places it covers (optional)</span><span>Fee (<?= e(CURRENCY_SYMBOL) ?>)</span><span>Remove</span>
        </div>
        <?php foreach ($zoneRows as $i => $z): $isNew = (int) $z['zone_id'] === 0; ?>
          <div class="set-row set-row--zone<?= $isNew ? ' is-new' : '' ?>" role="row">
            <input type="hidden" name="zone_id[<?= $i ?>]" value="<?= (int) $z['zone_id'] ?>" />
            <input type="text" name="zone_name[<?= $i ?>]" maxlength="<?= StoreListsController::ZONE_NAME_MAX ?>" value="<?= e($z['zone_name']) ?>"
                   placeholder="<?= $isNew ? 'Add a location' : '' ?>" aria-label="Location name" />
            <input type="text" name="zone_areas[<?= $i ?>]" maxlength="<?= StoreListsController::ZONE_AREAS_MAX ?>" value="<?= e($z['zone_areas']) ?>"
                   placeholder="<?= $isNew ? 'e.g. Madina, Adenta' : '' ?>" aria-label="Places it covers" />
            <input type="number" name="zone_fee[<?= $i ?>]" min="0" step="0.01" inputmode="decimal" aria-label="Fee"
                   value="<?= $isNew ? '' : e(number_format((float) $z['fee'], 2, '.', '')) ?>" />
            <?php if ($isNew): ?>
              <span class="set-row-new">New</span>
            <?php else: ?>
              <label class="set-remove" title="Remove this location"><input type="checkbox" name="zone_remove[<?= $i ?>]" value="1" /><i class="ri-delete-bin-line"></i></label>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <p class="set-note">To add a location, fill in the last row and save.</p>

      <button type="submit" class="btn btn-primary">Save delivery prices</button>
    </form>
  </section>

  <!-- Custom order prices -->
  <section class="dash-card set-card" id="custom">
    <form action="<?= url('actions/settings_action.php') ?>" method="POST" class="set-form" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="section" value="custom" />
      <div class="set-head">
        <div>
          <h2 class="set-title"><i class="ri-scissors-cut-line" aria-hidden="true"></i> Custom order prices</h2>
          <p class="set-lead">A custom piece costs its shop price plus these extras. Customers see the price as they choose, and can pay straight away.</p>
        </div>
        <label class="set-switch">
          <input type="checkbox" name="custom_auto" value="1"<?= $customPrices['auto'] ? ' checked' : '' ?> />
          <span class="set-switch-track" aria-hidden="true"></span>
          <span class="set-switch-label"><?= $customPrices['auto'] ? 'On' : 'Off' ?></span>
        </label>
      </div>

      <div class="set-price-grid">
        <div class="set-field">
          <label for="customExtraColour">Different colour (+<?= e(CURRENCY_SYMBOL) ?>)</label>
          <input type="number" id="customExtraColour" name="custom_colour" min="0" max="<?= SettingsController::CUSTOM_MAX_EXTRA ?>" step="0.01" inputmode="decimal" required
                 value="<?= e(number_format($customPrices['colour'], 2, '.', '')) ?>" />
        </div>
        <div class="set-field">
          <label for="customExtraSize">A size we don't stock (+% of shop price)</label>
          <input type="number" id="customExtraSize" name="custom_size_pct" min="0" max="<?= SettingsController::CUSTOM_MAX_PCT ?>" step="0.01" inputmode="decimal" required
                 value="<?= e(rtrim(rtrim(number_format($customPrices['size_pct'], 2, '.', ''), '0'), '.')) ?>" />
        </div>
        <div class="set-field">
          <label for="customExtraMeasure">Made to measure (+<?= e(CURRENCY_SYMBOL) ?>)</label>
          <input type="number" id="customExtraMeasure" name="custom_measure" min="0" max="<?= SettingsController::CUSTOM_MAX_EXTRA ?>" step="0.01" inputmode="decimal" required
                 value="<?= e(number_format($customPrices['measure'], 2, '.', '')) ?>" />
        </div>
      </div>

      <div class="set-field set-field--lead">
        <label for="customLead">Usually ready in</label>
        <input type="text" id="customLead" name="custom_lead" required minlength="2" maxlength="60" value="<?= e($customPrices['lead']) ?>" placeholder="e.g. 2–3 weeks" />
        <small>Shown to the customer with the price.</small>
      </div>

      <p class="set-note">Made to measure replaces the size extra. Example: a <?= money(200) ?> piece in a different colour and a size we don't stock costs
        <?= money(200) ?> + <?= money($customPrices['colour']) ?> + <?= money(200 * $customPrices['size_pct'] / 100) ?> (<?= e(rtrim(rtrim(number_format($customPrices['size_pct'], 2, '.', ''), '0'), '.')) ?>%)
        = <?= money(200 + $customPrices['colour'] + 200 * $customPrices['size_pct'] / 100) ?>. You can still change a price or decline a request in Custom Orders before the customer pays.
        Turn this off to price every request by hand again.</p>

      <button type="submit" class="btn btn-primary">Save custom prices</button>
    </form>
  </section>

  <section class="dash-card set-card" id="festive">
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
