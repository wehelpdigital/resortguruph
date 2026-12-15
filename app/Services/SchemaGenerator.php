<?php

namespace App\Services;

use App\Models\RgBlogPost;
use App\Models\RgKeyword;
use App\Models\RgListing;
use App\Models\RgResort;
use App\Models\RgSetting;
use Illuminate\Support\Collection;

class SchemaGenerator
{
    /** The site's home URL with a trailing slash, for the @id of the site-wide nodes. */
    public static function home(): string
    {
        return rtrim(url('/'), '/') . '/';
    }

    public static function siteName(): string
    {
        return (string) RgSetting::get('site_name', 'Tourist Guide Ph');
    }

    /**
     * The publisher of every page: one Organization with a stable @id (home URL + #organization),
     * the same name, URL and logo everywhere. Pages other than the homepage print it in full as
     * their publisher, so it can be read on its own.
     */
    public function publisher(): array
    {
        return [
            '@type' => 'Organization',
            '@id' => self::home() . '#organization',
            'name' => self::siteName(),
            'url' => self::home(),
            'logo' => ['@type' => 'ImageObject', 'url' => url('/images/brand/icon-512.png'), 'width' => 512, 'height' => 512],
        ];
    }

    /** The WebSite a page belongs to (its isPartOf), by @id. */
    public function websiteRef(): array
    {
        return ['@type' => 'WebSite', '@id' => self::home() . '#website', 'name' => self::siteName(), 'url' => self::home()];
    }

    public function organization(): array
    {
        $sameAs = array_values(array_filter(array_map(fn ($k) => trim((string) RgSetting::get($k)), ['social_facebook', 'social_instagram', 'social_twitter'])));
        return array_filter(['@context' => 'https://schema.org'] + $this->publisher() + [
            'email' => 'contact@touristguide.ph',
            'sameAs' => $sameAs,
        ], fn ($v) => $v !== [] && $v !== '' && $v !== null);
    }

    public function website(): array
    {
        $url = self::home();
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => $url . '#website',
            'name' => self::siteName(),
            'alternateName' => 'TouristGuide.ph',
            'url' => $url,
            'inLanguage' => 'en-PH',
            'publisher' => ['@id' => $url . '#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    // any page opened with ?q= shows the site search with that query (public-header.blade.php)
                    'urlTemplate' => $url . '?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    public function breadcrumb(array $trail): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($trail)->values()->map(fn($t, $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $t['name'],
                'item' => $t['url'],
            ])->all(),
        ];
    }

    public function faqPage(array $faqs): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => collect($faqs)->map(fn($f) => [
                '@type' => 'Question',
                'name' => $f['question'] ?? '',
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => strip_tags($f['answer'] ?? ''),
                ],
            ])->values()->all(),
        ];
    }

    public function lodgingBusiness(RgResort $resort): array
    {
        $address = array_filter([
            '@type' => 'PostalAddress',
            'streetAddress' => $resort->address ?? null,
            'addressLocality' => $resort->city ?? null,
            'addressRegion' => $resort->province ?? null,
            'addressCountry' => 'PH',
        ]);

        $images = [];
        if ($resort->hero_path) $images[] = asset('storage/' . $resort->hero_path);
        if ($resort->logo_path) $images[] = asset('storage/' . $resort->logo_path);

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'LodgingBusiness',
            'name' => $resort->name,
            'description' => $resort->tagline ?: strip_tags($resort->description_html ?? ''),
            'url' => url('/listing/' . $resort->slug),
            'address' => $address,
            'telephone' => $resort->phone ?? null,
            'email' => $resort->email ?? null,
            'priceRange' => $resort->price_range ?? null,
        ];
        if ($images) $schema['image'] = $images;
        if ($resort->lat && $resort->lng) {
            $schema['geo'] = [
                '@type' => 'GeoCoordinates',
                'latitude' => (float) $resort->lat,
                'longitude' => (float) $resort->lng,
            ];
        }
        if (!empty($resort->amenities_json)) {
            $amenities = json_decode($resort->amenities_json, true) ?: [];
            if ($amenities) {
                $schema['amenityFeature'] = array_values(array_map(fn($a) => [
                    '@type' => 'LocationFeatureSpecification',
                    'name' => $a,
                    'value' => true,
                ], (array) $amenities));
            }
        }
        return array_filter($schema, fn($v) => $v !== null && $v !== '');
    }

    public function itemList(Collection $listings, RgKeyword $keyword): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => ucwords($keyword->phrase),
            'numberOfItems' => $listings->count(),
            'itemListElement' => $listings->values()->map(function ($l, $idx) {
                $r = $l->resort;
                if (!$r) return null;
                return [
                    '@type' => 'ListItem',
                    'position' => $idx + 1,
                    'item' => array_filter([
                        '@type' => 'LodgingBusiness',
                        'name' => $r->name,
                        'url' => url('/listing/' . $r->slug),
                        'image' => $r->hero_path ? asset('storage/' . $r->hero_path) : null,
                        'address' => array_filter([
                            '@type' => 'PostalAddress',
                            'addressLocality' => $r->city,
                            'addressRegion' => $r->province,
                            'addressCountry' => 'PH',
                        ]),
                    ], fn ($v) => $v !== null && $v !== ''),
                ];
            })->filter()->values()->all(),
        ];
    }

    /**
     * Article schema for keyword landing pages. Provides Google + AI engines with
     * author, publish/modify dates, image, and publisher info — material for the
     * E-E-A-T signals that drive Helpful Content + AI Overviews ranking.
     */
    public function article(\App\Models\RgSeoPage $page, ?\App\Models\RgAuthor $author, ?string $imageUrl, string $url): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $page->h1 ?: $page->title,
            'description' => $page->meta_description,
            'url' => $url,
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'datePublished' => optional($page->published_at ?? $page->created_at)->toIso8601String(),
            'dateModified' => optional($page->updated_at)->toIso8601String(),
            'publisher' => $this->publisher(),
            'isPartOf' => $this->websiteRef(),
            'inLanguage' => 'en-PH',
        ];
        if ($author) {
            $schema['author'] = $this->person($author);
        } else {
            $schema['author'] = $this->publisher();
        }
        if ($imageUrl) {
            $schema['image'] = $this->image($imageUrl);
        }
        return array_filter($schema, fn($v) => $v !== null && $v !== '' && $v !== []);
    }

    /**
     * The writer who signs a guide or post, the same node (and @id) on every page they sign.
     * There is no author page (/author/{slug} is a 404), so no url.
     */
    public function person(\App\Models\RgAuthor $author): array
    {
        return array_filter([
            '@type' => 'Person',
            '@id' => self::home() . '#author-' . \Illuminate\Support\Str::slug((string) $author->name),
            'name' => $author->name,
            'image' => \App\Support\Img::absolute((string) $author->avatarUrl()) ?: null,
            'jobTitle' => $author->role ?: null,
            'description' => $author->bio ?: null,
            // no sameAs: the profile handles are not confirmed to belong to the byline, and a sameAs
            // to someone else's account would say the writer is that person
        ], fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    /**
     * ImageObject for one of our photos (absolute URL, size, caption and, when the media
     * library knows the credit, creator / license / acquireLicensePage); an outside image
     * stays a plain URL.
     */
    public function image(?string $src, string $caption = ''): array|string|null
    {
        $src = trim((string) $src);
        if ($src === '') return null;
        if (\App\Support\Img::info($src) === null && preg_match('~^(https?:)?//~i', $src)) return $src;
        return \App\Support\Img::object($src, $caption);
    }

    /**
     * TouristDestination for a town or province guide (/tourist-spots-in-{town}-{province},
     * /tourist-spots-in-{province}) with its position from database/data/trip_geo.json.
     * Null for other pages or a place the file does not know.
     */
    public function touristDestination(\App\Models\RgSeoPage $page, string $url, ?string $imageUrl = null): ?array
    {
        if (!preg_match('~^tourist-spots?-in-([a-z0-9-]+)$~', (string) $page->slug, $m)) return null;
        $rest = $m[1];
        $geo = app(\App\Services\TravelGeo::class);
        $provs = $geo->provinces();
        usort($provs, fn ($a, $b) => strlen($b) <=> strlen($a)); // "davao-del-norte" before "norte"
        $place = null;
        $prov = null;
        foreach ($provs as $p) {
            $ps = \Illuminate\Support\Str::slug($p);
            if ($rest === $ps) { $prov = $p; $place = $geo->province($p); break; }
            if (str_ends_with($rest, '-' . $ps)) {
                $town = $geo->town($p, str_replace('-', ' ', substr($rest, 0, -strlen($ps) - 1)));
                if ($town) { $prov = $p; $place = $town; break; }
            }
        }
        if (!$place || empty($place['ll'])) return null;
        $isProvince = !isset($place['n']);
        $name = $isProvince ? $prov : $place['n'] . ', ' . $prov;
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'TouristDestination',
            'name' => $name,
            'description' => $page->meta_description,
            'url' => $url,
            'geo' => ['@type' => 'GeoCoordinates', 'latitude' => (float) $place['ll'][0], 'longitude' => (float) $place['ll'][1]],
            'containedInPlace' => $isProvince
                ? ['@type' => 'Country', 'name' => 'Philippines']
                : ['@type' => 'AdministrativeArea', 'name' => $prov, 'containedInPlace' => ['@type' => 'Country', 'name' => 'Philippines']],
        ];
        if ($imageUrl) $schema['image'] = $this->image($imageUrl);
        return array_filter($schema, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }

    /**
     * AggregateRating + Review schema rolled into a TouristAttraction so the
     * stars surface on the SERP. Includes the individual reviews as Review
     * entities for richer rich-result eligibility.
     */
    public function aggregateRating(RgKeyword $keyword, \Illuminate\Support\Collection $reviews, string $url): array
    {
        $count = $reviews->count();
        $avg = $count > 0 ? round($reviews->avg('rating'), 2) : 0;
        $reviewItems = $reviews->map(function ($r) {
            return [
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $r->reviewer_name],
                'datePublished' => optional($r->review_date)->format('Y-m-d'),
                'reviewRating' => [
                    '@type' => 'Rating',
                    'ratingValue' => (int) $r->rating,
                    'bestRating' => 5,
                    'worstRating' => 1,
                ],
                'reviewBody' => $r->review_text,
            ];
        })->all();

        return [
            '@context' => 'https://schema.org',
            '@type' => 'TouristAttraction',
            'name' => ucwords($keyword->phrase) . ' destinations',
            'url' => $url,
            'aggregateRating' => [
                '@type' => 'AggregateRating',
                'ratingValue' => $avg,
                'reviewCount' => $count,
                'bestRating' => 5,
                'worstRating' => 1,
            ],
            'review' => $reviewItems,
        ];
    }

    public function blogPosting(RgBlogPost $post, ?\App\Models\RgAuthor $author = null): array
    {
        $url = route('blog.show', $post->slug);
        $published = $post->published_at ? \Carbon\Carbon::parse($post->published_at) : $post->created_at;
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => \Illuminate\Support\Str::limit((string) $post->title, 110, ''),
            'description' => $post->meta_description ?: $post->excerpt,
            'datePublished' => optional($published)->toIso8601String(),
            'dateModified' => optional($post->updated_at ?? $published)->toIso8601String(),
            'url' => $url,
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'inLanguage' => 'en-PH',
            'publisher' => $this->publisher(),
            'isPartOf' => $this->websiteRef(),
            // the persona who signs the post (rg_author_id), else the site
            'author' => $author ? $this->person($author) : $this->publisher(),
        ];
        $tags = array_values(array_filter(array_map('trim', preg_split('/[,;]/', (string) $post->tags))));
        if ($tags) $schema['keywords'] = implode(', ', array_slice($tags, 0, 10));
        if ($post->cover_path) {
            // the cover with its photo credit (creator, licence, Commons or Flickr page) when known
            $schema['image'] = $this->image('/storage/' . ltrim($post->cover_path, '/'));
        }
        return array_filter($schema, fn($v) => $v !== null && $v !== '' && $v !== []);
    }

    public function collectionPage(string $name, string $description, array $itemUrls): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $name,
            'description' => $description,
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => count($itemUrls),
                'itemListElement' => array_map(fn($u, $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'url' => $u,
                ], $itemUrls, array_keys($itemUrls)),
            ],
        ];
    }

    public function emit(array $schema): string
    {
        // JSON_HEX_TAG: a "</script>" typed into an FAQ answer or the admin's custom schema cannot end the tag
        return '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>';
    }
}
