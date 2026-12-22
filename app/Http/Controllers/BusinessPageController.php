<?php

namespace App\Http\Controllers;

use App\Models\RgBusiness;
use App\Services\BusinessStats;
use App\Services\SchemaGenerator;
use App\Support\Behavior;
use App\Support\Phase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * GET /business/{slug}: the public page of a free business profile. Only a published business is public;
 * its owner (and the admin) can open a draft or hidden one as a preview, kept out of search engines.
 * A page view is counted here (not by the beacon): once per visitor session per 30 minutes, never for
 * robots, the owner or a heatmap frame; ?src=search also counts a click from the site search.
 */
class BusinessPageController extends Controller
{
    public function show(Request $request, string $slug, SchemaGenerator $schema)
    {
        $b = RgBusiness::where('slug', $slug)->first();
        abort_unless($b, 404);
        $isOwner = (int) Auth::guard('web')->id() === (int) $b->owner_id;
        $isAdmin = Auth::guard('admin')->check();
        $preview = !$b->isPublished() || !Phase::businessesOpen();
        if ($preview && !$isOwner && !$isAdmin) abort(404);

        $b->load(['products' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'), 'photos' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
            'videos' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')]);

        if (!$preview && !$isOwner && !Behavior::isBot($request->userAgent()) && !Behavior::heatmapMode($request)) {
            $this->countView($request, $b);
        }

        // the guides that recommend it (internal links, best match first)
        $guides = collect();
        try {
            $guides = DB::table('rg_business_placements as pl')->join('rg_seo_pages as p', 'p.id', '=', 'pl.page_id')
                ->where('pl.business_id', $b->id)->where('pl.target_type', 'page')->where('pl.status', 'active')->where('p.is_published', true)
                ->orderByDesc('pl.score')->limit(6)->get(['p.slug', 'p.h1', 'p.title']);
        } catch (\Throwable $e) {
            // placements not migrated yet
        }

        $jsonld = $schema->emit($this->schema($b)) . $schema->emit($schema->breadcrumb(array_values(array_filter([
            ['name' => 'Home', 'url' => url('/')],
            $b->province ? ['name' => $b->province, 'url' => null] : null,
            ['name' => $b->name, 'url' => $b->url()],
        ], fn ($c) => $c && $c['url']))));

        $response = response()->view('business-page', compact('b', 'jsonld', 'preview', 'isOwner', 'guides'));
        if ($preview) $response->header('X-Robots-Tag', 'noindex, nofollow');
        return $response;
    }

    private function countView(Request $request, RgBusiness $b): void
    {
        $key = 'bz_seen.' . $b->id;
        $last = (int) $request->session()->get($key, 0);
        if ($last && time() - $last < 1800) return;
        $request->session()->put($key, time());
        $rows = [[$b->id, 'business', '', ['page_views' => 1]]];
        if ($request->query('src') === 'search') $rows[] = [$b->id, 'search', '', ['clicks' => 1]];
        BusinessStats::add($rows);
    }

    /** schema.org LocalBusiness (or its subtype for the business type) with the products as offers. */
    private function schema(RgBusiness $b): array
    {
        $images = array_values(array_filter(array_merge($b->photos->map(fn ($p) => $p->url())->all(), [$b->logoUrl()])));
        $abs = fn (?string $u) => $u && str_starts_with($u, '/') ? url($u) : $u;
        $days = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'];
        $hours = [];
        foreach ((array) $b->hours as $d => $h) {
            if (!isset($days[$d]) || !empty($h['closed']) || empty($h['open']) || empty($h['close'])) continue;
            $hours[] = ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => 'https://schema.org/' . $days[$d], 'opens' => $h['open'], 'closes' => $h['close']];
        }
        $offers = [];
        foreach ($b->products->take(50) as $p) {
            $item = array_filter(['@type' => in_array($b->type, ['tour', 'activity', 'spa', 'transport'], true) ? 'Service' : 'Product', 'name' => $p->name,
                'description' => $p->description, 'image' => $abs($p->photoUrl())]);
            $offer = ['@type' => 'Offer', 'itemOffered' => $item];
            if ($p->price !== null) $offer += ['price' => number_format((float) $p->price, 2, '.', ''), 'priceCurrency' => 'PHP'];
            $offers[] = $offer;
        }
        $data = [
            '@context' => 'https://schema.org',
            '@type' => $b->schemaType(),
            '@id' => $b->url() . '#business',
            'name' => $b->name,
            'description' => Str::limit(trim((string) ($b->short_description ?: preg_replace('~\s+~', ' ', (string) $b->description))), 300),
            'url' => $b->url(),
            'image' => array_map($abs, $images) ?: null,
            'logo' => $abs($b->logoUrl()),
            'telephone' => $b->phone,
            'email' => $b->email,
            'priceRange' => RgBusiness::PRICE_RANGES[$b->price_range][1] ?? null,
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => trim(implode(', ', array_filter([$b->address, $b->barangay]))) ?: null,
                'addressLocality' => $b->town,
                'addressRegion' => $b->province,
                'addressCountry' => 'PH',
            ]),
            'geo' => $b->lat && $b->lng ? ['@type' => 'GeoCoordinates', 'latitude' => $b->lat, 'longitude' => $b->lng] : null,
            'hasMap' => $b->lat && $b->lng ? 'https://www.google.com/maps?q=' . $b->lat . ',' . $b->lng : null,
            'openingHoursSpecification' => $hours ?: null,
            'amenityFeature' => array_map(fn ($a) => ['@type' => 'LocationFeatureSpecification', 'name' => RgBusiness::AMENITIES[$a] ?? $a, 'value' => true], array_values(array_filter((array) $b->amenities, fn ($a) => isset(RgBusiness::AMENITIES[$a])))) ?: null,
            'sameAs' => array_values(array_filter([$b->website, $b->facebook])) ?: null,
            'hasOfferCatalog' => $offers ? ['@type' => 'OfferCatalog', 'name' => 'Products and services', 'itemListElement' => $offers] : null,
        ];
        // amenityFeature is for places to stay and visit; a shop or restaurant leaves it out
        if (!in_array($b->type, ['resort', 'hotel', 'inn', 'activity', 'spa'], true)) unset($data['amenityFeature']);
        return array_filter($data, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }
}
