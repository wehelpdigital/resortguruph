<?php

namespace App\Http\Controllers;

use App\Support\GuideHtml;

/**
 * "Travel essentials": hand-written practical guides for visitors (entry and visa rules, visa
 * types, working in the Philippines, phrases and etiquette). Content lives in
 * database/data/travel_essentials.php; facts come from the official sources listed on each page.
 */
class TravelEssentialsController extends Controller
{
    private function data(): array
    {
        return require database_path('data/travel_essentials.php');
    }

    /** Hero slide with the photo's credit from the media library. */
    public static function slide(string $src, string $alt = ''): array
    {
        $meta = GuideHtml::mediaMeta($src);
        return ['src' => $src, 'alt' => $alt, 'caption' => (string) ($meta['credit'] ?? ''), 'credit_url' => (string) ($meta['source_url'] ?? '')];
    }

    /**
     * Visa-free list for the nationality checker, from the researched facts file
     * (database/data/travel_essentials_facts.json, DFA list with dated notes).
     * Each row: name, label (short stay), kind (free | long | cond | visa), note.
     */
    public static function countries(): array
    {
        $facts = json_decode((string) @file_get_contents(database_path('data/travel_essentials_facts.json')), true);
        $rows = [];
        foreach ($facts['visa_free']['countries'] ?? [] as $c) {
            $stay = (string) $c['stay'];
            if (stripos($stay, 'visa required') === 0) { $kind = 'visa'; $label = 'Visa required'; }
            elseif ($stay === '30 days') { $kind = 'free'; $label = '30 days'; }
            elseif ($stay === '59 days') { $kind = 'long'; $label = '59 days'; }
            else { $kind = 'cond'; $label = preg_match('~^(\d+) days~', $stay, $m) ? $m[1] . ' days*' : 'Conditions'; }
            $note = '';
            if ($kind === 'cond') {
                $note = match (true) {
                    str_starts_with($c['country'], 'China') => 'Arrive at NAIA or Mactan-Cebu only, with a hotel booking and onward ticket. Not extendable.',
                    str_starts_with($c['country'], 'India') => '30 days with a US, Japan, Australia, Canada, Schengen, Singapore or UK visa. Not extendable.',
                    str_starts_with($c['country'], 'Taiwan') => 'Arrangement runs to June 30, 2027. Not extendable.',
                    str_contains($c['country'], 'SAR') => 'First extension of 7 days at BI.',
                    default => 'First extension of 14 days at BI.',
                };
            }
            $rows[] = ['name' => $c['country'], 'label' => $label, 'kind' => $kind, 'note' => $note];
        }
        usort($rows, fn ($a, $b) => strcasecmp($a['name'], $b['name']));
        return $rows;
    }

    public function index()
    {
        $d = $this->data();
        $crumbs = [['Home', url('/')], ['Travel essentials', null]];
        $jsonld = $this->jsonld($crumbs, $d['hub']['title'], $d['hub']['meta_description'], route('travel.index'), $d['updated'], [], $d['hub']['hero'] ?? null);
        $reads = $this->reads($d['hub']['reads'] ?? []);
        return view('travel.index', ['d' => $d, 'guides' => $d['guides'], 'crumbs' => $crumbs, 'jsonld' => $jsonld, 'reads' => $reads]);
    }

    public function show(string $guide)
    {
        $d = $this->data();
        abort_unless(isset($d['guides'][$guide]), 404);
        $g = $d['guides'][$guide] + ['slug' => $guide];
        $crumbs = [['Home', url('/')], ['Travel essentials', route('travel.index')], [$g['nav'], null]];
        $jsonld = $this->jsonld($crumbs, $g['title'], $g['meta_description'], route('travel.show', $guide), $g['checked'] ?? $d['updated'], $g['faq'] ?? [], $g['hero'] ?? null);
        $others = array_filter($d['guides'], fn ($k) => $k !== $guide, ARRAY_FILTER_USE_KEY);
        $reads = $this->reads($g['reads'] ?? []);
        return view('travel.show', ['d' => $d, 'g' => $g, 'others' => $others, 'crumbs' => $crumbs, 'jsonld' => $jsonld, 'reads' => $reads]);
    }

    /** Published blog posts by slug, in the given order. */
    private function reads(array $slugs)
    {
        if (!$slugs) return collect();
        $posts = \App\Models\RgBlogPost::where('status', 'published')->whereIn('slug', $slugs)->get(['slug', 'title', 'excerpt', 'cover_path'])->keyBy('slug');
        return collect($slugs)->map(fn ($s) => $posts[$s] ?? null)->filter()->values();
    }

    private function jsonld(array $crumbs, string $title, string $desc, string $url, string $date, array $faq, ?string $image = null): string
    {
        $items = [];
        foreach ($crumbs as $i => [$label, $u]) $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $label, 'item' => $u ?: $url];
        // the site name from settings (config('app.name') still holds the old brand)
        $org = ['@type' => 'Organization', 'name' => \App\Models\RgSetting::get('site_name', 'Tourist Guide Ph'), 'url' => url('/'), 'logo' => ['@type' => 'ImageObject', 'url' => url('/images/brand/icon-512.png')]];
        $article = ['@type' => 'Article', 'headline' => $title, 'description' => $desc, 'url' => $url, 'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'inLanguage' => 'en-PH', 'datePublished' => $date, 'dateModified' => $date, 'author' => $org, 'publisher' => $org];
        // the guide's hero photo with its credit (creator, licence, Commons page) when the media library knows it
        if ($image) $article['image'] = app(\App\Services\SchemaGenerator::class)->image($image);
        $graph = [
            ['@type' => 'BreadcrumbList', 'itemListElement' => $items],
            array_filter($article),
        ];
        if ($faq) {
            $graph[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($f['a'])]], $faq)];
        }
        return '<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
    }
}
