<?php
/**
 * Secure image upload handling (Phase 4, hardened in Phase 9.1).
 *
 * Rules enforced here:
 *  - only real images (finfo MIME sniffing + getimagesize + image type match),
 *    never trusting the browser-supplied type or original filename;
 *  - scalar $_FILES field validation (blocks array-upload type confusion);
 *  - bounded pixel dimensions (blocks image decompression / memory-exhaustion bombs);
 *  - whitelisted extensions only, always regenerated from the sniffed MIME;
 *  - random, unguessable filenames inside storage/uploads (outside public/);
 *  - GD re-encoding strips EXIF metadata and trailing polyglot payloads when GD is available.
 */

declare(strict_types=1);

const TH_UPLOAD_MIME_EXT = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
];

const TH_UPLOAD_MIME_IMAGETYPE = [
    'image/jpeg' => IMAGETYPE_JPEG,
    'image/png'  => IMAGETYPE_PNG,
    'image/gif'  => IMAGETYPE_GIF,
    'image/webp' => IMAGETYPE_WEBP,
];

const TH_UPLOAD_MAX_DIMENSION = 8000;
const TH_UPLOAD_MAX_PIXELS    = 25000000;

/** Per-kind upload rules: max bytes and the optimised width/height. */
function th_upload_rules(string $kind): array
{
    return match ($kind) {
        'cover' => ['dir' => 'covers',  'max' => 5 * 1024 * 1024, 'width' => 1440, 'height' => 450],
        default => ['dir' => 'avatars', 'max' => 2 * 1024 * 1024, 'width' => 400,  'height' => 400],
    };
}

function th_upload_dir(string $sub): string
{
    $dir = rtrim((string) th_config('paths.uploads'), '/') . '/' . $sub;
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    return $dir;
}

/** Friendly message for a PHP upload error code. */
function th_upload_error_message(int $code): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'That image is too large.',
        UPLOAD_ERR_PARTIAL                        => 'The upload was interrupted. Please try again.',
        UPLOAD_ERR_NO_FILE                        => 'Please choose an image first.',
        UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'The server could not save the image right now.',
        UPLOAD_ERR_EXTENSION                      => 'That image was rejected by the server.',
        default                                   => 'The image could not be uploaded.',
    };
}

/**
 * Validate and store an uploaded image.
 *
 * @param array<string,mixed> $file  One entry of $_FILES.
 * @return array{ok:bool, error?:string, path?:string, thumb?:string}
 */
function th_store_image(array $file, string $kind): array
{
    $rules = th_upload_rules($kind);

    if (!isset($file['error']) || !is_int($file['error'])
        || !isset($file['tmp_name']) || !is_string($file['tmp_name'])
        || !isset($file['size']) || !is_int($file['size'])) {
        return ['ok' => false, 'error' => 'Please choose a single valid image file.'];
    }

    $error = $file['error'];
    if ($error !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => th_upload_error_message($error)];
    }

    $tmp = $file['tmp_name'];
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'The upload could not be verified.'];
    }

    $size = $file['size'];
    if ($size <= 0) {
        return ['ok' => false, 'error' => 'The image appears to be empty.'];
    }
    if ($size > $rules['max']) {
        return ['ok' => false, 'error' => 'Please keep the image under ' . (int) ($rules['max'] / 1048576) . ' MB.'];
    }

    // 1. Sniff the real MIME type from the file contents.
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($tmp);
    if (!isset(TH_UPLOAD_MIME_EXT[$mime])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, GIF or WebP images are allowed.'];
    }

    // 2. Confirm it really decodes as an image matching the sniffed MIME and safe dimensions.
    $info = @getimagesize($tmp);
    if ($info === false || empty($info[0]) || empty($info[1]) || empty($info[2])) {
        return ['ok' => false, 'error' => 'That file is not a valid image.'];
    }
    if ((int) $info[2] !== (TH_UPLOAD_MIME_IMAGETYPE[$mime] ?? -1)) {
        return ['ok' => false, 'error' => 'That file does not match a valid image format.'];
    }
    $width  = (int) $info[0];
    $height = (int) $info[1];
    if ($width <= 0 || $height <= 0
        || $width > TH_UPLOAD_MAX_DIMENSION || $height > TH_UPLOAD_MAX_DIMENSION
        || ($width * $height) > TH_UPLOAD_MAX_PIXELS) {
        return ['ok' => false, 'error' => 'Image dimensions are too large.'];
    }

    // 3. The submitted extension must also be an allowed image extension.
    $rawName   = is_string($file['name'] ?? null) ? $file['name'] : '';
    $submitted = strtolower((string) pathinfo($rawName, PATHINFO_EXTENSION));
    $allowed   = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if ($submitted !== '' && !in_array($submitted, $allowed, true)) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, GIF or WebP images are allowed.'];
    }

    // 4. Build a safe, random filename - the extension comes from the MIME type.
    $ext      = TH_UPLOAD_MIME_EXT[$mime];
    $dir      = th_upload_dir($rules['dir']);
    $base     = bin2hex(random_bytes(16));
    $filename = $base . '.' . $ext;
    $target   = $dir . '/' . $filename;

    if (!is_dir($dir) || !is_writable($dir)) {
        th_log('Upload directory not writable: ' . $dir, 'error');

        return ['ok' => false, 'error' => 'The server could not save the image right now.'];
    }

    if (!@move_uploaded_file($tmp, $target)) {
        th_log('move_uploaded_file failed for ' . $target, 'error');

        return ['ok' => false, 'error' => 'The image could not be saved. Please try again.'];
    }

    @chmod($target, 0644);

    // 5. Generate a clean re-encoded optimised copy (strips EXIF metadata & trailing bytes).
    $thumb = th_make_optimised_copy($target, $dir, $base, $ext, $mime, (int) $rules['width'], (int) $rules['height']);

    // Replace raw unstripped upload with the clean re-encoded copy (for non-GIF or when GD succeeded)
    // so EXIF GPS/device metadata and polyglot trailing bytes never remain accessible.
    if ($thumb !== null && $mime !== 'image/gif') {
        $cleanCopy = $dir . '/' . $thumb;
        if (@copy($cleanCopy, $target)) {
            @chmod($target, 0644);
        }
    }

    return [
        'ok'    => true,
        'path'  => $rules['dir'] . '/' . $filename,
        'thumb' => $thumb !== null ? $rules['dir'] . '/' . $thumb : null,
    ];
}

/** Resize with GD into <base>_opt.<ext>. Returns the filename or null. */
function th_make_optimised_copy(
    string $source,
    string $dir,
    string $base,
    string $ext,
    string $mime,
    int $maxWidth,
    int $maxHeight
): ?string {
    if (!function_exists('imagecreatetruecolor')) {
        return null;
    }

    try {
        $image = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($source),
            'image/png'  => @imagecreatefrompng($source),
            'image/gif'  => @imagecreatefromgif($source),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            default      => false,
        };
        if (!$image) {
            return null;
        }

        $srcW  = imagesx($image);
        $srcH  = imagesy($image);
        $ratio = min($maxWidth / max($srcW, 1), $maxHeight / max($srcH, 1), 1);
        $dstW  = max(1, (int) round($srcW * $ratio));
        $dstH  = max(1, (int) round($srcH * $ratio));

        $canvas = imagecreatetruecolor($dstW, $dstH);
        if (in_array($mime, ['image/png', 'image/webp', 'image/gif'], true)) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $dstW, $dstH, $transparent);
        }
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);
        if ($mime === 'image/jpeg') {
            @imageinterlace($canvas, true);
        }

        $name   = $base . '_opt.' . $ext;
        $target = $dir . '/' . $name;
        $saved  = match ($mime) {
            'image/jpeg' => imagejpeg($canvas, $target, 82),
            'image/png'  => imagepng($canvas, $target, 7),
            'image/gif'  => imagegif($canvas, $target),
            'image/webp' => function_exists('imagewebp') ? imagewebp($canvas, $target, 80) : false,
            default      => false,
        };

        imagedestroy($canvas);
        imagedestroy($image);

        if ($saved) {
            @chmod($target, 0644);

            return $name;
        }
    } catch (Throwable $e) {
        th_log('Image optimisation failed: ' . $e->getMessage(), 'warning');
    }

    return null;
}

/** Delete a stored upload (relative path such as "avatars/abc.jpg"). */
function th_delete_upload(?string $relative): void
{
    $relative = trim((string) $relative);
    if ($relative === '') {
        return;
    }

    $full = th_upload_path($relative);
    if ($full !== null && is_file($full)) {
        @unlink($full);
    }
}

/** Resolve a relative upload path to an absolute path strictly inside storage/uploads. */
function th_upload_path(string $relative): ?string
{
    if (!preg_match('#^(avatars|covers)/[A-Za-z0-9_]+\.(jpg|jpeg|png|gif|webp)$#', $relative)) {
        return null;
    }

    $root     = rtrim((string) th_config('paths.uploads'), '/');
    $baseReal = realpath($root);
    $full     = $root . '/' . $relative;

    if ($baseReal !== false && file_exists($full)) {
        $fileReal = realpath($full);
        if ($fileReal === false || !str_starts_with($fileReal, $baseReal . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return $fileReal;
    }

    return $full;
}

/** Public URL for a stored upload. */
function th_upload_url(?string $relative): ?string
{
    $relative = trim((string) $relative);

    return $relative === '' ? null : th_url('/media/' . $relative);
}
