<?php

declare(strict_types=1);

/**
 * Validated image uploads. The file type is detected from the file contents
 * (finfo + getimagesize), never from the client supplied name or extension.
 */
final class Uploader
{
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public static function storeImage(array $file, string $subdir): string
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new RuntimeException('The upload could not be read.');
        }

        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException(self::errorMessage((int) $file['error']));
        }

        $maxBytes = (int) config('app.upload_max_bytes');
        if ((int) $file['size'] > $maxBytes) {
            throw new RuntimeException('Each image must be ' . (int) ($maxBytes / 1024 / 1024) . ' MB or smaller.');
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('The upload could not be verified.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']) ?: '';
        if (!isset(self::ALLOWED[$mime])) {
            throw new RuntimeException('Only JPG, PNG and WebP images are accepted.');
        }

        $info = @getimagesize($file['tmp_name']);
        if (!$info || $info[0] < 50 || $info[1] < 50) {
            throw new RuntimeException('That file is not a valid image.');
        }

        if ($info[0] > 9000 || $info[1] > 9000) {
            throw new RuntimeException('Image dimensions are too large.');
        }

        $subdir = trim($subdir, '/');
        $dir = rtrim((string) config('app.upload_dir'), '/') . '/' . $subdir;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('The upload folder is not writable.');
        }

        $name = bin2hex(random_bytes(16)) . '.' . self::ALLOWED[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            throw new RuntimeException('The image could not be stored.');
        }

        return (string) config('app.upload_url') . '/' . $subdir . '/' . $name;
    }

    public static function delete(string $publicPath): void
    {
        $relative = str_replace((string) config('app.upload_url'), '', $publicPath);
        $file = rtrim((string) config('app.upload_dir'), '/') . '/' . ltrim($relative, '/');
        if (is_file($file) && str_starts_with(realpath($file) ?: '', realpath((string) config('app.upload_dir')) ?: '')) {
            @unlink($file);
        }
    }

    private static function errorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The image is larger than the server limit.',
            UPLOAD_ERR_PARTIAL => 'The image was only partially uploaded. Please retry.',
            UPLOAD_ERR_NO_FILE => 'No file was selected.',
            default => 'The image could not be uploaded.',
        };
    }
}
