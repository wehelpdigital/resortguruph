<?php

namespace App\Support;

/**
 * Hand-written search titles for keyword guides and festival pages (database/data/page_titles.php), used at
 * render time while the stored title is still a generated template ("Tourist Spots in X: Things to Do and Eat",
 * "Restaurant in X | Tourist Guide Ph", "X Festival in Y: Dates and Highlights"). Text written in the admin is
 * kept, and nothing is saved.
 */
final class PageTitles
{
    /** The titles the seeders and tools write. */
    private const TEMPLATE_TITLE = '~^Tourist Spots in [^:|]+(: Things to Do( and Eat| and Local Food)?)?(\s*\|[^|]+)?$'
        . '|^Restaurants? in [^:|]+(: (Local Picks|Local Food Picks|Where Locals Eat|Honest Picks))?(\s*\|[^|]+)?$'
        . '|^[^:|]+: (Local Picks|Local Food Picks|Where Locals Eat|Honest Picks)(\s*\|[^|]+)?$'
        . '|: Dates(,| and) Highlights'
        . '|^[^:|]*Festival[^:|]*\| Tourist Guide Ph$~i';

    /** The restaurant guides' seeded descriptions (same wording as KeywordPlaces::meta). */
    private const TEMPLATE_DESC = '~honest takes from people who have stayed|covering the cuisine, the best times to go and what to order~i';

    private static ?array $data = null;

    private static function row(string $kind, string $slug): array
    {
        if (self::$data === null) {
            $f = database_path('data/page_titles.php');
            self::$data = is_file($f) ? (array) require $f : [];
        }
        return self::$data[$kind][$slug] ?? [];
    }

    /** The title to show for a page: ours while the stored one is a template or empty, else the stored one. */
    public static function title(string $kind, string $slug, ?string $stored, ?int $n = null): string
    {
        $stored = trim((string) $stored);
        $title = (string) (self::row($kind, $slug)['title'] ?? '');
        if ($title === '' || ($stored !== '' && !preg_match(self::TEMPLATE_TITLE, $stored))) return $stored;
        if (str_contains($title, '{n}')) {
            if (!$n) return $stored;
            $title = str_replace('{n}', number_format($n), $title);
        }
        return $title;
    }

    /** Set the title and description of a keyword guide (in memory only). Call it before KeywordPlaces::meta(). */
    public static function guide($page, ?array $places): void
    {
        $slug = (string) $page->slug;
        $row = self::row('guides', $slug);
        if (!$row) return;
        // 'h1' => [stored heading, heading to show]: a heading changed in the admin since then is kept
        if (!empty($row['h1'])) $page->h1 = str_replace($row['h1'][0], $row['h1'][1], (string) ($page->h1 ?: $page->title));
        if (empty($row['title'])) return;
        $page->meta_title = self::title('guides', $slug, $page->meta_title, $places['total'] ?? null);
        $desc = trim((string) $page->meta_description);
        if (!empty($row['description']) && ($desc === '' || preg_match(self::TEMPLATE_DESC, $desc))) $page->meta_description = $row['description'];
    }
}
