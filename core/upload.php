<?php
/**
 * Image upload helper used by actions. Checks the real file type (not the browser's claim)
 * and the size before moving the file, as the lab requires.
 */

const UPLOAD_MAX_BYTES = 5 * 1024 * 1024; // 5 MB
const UPLOAD_ALLOWED_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
];

/**
 * Save an uploaded image into images/<folder>/.
 * Returns ['ok' => true, 'file' => 'name.ext'], ['ok' => true, 'file' => null] when no file was sent,
 * or ['ok' => false, 'error' => 'message'].
 */
function save_uploaded_image(string $field, string $folder): array
{
    $upload = $_FILES[$field] ?? null;
    if (!$upload || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'file' => null];
    }
    if ($upload['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'The image could not be uploaded. Please try again.'];
    }
    if ($upload['size'] > UPLOAD_MAX_BYTES) {
        return ['ok' => false, 'error' => 'Images must be 5 MB or smaller.'];
    }

    $type = (new finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
    if (!isset(UPLOAD_ALLOWED_TYPES[$type])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, GIF or WEBP images are allowed.'];
    }

    $name = uniqid('img_', true) . '.' . UPLOAD_ALLOWED_TYPES[$type];
    $name = str_replace('.', '', substr($name, 0, strrpos($name, '.'))) . '.' . UPLOAD_ALLOWED_TYPES[$type];
    $target = APP_ROOT . '/images/' . $folder . '/' . $name;

    if (!move_uploaded_file($upload['tmp_name'], $target)) {
        error_log('Could not move upload to ' . $target);
        return ['ok' => false, 'error' => 'The image could not be saved on the server.'];
    }
    return ['ok' => true, 'file' => $name];
}

/**
 * Save several images sent from one <input type="file" name="field[]" multiple>.
 * Returns ['ok' => true, 'files' => [...]] or ['ok' => false, 'error' => 'message']. When one
 * image fails, the ones already saved from this field are deleted again.
 */
function save_uploaded_images(string $field, string $folder, int $max): array
{
    $upload = $_FILES[$field] ?? null;
    if (!$upload || !is_array($upload['name'] ?? null)) {
        return ['ok' => true, 'files' => []];
    }
    $sent = [];
    foreach (array_keys($upload['name']) as $i) {
        if (($upload['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $sent[] = $i;
        }
    }
    if (count($sent) > $max) {
        return ['ok' => false, 'error' => $max > 0 ? 'You can add ' . $max . ' more photo' . ($max === 1 ? '' : 's') . ' to this product.' : 'This product already has the most extra photos allowed. Remove one first.'];
    }
    $saved = [];
    foreach ($sent as $i) {
        $_FILES['__one'] = [
            'name' => $upload['name'][$i], 'type' => $upload['type'][$i], 'tmp_name' => $upload['tmp_name'][$i],
            'error' => $upload['error'][$i], 'size' => $upload['size'][$i],
        ];
        $one = save_uploaded_image('__one', $folder);
        unset($_FILES['__one']);
        if (!$one['ok']) {
            foreach ($saved as $file) {
                delete_uploaded_image($file, $folder);
            }
            return ['ok' => false, 'error' => $one['error']];
        }
        $saved[] = $one['file'];
    }
    return ['ok' => true, 'files' => $saved];
}

/**
 * When a submit is bigger than the server's post_max_size, PHP drops the whole form ($_POST and
 * $_FILES are empty). Call this before verify_csrf() so the admin gets a clear message instead
 * of "session expired".
 */
function reject_oversized_upload(): void
{
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('error', 'Those photos were too large to send together (the server takes ' . ini_get('post_max_size') . ' at once). Nothing was saved. Try fewer photos at a time.');
        redirect_back();
    }
}

/** Delete an uploaded image file if it exists (used when an image is replaced). */
function delete_uploaded_image(?string $file, string $folder): void
{
    if ($file === null || $file === '' || basename($file) !== $file) {
        return;
    }
    $path = APP_ROOT . '/images/' . $folder . '/' . $file;
    if (is_file($path)) {
        unlink($path);
    }
}
