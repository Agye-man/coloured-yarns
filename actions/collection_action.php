<?php
/**
 * Collections (views/admin/collections.php). Posts an "op":
 *   save   - add a collection, or update one when collection_id is sent (with an optional cover photo)
 *   delete - remove a collection (its pieces stay in the shop)
 */
require_once __DIR__ . '/../core/core.php';
require_admin();
require_once __DIR__ . '/../core/upload.php';
require_once APP_ROOT . '/controllers/CollectionController.php';

require_post();
reject_oversized_upload();
verify_csrf();

$ctrl = new CollectionController();
$op = (string) ($_POST['op'] ?? '');
$collectionId = int_param($_POST, 'collection_id');
$existing = $collectionId > 0 ? $ctrl->getById($collectionId) : null;

if ($op === 'delete') {
    $ok = $existing !== null && $ctrl->delete($collectionId);
    if ($ok) {
        delete_uploaded_image($existing['cover_image'], 'collections');
    }
    flash($ok ? 'info' : 'error', $ok ? '"' . $existing['name'] . '" was deleted. Its pieces are still in the shop.' : 'Collection not found.');
    redirect('views/admin/collections.php');
}

if ($op !== 'save') {
    redirect('views/admin/collections.php');
}
if ($collectionId > 0 && $existing === null) {
    flash('error', 'Collection not found.');
    redirect('views/admin/collections.php');
}

$back = 'views/admin/collections.php' . ($collectionId > 0 ? '?edit_id=' . $collectionId : '?new=1') . '#collectionForm';
['data' => $data, 'error' => $error] = $ctrl->readForm($_POST, $collectionId);
$fail = function (string $message) use ($data, $back): void {
    keep_old([
        'name'        => $data['name'],
        'tagline'     => (string) $data['tagline'],
        'story'       => $data['story'],
        'cloth_note'  => (string) $data['cloth_note'],
        'sort_order'  => $data['sort_order'] ? (string) $data['sort_order'] : '',
        'is_visible'  => (string) $data['visible'],
        'product_ids' => $data['product_ids'],
    ]);
    flash('error', $message, 'collectionForm');   // top of the form being saved
    redirect($back);
};
if ($error !== null) {
    $fail($error);
}

// Cover: a new upload replaces the old one; "remove" clears it; otherwise the current one stays.
$upload = save_uploaded_image('cover_image', 'collections');
if (!$upload['ok']) {
    $fail($upload['error']);
}
$oldCover = $existing['cover_image'] ?? null;
$data['cover'] = $upload['file'] ?? (!empty($_POST['remove_cover']) ? null : $oldCover);

if ($collectionId > 0) {
    if (!$data['sort_order']) {
        $data['sort_order'] = (int) $existing['sort_order'];   // position left empty: keep it where it is
    }
    $ctrl->update($collectionId, $data);
    flash('success', '"' . $data['name'] . '" was saved.');
} else {
    $collectionId = $ctrl->add($data);
    flash('success', '"' . $data['name'] . '" was created' . ($data['visible'] ? ' and is showing in the shop.' : '. It\'s hidden until you tick "Show in the shop".'));
}
if ($oldCover !== null && $data['cover'] !== $oldCover) {
    delete_uploaded_image($oldCover, 'collections');
}
redirect('views/admin/collections.php');
