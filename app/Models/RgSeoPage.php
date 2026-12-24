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

    /**
     * A canonical that names a merged page (database/data/redirects.php) follows its redirect, so the page
     * that replaced it never points back at a URL that redirects to itself. A page marked 'own_canonical' in
     * database/data/page_meta.php has none: it answers for its own URL.
     */
    public function getCanonicalUrlAttribute($value)
    {
        if (\App\Support\PageMeta::ownCanonical((string) ($this->attributes['slug'] ?? ''))) return null;
        $path = (string) parse_url((string) $value, PHP_URL_PATH);
        return ($path !== '' ? \App\Support\Redirects::target($path) : null) ?? $value;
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
