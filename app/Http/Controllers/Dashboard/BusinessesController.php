<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\RgAuditLog;
use App\Models\RgBusiness;
use App\Models\RgBusinessPhoto;
use App\Models\RgBusinessPlacement;
use App\Models\RgBusinessProduct;
use App\Services\AxisEvents;
use App\Services\BusinessCheck;
use App\Services\BusinessPublisher;
use App\Services\BusinessRecs;
use App\Services\BusinessStats;
use App\Services\TravelGeo;
use App\Support\BusinessMedia;
use App\Support\Phase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Dashboard > My businesses: free business profiles (App\Models\RgBusiness). An owner adds a business, its
 * products, photos and hours; on each save the rules check runs at once and, after the response, the full
 * check (with the AI), the publishing and the AI placement (App\Services\BusinessPublisher). Placements shows
 * where it is recommended and why; Insights the visitor numbers.
 */
class BusinessesController extends Controller
{
    public const MAX_PHOTOS = 12;

    private function open(): void
    {
        abort_unless(Phase::businessesOpen(), 404);
    }

    private function mine(RgBusiness $b): RgBusiness
    {
        abort_unless((int) $b->owner_id === (int) Auth::id(), 404);
        return $b;
    }

    public function index()
    {
        $this->open();
        $businesses = RgBusiness::where('owner_id', Auth::id())->withCount(['products', 'photos'])
            ->withCount(['placements as page_placements' => fn ($q) => $q->where('target_type', 'page')->where('status', 'active')])
            ->withCount(['placements as trip_placements' => fn ($q) => $q->where('target_type', 'trip')->where('status', 'active')])
            ->orderByDesc('updated_at')->get();
        $report = $businesses->isNotEmpty() ? BusinessStats::report($businesses->pluck('id')->all(), 30) : null;
        $per = $businesses->isNotEmpty() ? DB::table('rg_business_stats')->whereIn('business_id', $businesses->pluck('id'))
            ->where('day', '>=', now()->subDays(29)->toDateString())
            ->selectRaw('business_id, SUM(impressions) as impressions, SUM(clicks) as clicks, SUM(page_views) as page_views')
            ->groupBy('business_id')->get()->keyBy('business_id') : collect();
        return view('dashboard.businesses.index', compact('businesses', 'report', 'per'));
    }

    public function create(TravelGeo $geo)
    {
        $this->open();
        return view('dashboard.businesses.form', ['business' => null] + $this->formData($geo));
    }

    public function store(Request $request, TravelGeo $geo, BusinessCheck $check)
    {
        $this->open();
        $owner = Auth::user();
        $data = $this->validated($request, $geo, null);
        $b = new RgBusiness();
        $b->forceFill($data + ['owner_id' => $owner->id, 'slug' => RgBusiness::uniqueSlug($data['name']), 'status' => 'draft']);
        $b->save();
        $this->saveMedia($request, $b);
        // a traveler account that adds a business has its business tools switched on
        if ($owner->isTraveler()) {
            $owner->forceFill(['account_type' => 'business', 'business_enabled_at' => $owner->business_enabled_at ?? now()])->save();
            AxisEvents::forAccount('account.business_enabled', $owner);
        }
        RgAuditLog::record('business_created', ['target_type' => 'business', 'target_id' => $b->id]);
        AxisEvents::forBusiness('business.created', $b->fresh());
        $res = $this->afterSave($b, $check);
        return redirect()->route('dashboard.businesses.edit', $b)->with('flash', $this->savedMessage($res, true));
    }

    public function edit(RgBusiness $business, TravelGeo $geo)
    {
        $this->open();
        $b = $this->mine($business)->load(['products', 'photos']);
        return view('dashboard.businesses.form', ['business' => $b, 'notes' => BusinessCheck::notes($b)] + $this->formData($geo));
    }

    public function update(Request $request, RgBusiness $business, TravelGeo $geo, BusinessCheck $check)
    {
        $this->open();
        $b = $this->mine($business);
        $data = $this->validated($request, $geo, $b);
        if ($data['name'] !== $b->name && $b->status !== 'published') $data['slug'] = RgBusiness::uniqueSlug($data['name'], $b->id);
        $b->forceFill($data)->save();
        $this->saveMedia($request, $b);
        $b->touch();
        RgAuditLog::record('business_updated', ['target_type' => 'business', 'target_id' => $b->id]);
        $res = $this->afterSave($b, $check);
        return redirect()->route('dashboard.businesses.edit', $b)->with('flash', $this->savedMessage($res, false));
    }

    /** "Check again": the full check (with the AI) and the placement now, not after the response. */
    public function check(RgBusiness $business, BusinessPublisher $publisher)
    {
        $this->open();
        $b = $this->mine($business);
        $res = $publisher->refresh($b, true);
        return redirect()->route('dashboard.businesses.edit', $b)->with('flash', $this->savedMessage($res, false));
    }

    public function destroy(RgBusiness $business)
    {
        $this->open();
        $b = $this->mine($business);
        foreach ($b->photos as $p) BusinessMedia::delete($p->path);
        foreach ($b->products as $p) BusinessMedia::delete($p->photo_path);
        BusinessMedia::delete($b->logo_path);
        DB::transaction(function () use ($b) {
            RgBusinessPhoto::where('business_id', $b->id)->delete();
            RgBusinessProduct::where('business_id', $b->id)->delete();
            RgBusinessPlacement::where('business_id', $b->id)->delete();
            DB::table('rg_business_stats')->where('business_id', $b->id)->delete();
            $b->delete();
        });
        BusinessRecs::flush();
        RgAuditLog::record('business_deleted', ['target_type' => 'business', 'target_id' => $business->id]);
        return redirect()->route('dashboard.businesses.index')->with('flash', 'The business was deleted.');
    }

    /** Where the business is recommended, why, and how each placement does. */
    public function placements(RgBusiness $business)
    {
        $this->open();
        $b = $this->mine($business);
        $placements = RgBusinessPlacement::where('business_id', $b->id)->orderByRaw("CASE status WHEN 'active' THEN 0 ELSE 1 END")
            ->orderBy('target_type')->orderByDesc('score')->get();
        $stats = DB::table('rg_business_stats')->where('business_id', $b->id)->where('day', '>=', now()->subDays(29)->toDateString())
            ->selectRaw('surface, page_key, SUM(impressions) as impressions, SUM(clicks) as clicks, SUM(trip_adds) as trip_adds')
            ->groupBy('surface', 'page_key')->get();
        $byPage = $stats->where('surface', 'keyword')->keyBy('page_key');
        $trip = $stats->where('surface', 'trip');
        return view('dashboard.businesses.placements', compact('b', 'placements', 'byPage', 'trip'));
    }

    public function insights(Request $request)
    {
        $this->open();
        $businesses = RgBusiness::where('owner_id', Auth::id())->orderBy('name')->get(['id', 'name', 'slug', 'status']);
        $days = in_array((int) $request->query('days'), [7, 30, 90], true) ? (int) $request->query('days') : 30;
        $one = $request->query('business') ? $businesses->firstWhere('id', (int) $request->query('business')) : null;
        $ids = $one ? [$one->id] : $businesses->pluck('id')->all();
        $report = BusinessStats::report($ids, $days);
        $pageIds = collect($report['pages'])->map(fn ($p) => (int) substr($p['page_key'], 5))->filter()->unique()->all();
        $pageTitles = $pageIds ? DB::table('rg_seo_pages')->whereIn('id', $pageIds)->get(['id', 'slug', 'h1', 'title'])->keyBy('id') : collect();
        return view('dashboard.businesses.insights', compact('businesses', 'days', 'one', 'report', 'pageTitles'));
    }

    // ---------------------------------------------------------------------------------

    /** The rules check now; the full check, publishing and placement after the response. */
    private function afterSave(RgBusiness $b, BusinessCheck $check): array
    {
        $b->refresh();
        $res = $check->run($b, false);
        // without an AI check to wait for, the status changes now (published, or back to draft)
        app(BusinessPublisher::class)->applyStatus($b, $res);
        $id = $b->id;
        \Illuminate\Support\defer(function () use ($id) {
            if ($fresh = RgBusiness::find($id)) app(BusinessPublisher::class)->refresh($fresh);
        });
        return $res + ['status' => $b->status];
    }

    private function savedMessage(array $res, bool $new): string
    {
        $saved = $new ? 'Your business is saved.' : 'Saved.';
        if (($res['status'] ?? '') === 'hidden') return $saved . ' It is hidden by our team, so it does not show on the site. Contact us if you think this is a mistake.';
        if ($res['missing'] || $res['problems']) return $saved . ' A few things are still needed before it can go live: see the checklist below.';
        if (!empty($res['pending'])) return $saved . ' We are checking it now; it goes live in a minute or two when everything looks right.';
        return $saved . ' It is live, and we are placing it on the guides near you.';
    }

    private function formData(TravelGeo $geo): array
    {
        $provinces = $geo->provinces();
        sort($provinces);
        $towns = [];
        foreach ($provinces as $p) {
            $list = [];
            foreach ($geo->townsOf($p) as $k => $t) $list[] = [$k, $t['n']];
            usort($list, fn ($a, $b) => strcmp($a[1], $b[1]));
            $towns[$p] = $list;
        }
        return ['provinces' => $provinces, 'towns' => $towns];
    }

    private function validated(Request $request, TravelGeo $geo, ?RgBusiness $b): array
    {
        $v = $request->validate([
            'name' => 'required|string|max:160',
            'type' => ['required', Rule::in(array_keys(RgBusiness::TYPES))],
            'short_description' => 'nullable|string|max:200',
            'description' => 'nullable|string|max:5000',
            'province' => ['nullable', 'string', Rule::in($geo->provinces())],
            'town' => 'nullable|string|max:120',
            'barangay' => 'nullable|string|max:120',
            'address' => 'nullable|string|max:255',
            'lat' => 'nullable|numeric|between:4,22',
            'lng' => 'nullable|numeric|between:114,128',
            'phone' => ['nullable', 'string', 'max:40', 'regex:~^[0-9+()\-\s./]{6,40}$~'],
            'email' => 'nullable|email|max:160',
            'website' => 'nullable|string|max:255',
            'facebook' => 'nullable|string|max:255',
            'messenger' => 'nullable|string|max:255',
            'hours' => 'nullable|array',
            'hours.*.open' => 'nullable|date_format:H:i',
            'hours.*.close' => 'nullable|date_format:H:i',
            'hours.*.closed' => 'nullable|boolean',
            'price_range' => ['nullable', Rule::in(array_keys(RgBusiness::PRICE_RANGES))],
            'amenities' => 'nullable|array',
            'amenities.*' => ['string', Rule::in(array_keys(RgBusiness::AMENITIES))],
            'logo' => 'nullable|image|max:4096',
            'remove_logo' => 'nullable|boolean',
            'photos' => 'nullable|array|max:' . self::MAX_PHOTOS,
            'photos.*' => 'image|max:8192',
            'photo_delete' => 'nullable|array', 'photo_delete.*' => 'integer',
            'photo_order' => 'nullable|string|max:400',
            'photo_caption' => 'nullable|array', 'photo_caption.*' => 'nullable|string|max:200',
            'products' => 'nullable|array|max:60',
            'products.*.id' => 'nullable|integer',
            'products.*.name' => 'nullable|string|max:160',
            'products.*.description' => 'nullable|string|max:500',
            'products.*.price' => 'nullable|numeric|min:0|max:9999999',
            'products.*.price_note' => 'nullable|string|max:60',
            'products.*.photo' => 'nullable|image|max:4096',
            'products.*.remove' => 'nullable|boolean',
            'products.*.remove_photo' => 'nullable|boolean',
        ], [
            'phone.regex' => 'Use numbers, spaces and + ( ) - only for the phone.',
            'lat.between' => 'The map pin must be in the Philippines.',
            'lng.between' => 'The map pin must be in the Philippines.',
            'province.in' => 'Pick the province from the list.',
        ]);

        $town = null;
        if (!empty($v['province']) && !empty($v['town'])) {
            $town = $geo->town($v['province'], $v['town']) ?? $geo->findTown($v['town'], $v['province']);
            if (!$town) throw \Illuminate\Validation\ValidationException::withMessages(['town' => 'Pick the town from the list.']);
        }
        $hours = [];
        foreach (array_keys(RgBusiness::DAYS) as $d) {
            $h = $v['hours'][$d] ?? [];
            $closed = !empty($h['closed']);
            if ($closed || !empty($h['open']) || !empty($h['close'])) $hours[$d] = ['open' => $closed ? null : ($h['open'] ?? null), 'close' => $closed ? null : ($h['close'] ?? null), 'closed' => $closed];
        }
        $lat = isset($v['lat']) && $v['lat'] !== '' ? round((float) $v['lat'], 7) : null;
        $lng = isset($v['lng']) && $v['lng'] !== '' ? round((float) $v['lng'], 7) : null;
        return [
            'name' => trim($v['name']),
            'type' => $v['type'],
            'short_description' => self::text($v['short_description'] ?? null),
            'description' => self::text($v['description'] ?? null, true),
            'province' => $v['province'] ?? null,
            'town' => $town['n'] ?? null,
            'town_key' => $town ? $v['province'] . '|' . $town['k'] : null,
            'barangay' => self::text($v['barangay'] ?? null),
            'address' => self::text($v['address'] ?? null),
            'lat' => $lat !== null && $lng !== null ? $lat : null,
            'lng' => $lat !== null && $lng !== null ? $lng : null,
            'phone' => self::text($v['phone'] ?? null),
            'email' => self::text($v['email'] ?? null),
            'website' => self::url($v['website'] ?? null, 'website'),
            'facebook' => self::url($v['facebook'] ?? null, 'facebook'),
            'messenger' => self::url($v['messenger'] ?? null, 'messenger'),
            'hours' => $hours ?: null,
            'price_range' => $v['price_range'] ?? null,
            'amenities' => array_values(array_unique($v['amenities'] ?? [])) ?: null,
        ];
    }

    private static function text(?string $s, bool $multiline = false): ?string
    {
        $s = trim((string) $s);
        if (!$multiline) $s = (string) preg_replace('~\s+~u', ' ', $s);
        else $s = (string) preg_replace("~\n{3,}~", "\n\n", str_replace("\r", '', $s));
        return $s === '' ? null : $s;
    }

    /** https:// links only; a bare Facebook page name or Messenger user becomes its link. */
    private static function url(?string $s, string $field): ?string
    {
        $s = trim((string) $s);
        if ($s === '') return null;
        if ($field === 'facebook' && !preg_match('~[./]~', $s)) $s = 'https://www.facebook.com/' . ltrim($s, '@');
        if ($field === 'messenger' && !preg_match('~[./]~', $s)) $s = 'https://m.me/' . ltrim($s, '@');
        if (!preg_match('~^https?://~i', $s)) $s = 'https://' . ltrim($s, '/');
        $s = (string) preg_replace('~^http://~i', 'https://', $s);
        $host = strtolower((string) parse_url($s, PHP_URL_HOST));
        if (!filter_var($s, FILTER_VALIDATE_URL) || !str_contains($host, '.')) {
            throw \Illuminate\Validation\ValidationException::withMessages([$field => 'That does not look like a link. Paste the full address, like https://...']);
        }
        if ($field === 'facebook' && !preg_match('~(^|\.)(facebook\.com|fb\.com|fb\.me)$~', $host)) {
            throw \Illuminate\Validation\ValidationException::withMessages([$field => 'Paste the link to your Facebook page.']);
        }
        if ($field === 'messenger' && !preg_match('~(^|\.)(m\.me|messenger\.com|facebook\.com)$~', $host)) {
            throw \Illuminate\Validation\ValidationException::withMessages([$field => 'Paste your Messenger link (m.me/...).']);
        }
        return mb_substr($s, 0, 255);
    }

    /** Logo, photos (new, deleted, order, captions) and products (new, changed, removed, order). */
    private function saveMedia(Request $request, RgBusiness $b): void
    {
        $dir = 'business-media/' . $b->id;
        if ($request->boolean('remove_logo') && $b->logo_path) {
            BusinessMedia::delete($b->logo_path);
            $b->forceFill(['logo_path' => null])->save();
        }
        if ($request->hasFile('logo')) {
            BusinessMedia::delete($b->logo_path);
            $b->forceFill(['logo_path' => BusinessMedia::store($request->file('logo'), $dir, 800)])->save();
        }

        $photos = RgBusinessPhoto::where('business_id', $b->id)->get()->keyBy('id');
        foreach ((array) $request->input('photo_delete', []) as $id) {
            if ($p = $photos[(int) $id] ?? null) { BusinessMedia::delete($p->path); $p->delete(); $photos->forget($p->id); }
        }
        foreach ((array) $request->input('photo_caption', []) as $id => $cap) {
            if ($p = $photos[(int) $id] ?? null) $p->update(['caption' => self::text($cap)]);
        }
        $order = array_values(array_filter(array_map('intval', explode(',', (string) $request->input('photo_order', '')))));
        foreach ($order as $i => $id) if ($p = $photos[$id] ?? null) $p->update(['sort_order' => $i + 1]);
        $room = self::MAX_PHOTOS - $photos->count();
        $next = (int) ($photos->max('sort_order') ?? 0);
        foreach (array_slice((array) $request->file('photos', []), 0, max(0, $room)) as $file) {
            RgBusinessPhoto::create(['business_id' => $b->id, 'path' => BusinessMedia::store($file, $dir), 'sort_order' => ++$next]);
        }

        if ($request->has('products')) {
            $existing = RgBusinessProduct::where('business_id', $b->id)->get()->keyBy('id');
            $sort = 0;
            foreach ((array) $request->input('products', []) as $i => $row) {
                $p = !empty($row['id']) ? ($existing[(int) $row['id']] ?? null) : null;
                $name = self::text($row['name'] ?? null);
                if (!empty($row['remove']) || (!$name && !$p)) {
                    if ($p) { BusinessMedia::delete($p->photo_path); $p->delete(); }
                    continue;
                }
                if (!$name) continue;
                $p ??= new RgBusinessProduct(['business_id' => $b->id]);
                $p->fill([
                    'name' => $name,
                    'description' => self::text($row['description'] ?? null),
                    'price' => isset($row['price']) && $row['price'] !== '' ? round((float) $row['price'], 2) : null,
                    'price_note' => self::text($row['price_note'] ?? null),
                    'sort_order' => ++$sort,
                ]);
                if (!empty($row['remove_photo']) && $p->photo_path) { BusinessMedia::delete($p->photo_path); $p->photo_path = null; }
                if ($file = $request->file("products.$i.photo")) { BusinessMedia::delete($p->photo_path); $p->photo_path = BusinessMedia::store($file, $dir . '/products', 1000); }
                $p->business_id = $b->id;
                $p->save();
            }
        }

        $first = RgBusinessPhoto::where('business_id', $b->id)->orderBy('sort_order')->orderBy('id')->value('path');
        $b->forceFill(['cover_path' => $first])->save();
    }
}
