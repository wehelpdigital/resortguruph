<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\RgAuditLog;
use App\Models\RgTrip;
use App\Models\RgTripItem;
use App\Support\GuideHtml;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Community trips (dashboard): finished trips other travelers chose to show, one tap to copy one into your own
 * trips. Opt-in per trip (RgTrip::community_at); readers see the owner's first name, the stops and notes, never the
 * home town or the rides from it (RgTrip::PERSONAL_PLAN_KEYS).
 */
class CommunityController extends Controller
{
    public const PER_PAGE = 18;

    public function index(Request $request)
    {
        $me = Auth::id();
        $dest = trim((string) $request->query('dest', ''));
        $base = fn () => RgTrip::inCommunity()->where('owner_id', '!=', $me);

        $dests = $base()->whereNotNull('destination')->select('destination', DB::raw('COUNT(*) n'))
            ->groupBy('destination')->orderByDesc('n')->orderBy('destination')->pluck('n', 'destination');
        if ($dest !== '' && !isset($dests[$dest])) $dest = '';

        $trips = $base()->when($dest !== '', fn ($q) => $q->where('destination', $dest))
            ->with(['owner:id,name', 'items'])->orderByDesc('community_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE)->withQueryString();

        $mine = RgTrip::where('owner_id', $me)->with('items')->orderByDesc('updated_at')->get();

        return view('dashboard.community.index', [
            'trips' => $trips,
            'cards' => $trips->getCollection()->map(fn (RgTrip $t) => $this->card($t))->all(),
            'dests' => $dests,
            'dest' => $dest,
            'mine' => $mine,
        ]);
    }

    /** Show a trip on the Community page, or take it off. Turning it on also turns on the share link. */
    public function toggle(Request $request, RgTrip $trip)
    {
        abort_unless($trip->owner_id === Auth::id(), 404);
        $trip->load('items');
        $back = $request->input('back') === 'community' ? route('dashboard.community') : route('dashboard.trips.show', $trip);

        if (!$request->boolean('on')) {
            $trip->update(['community_at' => null]);
            return redirect($back)->with('flash', 'Taken off the community page. Your share link still works.');
        }
        if ($trip->community_blocked) {
            return redirect($back)->with('flash', 'Our team took this trip off the community page, so it cannot go back on.');
        }
        if (!$trip->isComplete()) {
            return redirect($back)->with('flash', 'Plan your days first: 3 or more stops and a stop on every day (one free day is fine on a trip of 3 days or more).');
        }
        // a copy of a community trip goes back on only once it differs from the trip it came from
        $source = $trip->copied_from ? RgTrip::with('items')->find($trip->copied_from) : null;
        if ($source && $source->stopSignature() === $trip->stopSignature()) {
            return redirect($back)->with('flash', 'This trip still has the same stops as the one you copied, which is already on the community page. Make it your own first.');
        }
        $trip->update(['community_at' => now(), 'is_public' => true]);
        RgAuditLog::record('trip_community', ['target_type' => 'trip', 'target_id' => $trip->id]);
        return redirect($back)->with('flash', 'Your trip is on the community page. Other travelers see your first name, the stops and your notes.');
    }

    /** Copy a shared trip (community or share link) into the signed-in traveler's trips, without its owner's home town. */
    public function copy(RgTrip $trip)
    {
        abort_unless($trip->is_public && !$trip->community_blocked, 404);
        if ($trip->owner_id === Auth::id()) return redirect()->route('dashboard.trips.show', $trip);
        $trip->load('items');

        $plan = (array) ($trip->plan_json ?? []);
        foreach (RgTrip::PERSONAL_PLAN_KEYS as $k) unset($plan[$k]);

        $copy = DB::transaction(function () use ($trip, $plan) {
            $new = RgTrip::create([
                'owner_id' => Auth::id(),
                'title' => Str::limit((string) $trip->title, 160, ''),
                'destination' => $trip->destination,
                'base_place' => $trip->base_place,
                'days' => $trip->days,
                'pace' => $trip->pace,
                'transport' => $trip->transport,
                'interests' => $trip->interests,
                'plan_json' => $plan ?: null,
                'plan_source' => 'community',
                'copied_from' => $trip->id,
                'planned_at' => now(),
                'is_public' => false,
            ]);
            foreach ($trip->items as $it) {
                RgTripItem::create(['trip_id' => $new->id] + $it->only(['day', 'position', 'kind', 'title', 'place', 'province', 'url', 'image', 'source_type', 'source_id', 'time_label', 'visit_minutes', 'note']));
            }
            return $new;
        });
        RgAuditLog::record('trip_copied', ['target_type' => 'trip', 'target_id' => $copy->id, 'meta' => ['from' => $trip->id]]);
        return redirect()->route('dashboard.trips.show', $copy)->with('flash', 'Copied to your trips. Set your dates, move things around and make it yours.');
    }

    /** What a community card shows. */
    private function card(RgTrip $t): array
    {
        $items = $t->items->filter(fn ($i) => $i->day >= 1 && $i->day <= max(1, (int) $t->days));
        $stops = $items->where('kind', '!=', 'note');
        $cover = null;
        $photos = [];
        foreach ($stops as $i) {
            if (!$i->image || !GuideHtml::usable((string) $i->image) || in_array($i->image, $photos, true)) continue;
            if ($cover === null) $cover = $i->image;
            else $photos[] = $i->image;
            if (count($photos) >= 3) break;
        }
        $places = $stops->pluck('place')->filter()->unique()->values();
        return [
            'trip' => $t,
            'by' => Str::of((string) ($t->owner->name ?? ''))->trim()->before(' ')->limit(24, '')->toString() ?: 'A traveler',
            'cover' => $cover,
            'photos' => $photos,
            'stops' => $stops->count(),
            'highlights' => $stops->whereIn('kind', ['place', 'eat', 'festival'])->pluck('title')->unique()->take(3)->values()->all(),
            'places' => $places->take(4)->all(),
            'more_places' => max(0, $places->count() - 4),
            'interests' => array_values(array_intersect_key(RgTrip::INTERESTS, array_flip((array) $t->interests))),
            'url' => route('trips.share.show', $t->share_token) . '?from=community',
        ];
    }
}
