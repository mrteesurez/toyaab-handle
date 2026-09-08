<?php
/**
 * Serves uploaded images from storage/uploads.
 *
 * Uploads deliberately live OUTSIDE the public directory, so the web server can
 * never execute anything inside them. This controller streams them back with a
 * fixed image content type, a strict path whitelist and nosniff headers.
 */

declare(strict_types=1);

require_once TH_ROOT . '/includes/upload.php';

function media_show(string $folder, string $filename): void
{
    $relative = $folder . '/' . $filename;
    $path     = th_upload_path($relative);

    if ($path === null || !is_file($path)) {
        th_not_found();

        return;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($path);
    if (!isset(TH_UPLOAD_MIME_EXT[$mime])) {
        th_not_found();

        return;
    }

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string) filesize($path));
    header('Content-Disposition: inline; filename="' . $filename . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=31536000, immutable');

    readfile($path);
    exit;
}
