<?php

declare(strict_types=1);

namespace BookLoop\Services;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class ImageService
{
    public const DIRECTORY = __DIR__ . '/../../storage/uploads/books/';

    public static function path(string $name): ?string
    {
        if (!preg_match('/^[a-f0-9]{48}\.webp$/D', $name)) {
            return null;
        }
        $file = self::DIRECTORY . $name;
        if (is_link($file) || !is_file($file) || dirname(realpath($file) ?: '') !== realpath(self::DIRECTORY)) {
            return null;
        }
        return $file;
    }

    public static function remove(array $names): void
    {
        foreach ($names as $name) {
            $file = self::path($name);
            if ($file && !@unlink($file)) {
                error_log('BookLoop: detached photo needs cleanup');
            }
        }
    }

    public static function prepare(array $files): array
    {
        if (!$files) {
            return [];
        }
        $errors = $files['error'] ?? null;
        if (!is_array($errors) || !array_is_list($errors) || count($errors) > 5) {
            throw new InvalidArgumentException('Select up to five photos.');
        }

        $paths = [];
        try {
            foreach ($errors as $i => $error) {
                if ($error === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $tmp = $files['tmp_name'][$i] ?? null;
                if ($error !== UPLOAD_ERR_OK || !is_string($tmp) || !is_uploaded_file($tmp)
                    || filesize($tmp) > 5 * 1024 * 1024) {
                    throw new InvalidArgumentException('Upload failed. Each photo must be at most 5 MB.');
                }
                $paths[] = self::encode($tmp);
            }
            return $paths;
        } catch (Throwable $error) {
            self::remove($paths);
            throw $error;
        }
    }

    private static function encode(string $tmp): string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $size = @getimagesize($tmp);
        if (!$size || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)
            || $size['mime'] !== $mime || min($size[0], $size[1]) < 1) {
            throw new InvalidArgumentException('Choose a valid JPEG, PNG or WebP photo.');
        }
        [$width, $height] = $size;
        if ($width * $height > 16000000 || max($width, $height) > 16000) {
            throw new InvalidArgumentException('Reduce the photo to 16 megapixels or fewer and at most 16,000 pixels per side.');
        }
        $image = @imagecreatefromstring(file_get_contents($tmp));
        if (!$image) {
            throw new InvalidArgumentException('This image could not be decoded.');
        }

        $scale = min(1, 2000 / max($width, $height));
        $w = max(1, (int) round($width * $scale));
        $h = max(1, (int) round($height * $scale));
        // Copy pixels onto a fresh canvas to discard EXIF, location and other metadata.
        $canvas = imagecreatetruecolor($w, $h);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $w, $h, $width, $height);
        $name = bin2hex(random_bytes(24)) . '.webp';
        $file = self::DIRECTORY . $name;
        ob_start();
        try {
            if (!imagewebp($canvas, null, 85)) {
                throw new RuntimeException('Photo encoding failed');
            }
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (!$bytes || !@getimagesizefromstring($bytes)) {
            throw new RuntimeException('Empty photo output');
        }
        $stream = @fopen($file, 'xb');
        if (!$stream) {
            throw new RuntimeException('Photo storage unavailable');
        }
        try {
            if (fwrite($stream, $bytes) !== strlen($bytes) || !fflush($stream)) {
                throw new RuntimeException('Photo encoding failed');
            }
        } catch (Throwable $error) {
            self::remove([$name]);
            throw $error;
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }
        return $name;
    }
}
