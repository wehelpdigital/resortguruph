<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RgAuditLog;
use App\Models\RgBusiness;
use App\Models\RgBusinessPlacement;
use App\Models\RgOwner;
use App\Services\BusinessCheck;
use App\Services\BusinessPublisher;
use App\Services\BusinessRecs;
use App\Services\BusinessStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * /admin/businesses: the free business profiles. List and filter, open one (details, check notes, numbers,
 * placements), hide or show it, run its check and placement again, remove a placement (it stays removed).
 */
class BusinessesController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'status' => ['nullable', Rule::in(['all', 'published', 'draft', 'hidden'])],
            'type' => ['nullable', Rule::in(array_keys(RgBusiness::TYPES))],
            'province' => 'nullable|string|max:80',
            'q' => 'nullable|string|max:120',
        ]);
        $status = $f['status'] ?? 'all';
        $businesses = RgBusiness::query()
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when(!empty($f['type']), fn ($q) => $q->where('type', $f['type']))
            ->when(!empty($f['province']), fn ($q) => $q->where('province', $f['province']))
            ->when(!empty($f['q']), fn ($q) => $q->where('name', 'like', '%' . addcslashes($f['q'], '%_\\') . '%'))
            ->withCount(['placements as page_placements' => fn ($q) => $q->where('target_type', 'page')->where('status', 'active')])
            ->withCount(['placements as trip_placements' => fn ($q) => $q->where('target_type', 'trip')->where('status', 'active')])
            ->orderByDesc('updated_at')->paginate(25)->withQueryString();
        $owners = RgOwner::whereIn('id', $businesses->pluck('owner_id')->unique())->get(['id', 'name', 'email'])->keyBy('id');
        $stats = $businesses->isNotEmpty() ? DB::table('rg_business_stats')->whereIn('business_id', $businesses->pluck('id'))
            ->where('day', '>=', now()->subDays(29)->toDateString())
            ->selectRaw('business_id, SUM(impressions) as impressions, SUM(clicks) as clicks, SUM(page_views) as page_views')
            ->groupBy('business_id')->get()->keyBy('business_id') : collect();
        $counts = RgBusiness::select('status', DB::raw('COUNT(*) as n'))->groupBy('status')->pluck('n', 'status');
        $provinces = RgBusiness::whereNotNull('province')->distinct()->orderBy('province')->pluck('province');
        return view('admin.businesses', compact('businesses', 'owners', 'stats', 'counts', 'provinces', 'status', 'f'));
    }

    public function show(RgBusiness $business)
    {
        $b = $business->load(['products', 'photos', 'videos', 'owner']);
        $placements = RgBusinessPlacement::where('business_id', $b->id)->orderByRaw("CASE status WHEN 'active' THEN 0 ELSE 1 END")
            ->orderBy('target_type')->orderByDesc('score')->get();
        $report = BusinessStats::report([$b->id], 30);
        $byPage = collect($report['pages'])->keyBy('page_key');
        $notes = BusinessCheck::notes($b);
        $ai = json_decode((string) $b->check_notes, true)['ai'] ?? null;
        return view('admin.business', compact('b', 'placements', 'report', 'byPage', 'notes', 'ai'));
    }

    public function visibility(Request $request, RgBusiness $business, BusinessPublisher $publisher)
    {
        $d = $request->validate(['action' => 'required|in:hide,show', 'reason' => 'nullable|string|max:255']);
        $hide = $d['action'] === 'hide';
        $publisher->setHidden($business, $hide, $hide ? trim((string) ($d['reason'] ?? '')) ?: null : null);
        RgAuditLog::record($hide ? 'admin_business_hidden' : 'admin_business_shown', ['target_type' => 'business', 'target_id' => $business->id, 'meta' => ['reason' => $d['reason'] ?? null]]);
        $business->refresh();
        return back()->with('flash', '"' . $business->name . '" is ' . ($hide ? 'hidden.' : ($business->status === 'published' ? 'shown again and live.' : 'shown again; it goes live when its checklist is done.')));
    }

    /** Run the check (with the AI) and the placement again now. */
    public function place(RgBusiness $business, BusinessPublisher $publisher)
    {
        $res = $publisher->refresh($business, true);
        RgAuditLog::record('admin_business_placed', ['target_type' => 'business', 'target_id' => $business->id]);
        $business->refresh();
        $msg = $business->status === 'published' ? 'Checked and placed again.' : 'Checked again: ' . ($res['missing'] || $res['problems'] ? 'it still has things to fix.' : 'it is ' . $business->status . '.');
        return back()->with('flash', $msg);
    }

    public function removePlacement(RgBusiness $business, RgBusinessPlacement $placement)
    {
        abort_unless((int) $placement->business_id === (int) $business->id, 404);
        $placement->forceFill(['status' => 'removed', 'removed_at' => now(), 'removed_by' => Auth::guard('admin')->id()])->save();
        BusinessRecs::flush();
        RgAuditLog::record('admin_business_placement_removed', ['target_type' => 'business', 'target_id' => $business->id, 'meta' => ['placement' => $placement->target_key]]);
        return back()->with('flash', 'Removed "' . $placement->label . '". The next placement run keeps it removed.');
    }
}
