<?php
/**
 * Settings page (views/admin/settings.php). One form per section:
 *   section=delivery  delivery areas, their fees and the free-delivery amount
 *   section=custom    custom order prices (set extras and making time)
 *   (anything else)   Christmas theme switches and message
 */
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once APP_ROOT . '/controllers/SettingsController.php';
require_once APP_ROOT . '/controllers/StoreListsController.php';

require_post();
verify_csrf();

$section = (string) ($_POST['section'] ?? 'festive');

if ($section === 'delivery') {
    $error = StoreListsController::saveDelivery($_POST);
    flash($error ? 'error' : 'success', $error ?? 'Delivery locations and prices saved.', 'delivery');
    redirect('views/admin/settings.php#delivery');
}

if ($section === 'custom') {
    $error = SettingsController::saveCustomPricing($_POST);
    flash($error ? 'error' : 'success', $error ?? 'Custom order prices saved.', 'custom');
    redirect('views/admin/settings.php#custom');
}

SettingsController::saveFestive($_POST);
$on = SettingsController::festive()['on'];
flash('success', $on ? 'The Christmas theme is on in the shop.' : 'The Christmas theme is off.', 'festive');
redirect('views/admin/settings.php#festive');
