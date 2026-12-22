<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\RgAuditLog;
use App\Models\RgBusiness;
use App\Models\RgBusinessPhoto;
use App\Models\RgBusinessPlacement;
use App\Models\RgBusinessProduct;
use App\Models\RgBusinessVideo;
use App\Services\AxisEvents;
use App\Services\BusinessCheck;
use App\Services\BusinessPublisher;
use App\Services\BusinessRecs;
use App\Services\BusinessStats;
use App\Services\TravelGeo;
use App\Services\YouTubeVideos;
use App\Support\BusinessMedia;
use App\Support\Phase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Dashboard > My businesses: free business profiles (App\Models\RgBusiness). An owner starts a business with
 * its name, type and town, then fills in the editor's steps (STEPS): the basics, photos and videos, location,
 * contact, products, hours and more. On each save the rules check runs at once and, after the response, the
 * full check (with the AI), the publishing and the AI placement (App\Services\BusinessPublisher). Photos, the
 * logo and YouTube videos save on their own (JSON endpoints below) and answer with the business's state, so
 * the editor's checklist follows along. Placements shows where it is recommended and why; Insights the numbers.
 */
class BusinessesController extends Controller
{
    public const MAX_PHOTOS = 40;

    public const MAX_VIDEOS = 10;

    /** The editor's steps, in order (the URL fragment opens one). */
    public const STEPS = [
        'basics' => 'The basics',
        'media' => 'Photos and videos',
        'location' => 'Location',
        'contact' => 'Contact',
        'products' => 'Products and services',
        'more' => 'Hours and more',
    ];

    /** The step of each BusinessCheck::missing() key. */
    public const MISSING_STEP = ['name' => 'basics', 'type' => 'basics', 'short_description' => 'basics', 'description' => 'basics', 'photos' => 'media', 'town' => 'location', 'contact' => 'contact'];

    private function open(): void
    {
        abort_unless(Phase::businessesOpen(), 404);
    }

    private function mine(RgBusiness $b): RgBusiness
    {
        abort_unless((int) $b->owner_id === (int) Auth::id(), 404);
        return $b;
    }

    public function index(BusinessCheck $check)
    {
        $this->open();
        $businesses = RgBusiness::where('owner_id', Auth::id())->withCount(['products', 'photos', 'videos'])
            ->withCount(['placements as page_placements' => fn ($q) => $q->where('target_type', 'page')->where('status', 'active')])
            ->withCount(['placements as trip_placements' => fn ($q) => $q->where('target_type', 'trip')->where('status', 'active')])
            ->orderByDesc('updated_at')->get();
        $report = $businesses->isNotEmpty() ? BusinessStats::report($businesses->pluck('id')->all(), 30) : null;
        $per = $businesses->isNotEmpty() ? DB::table('rg_business_stats')->whereIn('business_id', $businesses->pluck('id'))
            ->where('day', '>=', now()->subDays(29)->toDateString())
            ->selectRaw('business_id, SUM(impressions) as impressions, SUM(clicks) as clicks, SUM(page_views) as page_views')
            ->groupBy('business_id')->get()->keyBy('business_id') : collect();
        $left = [];
        foreach ($businesses as $b) $left[$b->id] = self::stepsLeft($check->missing($b));
        return view('dashboard.businesses.index', compact('businesses', 'report', 'per', 'left'));
    }

    public function create(TravelGeo $geo)
    {
        $this->open();
        return view('dashboard.businesses.start', $this->formData($geo));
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
        $next = self::stepsLeft($res['missing'])[0] ?? 'media';
        return redirect()->to(route('dashboard.businesses.edit', $b) . '#' . $next)->with('flash', $this->savedMessage($res, true));
    }

    public function edit(RgBusiness $business, TravelGeo $geo, BusinessCheck $check)
    {
        $this->open();
        $b = $this->mine($business)->load(['products', 'photos', 'videos']);
        $missing = $check->missing($b);
        return view('dashboard.businesses.form', ['business' => $b, 'notes' => BusinessCheck::notes($b), 'missing' => $missing,
            'left' => self::stepsLeft($missing)] + $this->formData($geo));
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
        // "Save and continue" names the next step; "Save changes" stays on the step it was pressed on
        $step = (string) $request->input('_next', $request->input('_step', ''));
        return redirect()->to(route('dashboard.businesses.edit', $b) . (isset(self::STEPS[$step]) ? '#' . $step : ''))
            ->with('flash', $this->savedMessage($res, false));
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
        foreach ($b->videos as $v) BusinessMedia::delete($v->thumb_path);
        BusinessMedia::delete($b->logo_path);
        DB::transaction(function () use ($b) {
            RgBusinessPhoto::where('business_id', $b->id)->delete();
            RgBusinessVideo::where('business_id', $b->id)->delete();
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

    // ---- photos, logo and videos: each change saves at once and answers with the business's state (JSON) ----

    public function photoStore(Request $request, RgBusiness $business, BusinessCheck $check)
    {
        $this->open();
        $b = $this->mine($business);
        $request->validate(['photo' => 'required|file|image|mimes:jpg,jpeg,png,webp,gif|max:8192'], [
            'photo.required' => 'Pick a photo to add.',
            'photo.uploaded' => 'That photo did not upload. Try a smaller one.',
            'photo.image' => 'That file is not a photo. Use a JPG, PNG or WebP picture.',
            'photo.mimes' => 'Use a JPG, PNG or WebP picture.',
            'photo.max' => 'That photo is over 8 MB. Pick a smaller one.',
        ]);
        $count = RgBusinessPhoto::where('business_id', $b->id)->count();
        if ($count >= self::MAX_PHOTOS) {
            return response()->json(['message' => 'You have ' . self::MAX_PHOTOS . ' photos, the most a page can have. Remove one to add another.'], 422);
        }
        $p = RgBusinessPhoto::create([
            'business_id' => $b->id,
            'path' => BusinessMedia::store($request->file('photo'), 'business-media/' . $b->id),
            'sort_order' => (int) RgBusinessPhoto::where('business_id', $b->id)->max('sort_order') + 1,
        ]);
        if ($count === 0) RgAuditLog::record('business_photos_added', ['target_type' => 'business', 'target_id' => $b->id]);
        return response()->json(['photo' => self::photoJson($p)] + $this->mediaChanged($b, $check));
    }

    public function photoUpdate(Request $request, RgBusiness $business, int $photo)
    {
        $this->open();
        $b = $this->mine($business);
        $p = RgBusinessPhoto::where('business_id', $b->id)->findOrFail($photo);
        $v = $request->validate(['caption' => 'nullable|string|max:200']);
        $p->update(['caption' => self::text($v['caption'] ?? null)]);
        return response()->json(['photo' => self::photoJson($p)]);
    }

    public function photoDestroy(RgBusiness $business, int $photo, BusinessCheck $check)
    {
        $this->open();
        $b = $this->mine($business);
        $p = RgBusinessPhoto::where('business_id', $b->id)->findOrFail($photo);
        BusinessMedia::delete($p->path);
        $p->delete();
        return response()->json($this->mediaChanged($b, $check));
    }

    public function photoOrder(Request $request, RgBusiness $business, BusinessCheck $check)
    {
        $this->open();
        $b = $this->mine($business);
        $ids = $this->orderIds($request);
        $photos = RgBusinessPhoto::where('business_id', $b->id)->get()->keyBy('id');
        $n = 0;
        foreach ($ids as $id) if ($p = $photos[$id] ?? null) $p->update(['sort_order' => ++$n]);
        // photos the list did not name keep their place after the named ones
        foreach ($photos->sortBy('sort_order') as $p) if (!in_array($p->id, $ids, true)) $p->update(['sort_order' => ++$n]);
        return response()->json($this->mediaChanged($b, $check));
    }

    public function logoStore(Request $request, RgBusiness $business, BusinessCheck $check)
    {
        $this->open();
        $b = $this->mine($business);
        $request->validate(['logo' => 'required|file|image|mimes:jpg,jpeg,png,webp,gif|max:4096'], [
            'logo.uploaded' => 'The logo did not upload. Try a smaller file.',
            'logo.image' => 'That file is not a picture. Use a JPG, PNG or WebP file.',
            'logo.mimes' => 'Use a JPG, PNG or WebP file.',
            'logo.max' => 'The logo is over 4 MB. Pick a smaller file.',
        ]);
        BusinessMedia::delete($b->logo_path);
        $b->forceFill(['logo_path' => BusinessMedia::store($request->file('logo'), 'business-media/' . $b->id, 800)])->save();
        return response()->json(['logo' => $b->logoUrl()] + $this->mediaChanged($b, $check));
    }

    public function logoDestroy(RgBusiness $business, BusinessCheck $check)
    {
        $this->open();
        $b = $this->mine($business);
        BusinessMedia::delete($b->logo_path);
        $b->forceFill(['logo_path' => null])->save();
        return response()->json(['logo' => null] + $this->mediaChanged($b, $check));
    }

    /** Add a YouTube video from its link: checked with YouTube (it must play on other sites), thumbnail copied. */
    public function videoStore(Request $request, RgBusiness $business, YouTubeVideos $youtube, BusinessCheck $check)
    {
        $this->open();
        $b = $this->mine($business);
        $request->validate(['url' => 'required|string|max:500'], ['url.required' => 'Paste the link to a YouTube video.']);
        $fail = fn (string $m) => response()->json(['message' => $m, 'errors' => ['url' => [$m]]], 422);
        $parsed = RgBusinessVideo::parse($request->input('url'));
        if (!$parsed) return $fail('That is not a YouTube video link. Copy it from the Share button on YouTube, like https://youtu.be/... or https://www.youtube.com/watch?v=...');
        [$id, $short] = $parsed;
        if (RgBusinessVideo::where('business_id', $b->id)->where('video_id', $id)->exists()) return $fail('That video is already on your page.');
        if (RgBusinessVideo::where('business_id', $b->id)->count() >= self::MAX_VIDEOS) {
            return $fail('You have ' . self::MAX_VIDEOS . ' videos, the most a page can have. Remove one to add another.');
        }
        $info = $youtube->lookup($id);
        if (!$info['ok']) return $fail($info['error']);
        $v = RgBusinessVideo::create([
            'business_id' => $b->id,
            'video_id' => $id,
            'title' => $info['title'],
            'channel' => $info['channel'],
            'vertical' => $short || $info['vertical'] === true,
            'thumb_path' => $youtube->thumbnail($id, 'business-media/' . $b->id . '/videos'),
            'sort_order' => (int) RgBusinessVideo::where('business_id', $b->id)->max('sort_order') + 1,
        ]);
        RgAuditLog::record('business_video_added', ['target_type' => 'business', 'target_id' => $b->id, 'meta' => ['video' => $id]]);
        return response()->json(['video' => self::videoJson($v)] + $this->mediaChanged($b, $check));
    }

    public function videoUpdate(Request $request, RgBusiness $business, int $video, BusinessCheck $check)
    {
        $this->open();
        $b = $this->mine($business);
        $v = RgBusinessVideo::where('business_id', $b->id)->findOrFail($video);
        $data = $request->validate(['title' => 'nullable|string|max:200']);
        $title = self::text($data['title'] ?? null);
        if ($title === $v->title) return response()->json(['video' => self::videoJson($v)]);
        $v->update(['title' => $title]);
        // the title is part of what the check reads
        return response()->json(['video' => self::videoJson($v)] + $this->mediaChanged($b, $check));
    }

    public function videoDestroy(RgBusiness $business, int $video, BusinessCheck $check)
    {
        $this->open();
        $b = $this->mine($business);
        $v = RgBusinessVideo::where('business_id', $b->id)->findOrFail($video);
        BusinessMedia::delete($v->thumb_path);
        $v->delete();
        return response()->json($this->mediaChanged($b, $check));
    }

    public function videoOrder(Request $request, RgBusiness $business)
    {
        $this->open();
        $b = $this->mine($business);
        $ids = $this->orderIds($request);
        $videos = RgBusinessVideo::where('business_id', $b->id)->get()->keyBy('id');
        $n = 0;
        foreach ($ids as $id) if ($v = $videos[$id] ?? null) $v->update(['sort_order' => ++$n]);
        foreach ($videos->sortBy('sort_order') as $v) if (!in_array($v->id, $ids, true)) $v->update(['sort_order' => ++$n]);
        return response()->json(['ok' => true]);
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

    /**
     * After a photo, logo or video change: the cover (first photo), the rules check and the status now; the full
     * check after the response only when it waits for one (a new video title). Returns the state for the editor.
     */
    private function mediaChanged(RgBusiness $b, BusinessCheck $check): array
    {
        $b->refresh();
        $was = $b->status;
        $first = RgBusinessPhoto::where('business_id', $b->id)->orderBy('sort_order')->orderBy('id')->value('path');
        $coverChanged = $first !== $b->cover_path;
        $b->forceFill(['cover_path' => $first])->save();
        $res = $check->run($b, false);
        app(BusinessPublisher::class)->applyStatus($b, $res);
        if ($coverChanged && $b->status === 'published' && $was === 'published') BusinessRecs::flush();
        if (!empty($res['pending']) || ($b->status === 'published' && $was !== 'published')) {
            $id = $b->id;
            \Illuminate\Support\defer(function () use ($id) {
                if ($fresh = RgBusiness::find($id)) app(BusinessPublisher::class)->refresh($fresh);
            });
        }
        return [
            'status' => $b->status,
            'went_live' => $was !== 'published' && $b->status === 'published',
            'pending' => !empty($res['pending']),
            'missing' => $res['missing'],
            'left' => self::stepsLeft($res['missing']),
            'cover' => $b->coverUrl(),
            'photos' => RgBusinessPhoto::where('business_id', $b->id)->count(),
            'videos' => RgBusinessVideo::where('business_id', $b->id)->count(),
        ];
    }

    /** The editor steps still needed, in step order, from BusinessCheck::missing(). */
    public static function stepsLeft(array $missing): array
    {
        $left = [];
        foreach (array_keys($missing) as $k) if (isset(self::MISSING_STEP[$k])) $left[self::MISSING_STEP[$k]] = true;
        return array_values(array_filter(array_keys(self::STEPS), fn ($s) => isset($left[$s])));
    }

    public static function photoJson(RgBusinessPhoto $p): array
    {
        return ['id' => $p->id, 'url' => $p->url(), 'caption' => (string) $p->caption];
    }

    public static function videoJson(RgBusinessVideo $v): array
    {
        return ['id' => $v->id, 'video_id' => $v->video_id, 'title' => (string) $v->title, 'channel' => (string) $v->channel,
            'vertical' => (bool) $v->vertical, 'thumb' => $v->thumbUrl(), 'watch' => $v->watchUrl(), 'embed' => $v->embedUrl()];
    }

    /** @return int[] the ids of an "ids" list (array or comma string), in order, at most 100 */
    private function orderIds(Request $request): array
    {
        $raw = $request->input('ids', []);
        if (is_string($raw)) $raw = explode(',', $raw);
        return array_slice(array_values(array_unique(array_filter(array_map('intval', (array) $raw)))), 0, 100);
    }

    private function savedMessage(array $res, bool $new): string
    {
        $saved = $new ? 'Your business is saved.' : 'Saved.';
        if (($res['status'] ?? '') === 'hidden') return $saved . ' It is hidden by our team, so it does not show on the site. Contact us if you think this is a mistake.';
        if ($new && $res['missing']) return $saved . ' Now fill in the steps below.';
        if ($res['problems']) return $saved . ' Please fix what is listed below.';
        if ($res['missing']) return $saved;
        if (!empty($res['pending'])) return $saved; // the status line says it is being checked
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
