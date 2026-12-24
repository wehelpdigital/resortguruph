<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Search titles and descriptions written in database/data/page_meta.php for pages stored in the database
 * (keyword guides and fiestas). An entry is used only while the page still has the title it replaces, so a
 * title written in the admin always wins. Set on the model for this request only; nothing is saved.
 */
final class PageMeta
{
    private static ?array $map = null;

    private static function entry(string $path): ?array
    {
        if (self::$map === null) {
            $f = database_path('data/page_meta.php');
            self::$map = is_file($f) ? (array) (require $f) : [];
        }
        return self::$map[$path] ?? null;
    }

    /** True for a page that is its own canonical whatever the database says ('own_canonical' in its entry). */
    public static function ownCanonical(string $path): bool
    {
        return !empty(self::entry($path)['own_canonical']);
    }

    /** Give the page ($path without the first slash) its written title and description. */
    public static function apply(string $path, $page): void
    {
        $e = self::entry($path);
        if (!$e) return;
        if (isset($e['h1'])) {
            // the stored heading may carry a kicker in front ("Food guide ~~ Best Places to Eat in ...")
            $parts = explode(' ~~ ', trim((string) ($page->h1 ?: $page->title)), 2);
            $last = trim((string) end($parts));
            if (isset($e['h1_like']) ? preg_match($e['h1_like'], $last) : in_array($last, $e['h1_from'], true)) {
                $parts[count($parts) - 1] = $e['h1'];
                $page->h1 = implode(' ~~ ', $parts);
            }
        }
        if (!isset($e['title'])) return;
        $now = trim((string) $page->meta_title);
        $replaces = isset($e['from_like']) ? (bool) preg_match($e['from_like'], $now) : in_array($now, $e['from'], true);
        if (!$replaces) return;
        $page->meta_title = $e['title'];
        $page->meta_description = $e['description'];
    }

    /**
     * The page's lastmod for the sitemap: its last edit, or the day its entry here or its extra sections
     * (App\Support\GuideExtras) were written when that is later.
     */
    public static function lastmod(string $path, $updatedAt): ?string
    {
        $e = self::entry($path);
        $last = $updatedAt ?: null;
        foreach ([$e ? Carbon::parse($e['changed']) : null, GuideExtras::changed($path)] as $changed) {
            if ($changed && (!$last || $changed->gt($last))) $last = $changed;
        }
        return $last ? $last->toAtomString() : null;
    }
}
