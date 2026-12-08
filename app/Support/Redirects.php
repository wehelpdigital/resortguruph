<?php

namespace App\Support;

/**
 * Permanent redirects for merged content (database/data/redirects.php): old path => new path.
 */
class Redirects
{
    private static ?array $map = null;

    /** path (no leading slash, lower case) => root-relative target */
    public static function map(): array
    {
        if (self::$map === null) {
            $file = database_path('data/redirects.php');
            self::$map = is_file($file) ? (array) require $file : [];
        }
        return self::$map;
    }

    /** The target for a path or URL path ("/blog/x", "blog/x/"), or null. */
    public static function target(string $path): ?string
    {
        $key = strtolower(trim(rawurldecode($path), '/'));
        if ($key === '') return null;
        return self::map()[$key] ?? null;
    }

    /** True when an absolute or root-relative URL on this site points at a redirected path. */
    public static function isRedirected(string $url): bool
    {
        $path = parse_url($url, PHP_URL_PATH);
        return is_string($path) && self::target($path) !== null;
    }
}
