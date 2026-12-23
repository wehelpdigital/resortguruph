<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RgSeoPage extends Model
{
    protected $table = 'rg_seo_pages';

    protected $fillable = [
        'keyword_id', 'slug', 'title', 'meta_title', 'meta_description', 'meta_keywords',
        'canonical_url', 'robots', 'og_image_path', 'h1', 'subtitle', 'tldr', 'wwww_json',
        'intro_html', 'body_html', 'faq_json', 'schema_json', 'fallback_listing_html',
        'is_published', 'is_primary', 'published_at', 'pageviews_30d', 'pageviews_total',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'is_primary' => 'boolean',
        'published_at' => 'datetime',
        'wwww_json' => 'array',
    ];

    /** Pages merged into another one (database/data/redirects.php) answer with a 301: no list or sitemap links them. */
    protected static function booted(): void
    {
        static::addGlobalScope('notMerged', function ($query) {
            $query->whereNotIn($query->getModel()->qualifyColumn('slug'), array_map('strval', array_keys(\App\Support\Redirects::map())));
        });
    }

    /** A canonical that names a merged page follows its redirect; one that comes back to this page is none. */
    public function getCanonicalUrlAttribute($value)
    {
        $to = \App\Support\Redirects::target((string) parse_url((string) $value, PHP_URL_PATH));
        if ($to === null) return $value;
        return trim($to, '/') === $this->slug ? null : $to;
    }

    public function keyword()
    {
        return $this->belongsTo(RgKeyword::class, 'keyword_id');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
