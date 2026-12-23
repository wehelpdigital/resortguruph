<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Library photos that are on this site: in storage/app/public (the deploy), or in the site's
 * Laravel Cloud bucket. The btc-check admin saves its uploads in the bucket when it has the
 * bucket's keys (its App\Support\RgFiles) and marks their rg_media row meta_json {"disk": "bucket"};
 * /storage/{path} sends those to the bucket (StorageFileController). One copy of each file.
 */
class MediaFiles
{
    private static ?array $bucket = null;

    /** path => size in bytes, for the rows kept in the bucket (cached 10 minutes). */
    public static function inBucket(): array
    {
        if (self::$bucket !== null) return self::$bucket;
        try {
            return self::$bucket = Cache::remember('rg.bucket_media.v1', 600, fn () => DB::table('rg_media')
                ->where('meta_json', 'like', '%"disk":%"bucket"%')
                ->pluck('size_bytes', 'path')->map(fn ($n) => (int) $n)->all());
        } catch (\Throwable $e) {
            return self::$bucket = [];
        }
    }

    /** "rg-media/spots/x.jpg" (or "/storage/rg-media/spots/x.jpg"): on disk or in the bucket. */
    public static function exists(string $path): bool
    {
        $rel = self::rel($path);
        return $rel !== '' && (is_file(storage_path('app/public/' . $rel)) || isset(self::inBucket()[$rel]));
    }

    /** Size in bytes of a library file, or null when it is nowhere. */
    public static function size(string $path): ?int
    {
        $rel = self::rel($path);
        if ($rel === '') return null;
        $local = storage_path('app/public/' . $rel);
        if (is_file($local)) return (int) filesize($local);
        return self::inBucket()[$rel] ?? null;
    }

    private static function rel(string $path): string
    {
        $path = (string) strtok(preg_replace('~^https?://[^/]+~i', '', trim($path)), '?');
        if (str_starts_with($path, '/storage/')) $path = rawurldecode(substr($path, 9));
        $path = ltrim($path, '/');
        return str_contains($path, '..') ? '' : $path;
    }
}
