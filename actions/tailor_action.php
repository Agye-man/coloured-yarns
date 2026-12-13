<?php
/**
 * Tailors (views/admin/tailors.php). Posts an "op":
 *   save   - add a tailor, or update one when tailor_id is sent (with an optional photo)
 *   delete - remove a tailor who has never had a custom order
 */
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once __DIR__ . '/../core/upload.php';
require_once APP_ROOT . '/controllers/TailorController.php';

require_post();
verify_csrf();

$ctrl = new TailorController();
$op = (string) ($_POST['op'] ?? '');
$tailorId = int_param($_POST, 'tailor_id');
$existing = $tailorId > 0 ? $ctrl->getById($tailorId) : null;

if ($op === 'delete') {
    $ok = $existing !== null && $ctrl->delete($tailorId);
    if ($ok) {
        delete_uploaded_image($existing['tailor_photo'], 'tailors');
    }
    flash($ok ? 'info' : 'error', $ok ? 'Tailor removed.' : 'A tailor with custom orders can\'t be removed. Untick "Taking new work" instead.');
    redirect('views/admin/tailors.php');
}

if ($op !== 'save') {
    redirect('views/admin/tailors.php');
}
if ($tailorId > 0 && $existing === null) {
    flash('error', 'Tailor not found.');
    redirect('views/admin/tailors.php');
}

$back = 'views/admin/tailors.php' . ($tailorId > 0 ? '?edit_id=' . $tailorId : '') . '#tailorForm';
['data' => $data, 'error' => $error] = $ctrl->readForm($_POST);
$fail = function (string $message) use ($data, $back): void {
    keep_old([
        'tailor_name'  => $data['name'],
        'tailor_phone' => $data['phone'],
        'tailor_notes' => (string) $data['notes'],
        'is_active'    => (string) $data['active'],
        'cat_ids'      => $data['cat_ids'],
    ]);
    flash('error', $message, 'tailorForm');   // top of the form being saved
    redirect($back);
};
if ($error !== null) {
    $fail($error);
}

// Photo: a new upload replaces the old one; "remove photo" clears it; otherwise the current one stays.
$upload = save_uploaded_image('tailor_photo', 'tailors');
if (!$upload['ok']) {
    $fail($upload['error']);
}
$oldPhoto = $existing['tailor_photo'] ?? null;
$removePhoto = !empty($_POST['remove_photo']);
$data['photo'] = $upload['file'] ?? ($removePhoto ? null : $oldPhoto);

if ($tailorId > 0) {
    $ctrl->update($tailorId, $data);
    flash('success', $data['name'] . ' was updated.');
} else {
    $ctrl->add($data);
    flash('success', $data['name'] . ' was added to your tailors.');
}
if ($oldPhoto !== null && $data['photo'] !== $oldPhoto) {
    delete_uploaded_image($oldPhoto, 'tailors');
}
redirect('views/admin/tailors.php');
