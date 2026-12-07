<?php
/**
 * Settings page (views/admin/settings.php): save the Christmas theme switches and message.
 */
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/SettingsController.php';

require_post();
verify_csrf();

SettingsController::saveFestive($_POST);
$on = SettingsController::festive()['on'];
flash('success', $on ? 'The Christmas theme is on in the shop.' : 'The Christmas theme is off.');
redirect('views/admin/settings.php');
