<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Photos and logos of business profiles, on the media disk (config filesystems.media_disk, served at
 * /storage/{path}). Large photos are scaled down to MAX px on the long side with GD when it can be done
 * safely (JPEG only when the EXIF orientation can be read, so phone photos are not stored sideways);
 * anything else is stored as uploaded.
 */
final class BusinessMedia
{
    public const MAX = 1600;

    public static function store(UploadedFile $file, string $dir, int $max = self::MAX): string
    {
        $disk = (string) config('filesystems.media_disk', 'public');
        $resized = self::resize($file, $max);
        if ($resized === null) {
            return $file->store($dir, $disk);
        }
        [$bytes, $ext] = $resized;
        $path = trim($dir, '/') . '/' . Str::random(40) . '.' . $ext;
        Storage::disk($disk)->put($path, $bytes, 'public');
        return $path;
    }

    /** Image bytes (a video thumbnail) stored as a JPEG of at most $max px on the long side; null when they are not an image. */
    public static function putImage(string $bytes, string $dir, int $max = 1280): ?string
    {
        $info = @getimagesizefromstring($bytes);
        if (!$info || $info[0] < 2 || $info[1] < 2) return null;
        if (function_exists('imagecreatefromstring') && ($img = @imagecreatefromstring($bytes))) {
            $w = imagesx($img);
            $h = imagesy($img);
            $scale = min(1, $max / max($w, $h));
            $out = imagecreatetruecolor(max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));
            imagecopyresampled($out, $img, 0, 0, 0, 0, imagesx($out), imagesy($out), $w, $h);
            ob_start();
            imagejpeg($out, null, 82);
            $bytes = (string) ob_get_clean();
            imagedestroy($img);
            imagedestroy($out);
        } elseif (($info['mime'] ?? '') !== 'image/jpeg') {
            return null;
        }
        $path = trim($dir, '/') . '/' . Str::random(40) . '.jpg';
        Storage::disk((string) config('filesystems.media_disk', 'public'))->put($path, $bytes, 'public');
        return $path;
    }

    public static function delete(?string $path): void
    {
        if (!$path || preg_match('~^https?://~i', $path)) return;
        try {
            Storage::disk((string) config('filesystems.media_disk', 'public'))->delete($path);
        } catch (\Throwable $e) {
            // a missing file is fine
        }
    }

    /** [bytes, extension] of the scaled-down image, or null to keep the upload as it is. */
    private static function resize(UploadedFile $file, int $max): ?array
    {
        if (!function_exists('imagecreatetruecolor')) return null;
        $mime = (string) $file->getMimeType();
        $src = (string) $file->getRealPath();
        $info = @getimagesize($src);
        if (!$info || ($info[0] <= $max && $info[1] <= $max)) return null;
        $img = match ($mime) {
            'image/jpeg' => function_exists('exif_read_data') ? @imagecreatefromjpeg($src) : null,
            'image/png' => @imagecreatefrompng($src),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : null,
            default => null,
        };
        if (!$img) return null;
        if ($mime === 'image/jpeg') {
            $o = (int) ((@exif_read_data($src) ?: [])['Orientation'] ?? 1);
            $img = match ($o) { 3 => imagerotate($img, 180, 0), 6 => imagerotate($img, -90, 0), 8 => imagerotate($img, 90, 0), default => $img };
        }
        $w = imagesx($img);
        $h = imagesy($img);
        $scale = min(1, $max / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));
        $out = imagecreatetruecolor($nw, $nh);
        $png = $mime === 'image/png';
        if ($png) {
            imagealphablending($out, false);
            imagesavealpha($out, true);
        }
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start();
        $png ? imagepng($out, null, 7) : imagejpeg($out, null, 82);
        $bytes = (string) ob_get_clean();
        imagedestroy($img);
        imagedestroy($out);
        return $bytes !== '' ? [$bytes, $png ? 'png' : 'jpg'] : null;
    }
}
