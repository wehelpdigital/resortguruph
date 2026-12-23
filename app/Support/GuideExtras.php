<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Extra sections written in database/data/guide_extras.php for keyword guides stored in the database (a dated
 * intro, places, quick facts, directions, FAQ items) and the links other guides give those pages. Shown by
 * partials/guide-extras on the designed guide view; nothing is saved to the database.
 */
final class GuideExtras
{
    private static ?array $map = null;

    private static function map(): array
    {
        if (self::$map === null) {
            $f = database_path('data/guide_extras.php');
            self::$map = is_file($f) ? (array) (require $f) : [];
        }
        return self::$map;
    }

    public static function forPage(string $slug): ?array
    {
        return self::map()[$slug] ?? null;
    }

    /** Links the page $slug gives to guides with extra sections: [['slug' => ..., 'label' => ...], ...]. */
    public static function linksFrom(string $slug): array
    {
        $out = [];
        foreach (self::map() as $target => $e) {
            if ($target !== $slug && in_array($slug, $e['link_from'] ?? [], true)) $out[] = ['slug' => $target, 'label' => $e['link_label']];
        }
        return $out;
    }

    /** The day the page's extra sections were written, or null. */
    public static function changed(string $slug): ?Carbon
    {
        $e = self::forPage($slug);
        return $e ? Carbon::parse($e['changed']) : null;
    }

    /** The page's FAQ items with the extra ones added; a question the page already has is kept as it is. */
    public static function faqs(array $faqs, ?array $extras): array
    {
        $have = [];
        foreach ($faqs as $f) $have[mb_strtolower(trim((string) ($f['question'] ?? '')))] = true;
        foreach ($extras['faq'] ?? [] as $q => $a) {
            if (!isset($have[mb_strtolower($q)])) $faqs[] = ['question' => $q, 'answer' => $a];
        }
        return $faqs;
    }
}
