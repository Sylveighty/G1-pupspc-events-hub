<?php
declare(strict_types=1);

const IMAGE_TYPES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

/**
 * Validate and store an uploaded image from $_FILES[$field].
 *
 * Returns ['path' => 'uploads/banners/abc.jpg'] on success, ['path' => null] when
 * no file was chosen, or ['error' => message]. $folder is 'banners' or 'logos'.
 * The type is checked from the file contents with finfo, never from the name.
 */
function store_uploaded_image(string $field, string $folder, int $maxBytes): array
{
    $file = $_FILES[$field] ?? null;
    if (!is_array($file) || !isset($file['error']) || is_array($file['error'])) {
        return ['path' => null];
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => null];
    }

    $limit = format_bytes($maxBytes);
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return ['error' => 'The image is too large. The limit is ' . $limit . '.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['error' => 'The image could not be uploaded. Please try again.'];
    }
    if ($file['size'] > $maxBytes) {
        return ['error' => 'The image is too large. The limit is ' . $limit . '.'];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(IMAGE_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
        return ['error' => 'Only JPG, PNG or WEBP images are allowed.'];
    }

    $relative = 'uploads/' . $folder . '/' . bin2hex(random_bytes(16)) . '.' . IMAGE_TYPES[$mime];
    if (!move_uploaded_file($file['tmp_name'], APP_ROOT . '/' . $relative)) {
        error_log('Could not move upload to ' . $relative);
        return ['error' => 'The image could not be saved. Please try again.'];
    }
    return ['path' => $relative];
}

/** Delete a file previously stored by store_uploaded_image(). Ignores anything outside uploads/. */
function delete_uploaded_file(?string $relative): void
{
    if ($relative === null || $relative === '') {
        return;
    }
    if (!preg_match('#^uploads/(banners|logos)/[a-f0-9]{32}\.(jpg|png|webp)$#', $relative)) {
        return;
    }
    $full = APP_ROOT . '/' . $relative;
    if (is_file($full)) {
        @unlink($full);
    }
}

function format_bytes(int $bytes): string
{
    return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : round($bytes / 1024) . ' KB';
}
