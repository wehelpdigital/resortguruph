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
    /** Guides that are a view with a route of their own, not a page in the database: always live. */
    private const VIEW_PAGES = ['hundred-islands-alaminos-pangasinan', 'tourist-spots-in-baguio', 'tagaytay-picnic-grove', 'tourist-spots-in-panabo', 'tourist-spots-in-sindangan'];

    private static ?array $map = null;
    private static ?array $links = null;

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

    /**
     * Links the page $slug gives to other guides: its own in database/data/page_links.php, then the guides with
     * extra sections that name it in 'link_from'. [['slug' => ..., 'label' => ...], ...], 8 at most.
     */
    public static function linksFrom(string $slug): array
    {
        $out = [];
        foreach (self::pageLinks($slug) as $l) $out[$l['slug']] = $l;
        foreach (self::map() as $target => $e) {
            if ($target !== $slug && in_array($slug, $e['link_from'] ?? [], true)) $out[$target] ??= ['slug' => $target, 'label' => $e['link_label']];
        }
        return array_slice(array_values($out), 0, 8);
    }

    private static function linkEntry(string $path): ?array
    {
        if (self::$links === null) {
            $f = database_path('data/page_links.php');
            self::$links = is_file($f) ? (array) (require $f) : [];
        }
        return self::$links[$path] ?? null;
    }

    /** The links written for a page (path without the first slash) in database/data/page_links.php. */
    public static function pageLinks(string $path): array
    {
        $e = self::linkEntry($path);
        return $e ? self::live($e['links'], $path) : [];
    }

    /** Links (slug => text) to published guides; a guide with another page as canonical links to that page. */
    public static function live(array $links, string $self = ''): array
    {
        if (!$links) return [];
        $pages = \App\Models\RgSeoPage::whereIn('slug', array_keys($links))->where('is_published', true)
            ->get(['slug', 'canonical_url'])->keyBy('slug');
        $out = [];
        foreach ($links as $slug => $label) {
            // a blog post named by its title, as posts are written in the admin: 'post:Words of the title', with
            // '@2026-12-23' for one published since that day. No text: the post's own title. Not found: no link.
            if (str_starts_with($slug, 'post:')) {
                $post = self::post(substr($slug, 5));
                if ($post && 'blog/' . $post['slug'] !== $self) $out['blog/' . $post['slug']] ??= ['slug' => 'blog/' . $post['slug'], 'label' => $label !== '' ? $label : $post['title']];
                continue;
            }
            if (in_array($slug, self::VIEW_PAGES, true)) {
                if ($slug !== $self) $out[$slug] = ['slug' => $slug, 'label' => $label];
                continue;
            }
            // a historical marker page (its text is in database/data/markers)
            if (preg_match('~^' . \App\Services\HistoricalMarkers::PATH . '/([a-z0-9-]+)/([a-z0-9-]+)$~', $slug, $m)) {
                if ($slug !== $self && \App\Services\HistoricalMarkers::find($m[1], $m[2])) $out[$slug] = ['slug' => $slug, 'label' => $label];
                continue;
            }
            // a fiesta page: "fiestas/panagbenga"
            if (str_starts_with($slug, 'fiestas/')) {
                if ($slug !== $self && \App\Models\RgFiesta::where('slug', substr($slug, 8))->where('is_published', true)->exists()) $out[$slug] = ['slug' => $slug, 'label' => $label];
                continue;
            }
            // a written item page of a hub: "philippine-tribes-ethnic-groups-cultures-to-meet/aeta"
            if (str_contains($slug, '/')) {
                [$hubPath, $item] = explode('/', $slug, 2);
                $hub = \App\Services\HubItems::hubForPath($hubPath);
                if ($hub && $slug !== $self && \App\Services\HubItems::written($hub, $item) && \App\Services\HubItems::find($hub, $item)) $out[$slug] = ['slug' => $slug, 'label' => $label];
                continue;
            }
            $p = $pages[$slug] ?? null;
            if (!$p) continue;
            $to = trim((string) parse_url((string) $p->canonical_url, PHP_URL_PATH), '/') ?: $slug;
            if ($to !== $self && !isset($out[$to])) $out[$to] = ['slug' => $to, 'label' => $label];
        }
        return array_values($out);
    }

    private static array $posts = [];

    /** The newest published blog post with these words in its title ("Words@2026-12-23": since that day), or null. */
    private static function post(string $find): ?array
    {
        if (array_key_exists($find, self::$posts)) return self::$posts[$find];
        [$words, $since] = explode('@', $find, 2) + [1 => null];
        $p = \App\Models\RgBlogPost::where('status', 'published')->where('title', 'like', '%' . $words . '%')
            ->when($since, fn ($q) => $q->where('published_at', '>=', $since))
            ->orderByDesc('published_at')->orderByDesc('id')->first(['id', 'slug', 'title']);
        return self::$posts[$find] = $p ? ['slug' => (string) $p->slug, 'title' => (string) $p->title] : null;
    }

    /**
     * The spot cards (GuideHtml .gh-spot) with an "Entrance fee" and a "How to get there" line in each one named in
     * $spots (name => [fee, way there]). A card we have no lines for stays as it is.
     */
    public static function spotLines(string $html, array $spots): string
    {
        $byKey = [];
        foreach ($spots as $name => $lines) $byKey[CardDedupe::key((string) $name)] = $lines;
        return (string) preg_replace_callback('~<article class="gh-spot[ "].*?</article>~s', function ($m) use ($byKey) {
            if (!preg_match('~class="gh-spot__name">(.*?)</h3>~s', $m[0], $n) || !($l = $byKey[CardDedupe::key($n[1])] ?? null)) return $m[0];
            $add = '<p class="gh-p"><strong>Entrance fee:</strong> ' . e($l[0]) . '</p><p class="gh-p"><strong>How to get there:</strong> ' . e($l[1]) . '</p>';
            // before the card's links, else at the end of its text
            $at = strpos($m[0], '<p class="gh-links">');
            if ($at === false) $at = strrpos($m[0], '</div></article>');
            return $at === false ? $m[0] : substr($m[0], 0, $at) . $add . substr($m[0], $at);
        }, $html);
    }

    /** The day the page's extra sections or its written links were last changed, or null. */
    public static function changed(string $slug): ?Carbon
    {
        $days = array_filter([self::forPage($slug)['changed'] ?? null, self::linkEntry($slug)['changed'] ?? null]);
        return $days ? Carbon::parse(max($days)) : null;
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
