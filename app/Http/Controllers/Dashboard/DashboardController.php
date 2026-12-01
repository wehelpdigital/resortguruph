<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\RgGpLedger;
use App\Models\RgGpTopup;
use App\Models\RgResort;
use App\Models\RgTrip;
use App\Models\RgTripItem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $owner = Auth::user();
        $traveler = $owner->isTraveler();

        // trips (every account)
        $trips = RgTrip::where('owner_id', $owner->id)->withCount('items')->orderByDesc('updated_at')->limit(4)->get();
        $tripIds = RgTrip::where('owner_id', $owner->id)->pluck('id');
        $tripStats = [
            'trips' => $tripIds->count(),
            'saved' => RgTripItem::whereIn('trip_id', $tripIds)->where('kind', '!=', 'note')->count(),
            'days' => (int) RgTrip::where('owner_id', $owner->id)->sum('days'),
            'shared' => RgTrip::where('owner_id', $owner->id)->where('is_public', true)->count(),
        ];

        $data = compact('owner', 'traveler', 'trips', 'tripStats');
        if ($traveler) return view('dashboard.index', $data);

        // business
        $resorts = RgResort::where('owner_id', $owner->id)->orderByDesc('updated_at')->get();
        $status = [
            'draft' => $resorts->where('status', 'draft')->count(),
            'pending_review' => $resorts->where('status', 'pending_review')->count(),
            'published' => $resorts->where('status', 'published')->count(),
        ];
        $listings = DB::table('rg_listings as l')
            ->leftJoin('rg_keywords as k', 'k.id', '=', 'l.keyword_id')
            ->leftJoin('rg_seo_pages as p', 'p.keyword_id', '=', 'l.keyword_id')
            ->leftJoin('rg_resorts as r', 'r.id', '=', 'l.resort_id')
            ->where('l.owner_id', $owner->id)
            ->orderByRaw("CASE WHEN l.status = 'active' THEN 0 ELSE 1 END")->orderByDesc('l.id')
            ->limit(8)
            ->get(['l.id', 'l.status', 'l.bid_gp', 'l.expires_at', 'k.phrase', 'k.slug', 'p.pageviews_30d', 'r.name as resort']);
        $views30 = (int) $listings->where('status', 'active')->sum('pageviews_30d');

        return view('dashboard.index', $data + [
            'resorts' => $resorts,
            'status' => $status,
            'balance' => $owner->gold_points_balance,
            'pendingTopups' => RgGpTopup::where('owner_id', $owner->id)->where('status', 'pending')->count(),
            'recentLedger' => RgGpLedger::where('owner_id', $owner->id)->orderByDesc('id')->limit(5)->get(),
            'listings' => $listings,
            'views30' => $views30,
        ]);
    }
}
