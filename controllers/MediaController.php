<?php
/**
 * Serves uploaded images from storage/uploads with conditional HTTP caching.
 *
 * Uploads deliberately live OUTSIDE the public directory, so the web server can
 * never execute anything inside them. This controller streams them back with a
 * fixed image content type, strict path whitelist, nosniff, ETag and 304 support.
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

    $mtime = @filemtime($path) ?: time();
    $size  = @filesize($path) ?: 0;
    $etag  = '"' . substr(hash('sha256', $relative . ':' . $mtime . ':' . $size), 0, 24) . '"';

    header_remove('Pragma');
    header_remove('Expires');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=31536000, immutable');
    header('ETag: ' . $etag);
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');

    $ifNoneMatch = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
    $ifModSince  = trim((string) ($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? ''));
    if (
        ($ifNoneMatch !== '' && ($ifNoneMatch === $etag || $ifNoneMatch === 'W/' . $etag))
        || ($ifModSince !== '' && ($ts = strtotime($ifModSince)) !== false && $ts >= $mtime)
    ) {
        http_response_code(304);
        exit;
    }

    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string) $size);
    header('Content-Disposition: inline; filename="' . $filename . '"');

    readfile($path);
    exit;
}
