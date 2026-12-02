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
