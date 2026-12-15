<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RgAiRun;
use App\Models\RgAuditLog;
use App\Models\RgOwner;
use App\Models\RgResort;
use App\Models\RgSetting;
use App\Models\RgTrip;
use App\Models\RgTripItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * In-site admin (/admin): the site's own operations. Accounts, trips, AI planner usage, resorts
 * waiting for review, content coverage and planner settings. Collective management across the
 * mother system stays in btc-check (Resort Guru module).
 */
class AdminController extends Controller
{
    public function dashboard()
    {
        $now = now();
        $kpi = [
            'accounts' => RgOwner::count(),
            'travelers' => RgOwner::where('account_type', 'traveler')->count(),
            'business' => RgOwner::where('account_type', '!=', 'traveler')->count(),
            'new7' => RgOwner::where('created_at', '>=', $now->copy()->subDays(7))->count(),
            'trips' => RgTrip::count(),
            'trips7' => RgTrip::where('created_at', '>=', $now->copy()->subDays(7))->count(),
            'saved' => RgTripItem::where('kind', '!=', 'note')->count(),
            'shared' => RgTrip::where('is_public', true)->count(),
            'ai30' => RgAiRun::where('created_at', '>=', $now->copy()->subDays(30))->count(),
            'aiTokens30' => (int) RgAiRun::where('created_at', '>=', $now->copy()->subDays(30))->sum(DB::raw('input_tokens + output_tokens')),
            'pendingResorts' => RgResort::where('status', 'pending_review')->count(),
            'pendingTopups' => Schema::hasTable('rg_gp_topups') ? DB::table('rg_gp_topups')->where('status', 'pending')->count() : 0,
            'pendingReviews' => Schema::hasTable('rg_destination_reviews') ? DB::table('rg_destination_reviews')->where('status', 'pending')->count() : 0,
            'pendingComments' => Schema::hasTable('rg_blog_comments') ? DB::table('rg_blog_comments')->where('status', 'pending')->count() : 0,
        ];
        $content = [
            'townGuides' => DB::table('rg_seo_pages as p')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')->where('k.notes', 'town-research')->where('p.is_published', 1)->where('p.h1', 'like', '%,%')->count(),
            'provincePages' => DB::table('rg_seo_pages as p')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')->where('k.notes', 'town-research')->where('p.is_published', 1)->where('p.h1', 'not like', '%,%')->count(),
            'guides' => DB::table('rg_seo_pages')->where('is_published', 1)->count(),
            'blog' => DB::table('rg_blog_posts')->where('status', 'published')->count(),
            'spots' => DB::table('rg_tourist_spots')->where('status', 'published')->count(),
            'photos' => DB::table('rg_media')->count(),
        ];
        // sign-ups and trips per day, last 14 days
        $series = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = $now->copy()->subDays($i)->toDateString();
            $series[$d] = ['signups' => 0, 'trips' => 0];
        }
        foreach (RgOwner::where('created_at', '>=', $now->copy()->subDays(13)->startOfDay())->selectRaw('DATE(created_at) d, COUNT(*) n')->groupBy('d')->get() as $r) if (isset($series[$r->d])) $series[$r->d]['signups'] = (int) $r->n;
        foreach (RgTrip::where('created_at', '>=', $now->copy()->subDays(13)->startOfDay())->selectRaw('DATE(created_at) d, COUNT(*) n')->groupBy('d')->get() as $r) if (isset($series[$r->d])) $series[$r->d]['trips'] = (int) $r->n;

        $recentAccounts = RgOwner::orderByDesc('id')->limit(6)->get();
        $recentTrips = RgTrip::with('owner')->withCount('items')->orderByDesc('updated_at')->limit(6)->get();
        $topPages = DB::table('rg_seo_pages')->where('is_published', 1)->orderByDesc('pageviews_30d')->limit(8)->get(['slug', 'h1', 'pageviews_30d']);
        $topSaved = RgTripItem::where('kind', '!=', 'note')->selectRaw('title, place, COUNT(*) n')->groupBy('title', 'place')->orderByDesc('n')->limit(8)->get();

        return view('admin.dashboard', compact('kpi', 'content', 'series', 'recentAccounts', 'recentTrips', 'topPages', 'topSaved'));
    }

    // ------------------------------------------------------------------ accounts

    public function accounts(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $type = (string) $request->query('type', '');
        $accounts = RgOwner::query()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->when($type === 'traveler', fn ($w) => $w->where('account_type', 'traveler'))
            ->when($type === 'business', fn ($w) => $w->where('account_type', '!=', 'traveler'))
            ->when(in_array($request->query('status'), ['active', 'suspended', 'pending'], true), fn ($w) => $w->where('status', $request->query('status')))
            ->withCount(['trips', 'resorts'])
            ->orderByDesc('id')->paginate(25)->withQueryString();
        return view('admin.accounts', compact('accounts', 'q', 'type'));
    }

    public function account(RgOwner $owner)
    {
        $owner->loadCount(['trips', 'resorts']);
        $trips = RgTrip::where('owner_id', $owner->id)->withCount('items')->orderByDesc('updated_at')->limit(20)->get();
        $resorts = RgResort::where('owner_id', $owner->id)->orderByDesc('id')->get();
        $log = RgAuditLog::where('actor_type', 'owner')->where('actor_id', $owner->id)->orderByDesc('id')->limit(15)->get();
        $ai = RgAiRun::where('owner_id', $owner->id)->orderByDesc('id')->limit(10)->get();
        return view('admin.account', compact('owner', 'trips', 'resorts', 'log', 'ai'));
    }

    public function updateAccount(Request $request, RgOwner $owner)
    {
        $data = $request->validate(['status' => 'nullable|in:active,suspended', 'account_type' => 'nullable|in:business,traveler']);
        $owner->forceFill(array_filter($data))->save();
        RgAuditLog::record('admin_account_updated', ['target_type' => 'owner', 'target_id' => $owner->id, 'meta' => array_filter($data)]);
        return back()->with('flash', 'Account updated.');
    }

    // ------------------------------------------------------------------ trips

    public function trips(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $trips = RgTrip::with('owner')->withCount('items')
            ->when($q !== '', fn ($w) => $w->where('title', 'like', "%$q%"))
            ->when($request->query('shared') === '1', fn ($w) => $w->where('is_public', true))
            ->orderByDesc('updated_at')->paginate(25)->withQueryString();
        return view('admin.trips', compact('trips', 'q'));
    }

    public function trip(RgTrip $trip)
    {
        $trip->load('items', 'owner');
        return view('admin.trip', ['trip' => $trip, 'byDay' => $trip->itemsByDay(), 'runs' => RgAiRun::where('trip_id', $trip->id)->orderByDesc('id')->get()]);
    }

    /** Community moderation: take a trip off the Community page (its owner cannot put it back) or allow it again. */
    public function tripCommunity(Request $request, RgTrip $trip)
    {
        $block = $request->boolean('block');
        $trip->update($block ? ['community_blocked' => true, 'community_at' => null] : ['community_blocked' => false]);
        RgAuditLog::record($block ? 'trip_community_blocked' : 'trip_community_allowed', ['target_type' => 'trip', 'target_id' => $trip->id]);
        return back()->with('flash', $block ? 'Taken off the community page. The owner cannot put it back.' : 'The owner can share this trip with the community again.');
    }

    // ------------------------------------------------------------------ resorts

    public function resorts(Request $request)
    {
        $status = (string) $request->query('status', 'pending_review');
        $resorts = RgResort::query()->when($status !== 'all', fn ($w) => $w->where('status', $status))
            ->orderByDesc('updated_at')->paginate(25)->withQueryString();
        $owners = RgOwner::whereIn('id', $resorts->pluck('owner_id')->filter()->unique())->get()->keyBy('id');
        $counts = RgResort::select('status', DB::raw('COUNT(*) n'))->groupBy('status')->pluck('n', 'status');
        return view('admin.resorts', compact('resorts', 'owners', 'status', 'counts'));
    }

    public function resortStatus(Request $request, RgResort $resort)
    {
        $data = $request->validate(['status' => 'required|in:published,draft,suspended']);
        $resort->forceFill(['status' => $data['status']] + ($data['status'] === 'published' ? ['approved_at' => now()] : []))->save();
        RgAuditLog::record('admin_resort_' . $data['status'], ['target_type' => 'resort', 'target_id' => $resort->id]);
        return back()->with('flash', '"' . $resort->name . '" is now ' . str_replace('_', ' ', $data['status']) . '.');
    }

    // ------------------------------------------------------------------ AI usage

    public function ai()
    {
        $runs = RgAiRun::orderByDesc('id')->paginate(30);
        $owners = RgOwner::whereIn('id', $runs->pluck('owner_id')->unique())->get()->keyBy('id');
        $byDay = RgAiRun::where('created_at', '>=', now()->subDays(29)->startOfDay())
            ->selectRaw('DATE(created_at) d, COUNT(*) n, SUM(input_tokens) i, SUM(output_tokens) o, SUM(status = "ok") ok')->groupBy('d')->orderBy('d')->get();
        return view('admin.ai', compact('runs', 'owners', 'byDay'));
    }

    // ------------------------------------------------------------------ content

    public function content()
    {
        $batches = json_decode((string) @file_get_contents(base_path('tools/destination-research/batches.json')), true) ?: [];
        $provName = fn (string $p) => preg_replace_callback('~ (Del|De|Y) ~', fn ($m) => strtolower($m[0]), trim($p));
        $total = [];
        foreach ($batches as $b) $total[$provName($b['province'])] = ($total[$provName($b['province'])] ?? 0) + count($b['towns']);
        $researched = [];
        foreach (glob(base_path('tools/destination-research/data/*.json')) ?: [] as $f) {
            foreach (json_decode((string) file_get_contents($f), true) ?: [] as $o) if (!empty($o['town']) && !empty($o['province'])) $researched[$provName($o['province'])][$o['town']] = true;
        }
        $guides = []; $provPages = [];
        foreach (DB::table('rg_seo_pages as p')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')->where('k.notes', 'town-research')->where('p.is_published', 1)->get(['p.h1', 'p.slug']) as $pg) {
            if (preg_match('~^Tourist Spots in (.+), (.+)$~', $pg->h1, $m)) $guides[$m[2]] = ($guides[$m[2]] ?? 0) + 1;
            elseif (preg_match('~^Tourist Spots in (.+)$~', $pg->h1, $m)) $provPages[$m[1]] = $pg->slug;
        }
        $rows = [];
        foreach ($total as $prov => $n) $rows[] = ['province' => $prov, 'towns' => $n, 'researched' => count($researched[$prov] ?? []), 'guides' => $guides[$prov] ?? 0, 'page' => $provPages[$prov] ?? null];
        usort($rows, fn ($a, $b) => [$b['guides'], $b['researched']] <=> [$a['guides'], $a['researched']]);
        return view('admin.content', compact('rows'));
    }

    // ------------------------------------------------------------------ settings (admins only)

    public function settings()
    {
        return view('admin.settings', [
            'aiEnabled' => (string) RgSetting::get('planner_ai_enabled', '1') !== '0',
            'aiLimit' => (int) RgSetting::get('planner_ai_daily_limit', 5),
            'hasKey' => (string) config('services.anthropic.key') !== '',
            'model' => (string) config('services.anthropic.model'),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate(['planner_ai_enabled' => 'nullable|boolean', 'planner_ai_daily_limit' => 'required|integer|min:0|max:100']);
        $put = function (string $key, string $value, string $label, string $help) {
            RgSetting::updateOrCreate(['key' => $key], ['value' => $value, 'type' => 'int', 'label' => $label, 'group' => 'planner', 'help_text' => $help]);
        };
        $put('planner_ai_enabled', $request->boolean('planner_ai_enabled') ? '1' : '0', 'AI trip planner on', 'Shows the Plan with AI button in the trip planner.');
        $put('planner_ai_daily_limit', (string) $data['planner_ai_daily_limit'], 'AI plans per account per day', 'How many AI plans one account can run each day.');
        RgAuditLog::record('admin_settings_saved', ['meta' => ['planner_ai_enabled' => $request->boolean('planner_ai_enabled'), 'planner_ai_daily_limit' => $data['planner_ai_daily_limit']]]);
        return back()->with('flash', 'Settings saved.');
    }
}
