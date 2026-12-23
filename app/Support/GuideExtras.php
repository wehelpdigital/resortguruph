<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Hand-written sections, questions and change dates for keyword guides (database/data/guide_extras.php), added
 * to what the database has when the page is shown. Nothing is saved.
 */
final class GuideExtras
{
    private static ?array $data = null;

    private static function data(): array
    {
        if (self::$data === null) {
            $f = database_path('data/guide_extras.php');
            self::$data = is_file($f) ? (array) require $f : [];
        }
        return self::$data;
    }

    /** The section of a page, or null. */
    public static function forPage(string $slug): ?array
    {
        $row = self::data()['pages'][$slug] ?? null;
        return !empty($row['items']) ? $row : null;
    }

    /** Hand-picked links from a guide ('guides') or a festival page ('fiestas') to related pages, as partials/guide-links takes them. */
    public static function links(string $kind, string $slug): array
    {
        return array_map(fn ($l) => ['label' => $l[0], 'url' => $l[1]], self::data()['links'][$kind][$slug] ?? []);
    }

    /** The section's questions that the page does not ask yet, in the shape of the faq block's items. */
    public static function faqs(string $slug, array $have = []): array
    {
        $key = fn ($q) => mb_strtolower(trim((string) $q));
        $seen = array_flip(array_map(fn ($i) => $key($i['question'] ?? ''), $have));
        $out = [];
        foreach (self::forPage($slug)['faq'] ?? [] as [$q, $a]) {
            if (!isset($seen[$key($q)])) $out[] = ['question' => $q, 'answer' => $a];
        }
        return $out;
    }

    /** True when the page is a Manila guide that links to the Airbnb areas. */
    public static function linksAirbnb(string $slug): bool
    {
        return in_array($slug, self::data()['airbnb_links'] ?? [], true);
    }

    /** Move the page's change date (in memory only) to the day its text here changed, when that is later. */
    public static function touch($page): void
    {
        $day = self::data()['pages'][(string) $page->slug]['updated'] ?? null;
        if (!$day) return;
        $at = Carbon::parse($day);
        if (!$page->updated_at || $page->updated_at->lt($at)) $page->updated_at = $at;
    }
}
