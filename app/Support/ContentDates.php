<?php

namespace App\Support;

/**
 * Publish and change dates of the pages written as JSON files (trivia lists, history trails, hub
 * item pages), for the Article dates and the sitemap's <lastmod>. File times cannot be used: every
 * deploy writes the files again, so every page would look changed on every deploy.
 *
 * The dates come from database/data/content_dates.json, written by `php artisan rg:content-dates`
 * from git (first and last commit of the file) and from a hash of each page's own content, so an
 * edit to one food item moves that item's date only. Run it before committing content changes.
 * A page the file does not know yet (written locally, the command not run) falls back to the
 * file time.
 */
class ContentDates
{
    public const FILE = 'data/content_dates.json';

    private static ?array $map = null;

    private static function map(): array
    {
        if (self::$map === null) {
            $f = database_path(self::FILE);
            self::$map = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
        }
        return self::$map;
    }

    /** Key of a page: the file path from database/data ("trivia/philippine-fruits.json"), plus "#slug" for hub items. */
    public static function key(string $file, ?string $item = null): string
    {
        $rel = str_replace('\\', '/', $file);
        $base = str_replace('\\', '/', database_path('data')) . '/';
        if (str_starts_with($rel, $base)) $rel = substr($rel, strlen($base));
        return $rel . ($item !== null ? '#' . $item : '');
    }

    /** Unix time of the last change of the page, or null. */
    public static function modified(string $file, ?string $item = null): ?int
    {
        $row = self::map()[self::key($file, $item)] ?? null;
        if (!empty($row['modified'])) return (int) $row['modified'];
        return is_file($file) ? ((int) filemtime($file) ?: null) : null;
    }

    /** Unix time the page was first published, or null when unknown. */
    public static function published(string $file, ?string $item = null): ?int
    {
        $row = self::map()[self::key($file, $item)] ?? null;
        return !empty($row['published']) ? (int) $row['published'] : null;
    }
}
