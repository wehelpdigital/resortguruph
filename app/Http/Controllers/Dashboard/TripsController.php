<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\RgAuditLog;
use App\Models\RgTrip;
use App\Models\RgTripItem;
use App\Services\TripAi;
use App\Services\TripPlanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** "Plan your trip": the signed-in traveler's trips, the day-by-day builder, and add-to-trip from guide pages. */
class TripsController extends Controller
{
    private function mine(RgTrip $trip): RgTrip
    {
        abort_unless($trip->owner_id === Auth::id(), 404);
        return $trip;
    }

    public function index()
    {
        $trips = RgTrip::where('owner_id', Auth::id())->withCount('items')->orderByDesc('updated_at')->get();
        return view('dashboard.trips.index', compact('trips'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $trip = RgTrip::create($data + ['owner_id' => Auth::id()]);
        RgAuditLog::record('trip_created', ['target_type' => 'trip', 'target_id' => $trip->id]);
        return redirect()->route('dashboard.trips.show', $trip)->with('flash', 'Trip created. Search for places on the right and add them to your days.');
    }

    public function show(RgTrip $trip, TripPlanner $planner, TripAi $ai)
    {
        $this->mine($trip)->load('items');
        return view('dashboard.trips.show', [
            'trip' => $trip,
            'byDay' => $trip->itemsByDay(),
            'suggestions' => $planner->suggestions($trip, 8),
            'aiEnabled' => $ai->enabled(),
            'aiLeft' => $ai->enabled() ? $ai->remainingToday(Auth::user()) : 0,
        ]);
    }

    public function update(Request $request, RgTrip $trip)
    {
        $this->mine($trip);
        $data = $this->validated($request, false);
        $trip->update($data);
        // items beyond the new last day go back to Ideas
        RgTripItem::where('trip_id', $trip->id)->where('day', '>', $trip->days)->update(['day' => 0]);
        return $this->done($request, $trip, 'Trip details saved.');
    }

    public function destroy(RgTrip $trip)
    {
        $this->mine($trip);
        DB::transaction(function () use ($trip) {
            RgTripItem::where('trip_id', $trip->id)->delete();
            $trip->delete();
        });
        return redirect()->route('dashboard.trips.index')->with('flash', 'Trip deleted.');
    }

    public function share(Request $request, RgTrip $trip)
    {
        $this->mine($trip)->update(['is_public' => $request->boolean('public')]);
        return $this->done($request, $trip, $trip->is_public ? 'Share link is on. Anyone with the link can view this trip.' : 'Share link is off.');
    }

    /** Add an item: a search result, a suggestion, or a custom place or note. */
    public function addItem(Request $request, RgTrip $trip)
    {
        $this->mine($trip);
        $item = $this->createItem($trip, $request);
        $trip->touch();
        return $request->expectsJson()
            ? response()->json(['ok' => true, 'item' => $this->itemJson($item), 'html' => view('dashboard.trips.item', ['it' => $item, 'trip' => $trip])->render()])
            : back()->with('flash', '"' . $item->title . '" added.');
    }

    public function updateItem(Request $request, RgTrip $trip, RgTripItem $item)
    {
        $this->mine($trip);
        abort_unless($item->trip_id === $trip->id, 404);
        $data = $request->validate([
            'time_label' => 'nullable|string|max:40',
            'note' => 'nullable|string|max:1000',
            'day' => 'nullable|integer|min:0|max:' . $trip->days,
        ]);
        if (array_key_exists('day', $data) && $data['day'] !== null && (int) $data['day'] !== $item->day) {
            $data['position'] = TripPlanner::nextPosition($trip->id, (int) $data['day']);
        } else {
            unset($data['day']);
        }
        $item->update($data);
        $trip->touch();
        return $this->done($request, $trip, 'Saved.', ['item' => $this->itemJson($item)]);
    }

    public function deleteItem(Request $request, RgTrip $trip, RgTripItem $item)
    {
        $this->mine($trip);
        abort_unless($item->trip_id === $trip->id, 404);
        $item->delete();
        $trip->touch();
        return $this->done($request, $trip, 'Removed.');
    }

    /** Drag and drop: [{id, day, position}, ...] */
    public function reorder(Request $request, RgTrip $trip)
    {
        $this->mine($trip);
        $data = $request->validate(['order' => 'required|array|max:500', 'order.*.id' => 'required|integer', 'order.*.day' => 'required|integer|min:0|max:' . $trip->days, 'order.*.position' => 'required|integer|min:0']);
        $ids = RgTripItem::where('trip_id', $trip->id)->pluck('id')->flip();
        DB::transaction(function () use ($data, $ids) {
            foreach ($data['order'] as $o) {
                if (isset($ids[(int) $o['id']])) RgTripItem::where('id', (int) $o['id'])->update(['day' => (int) $o['day'], 'position' => (int) $o['position']]);
            }
        });
        $trip->touch();
        return response()->json(['ok' => true]);
    }

    public function arrange(Request $request, RgTrip $trip, TripPlanner $planner)
    {
        $this->mine($trip)->load('items');
        if ($trip->items->where('kind', '!=', 'note')->isEmpty()) return back()->withErrors(['trip' => 'Add a few places first.']);
        $planner->arrange($trip);
        return back()->with('flash', 'Arranged into days by town. Drag anything to fine-tune it.');
    }

    public function ai(Request $request, RgTrip $trip, TripPlanner $planner, TripAi $ai)
    {
        $this->mine($trip);
        if (!$ai->enabled()) return back()->withErrors(['trip' => 'The AI planner is not switched on.']);
        if ($ai->remainingToday(Auth::user()) < 1) return back()->withErrors(['trip' => 'You have used today\'s AI plans. Try again tomorrow, or use Arrange into days.']);
        $res = $ai->plan($trip, $planner);
        return $res['ok'] ? back()->with('flash', $res['message']) : back()->withErrors(['trip' => $res['message']]);
    }

    public function search(Request $request, TripPlanner $planner)
    {
        $results = $planner->search((string) $request->query('q', ''));
        $html = implode('', array_map(fn ($r) => view('dashboard.trips.result', ['r' => $r])->render(), $results));
        return response()->json(['results' => $results, 'html' => $html]);
    }

    /** Add-to-trip from a public page: picks a trip (or starts one) and adds the item to Ideas. */
    public function quickAdd(Request $request)
    {
        $tripId = $request->input('trip_id');
        if ($tripId === 'new' || !$tripId) {
            $place = trim((string) ($request->input('place') ?: $request->input('province') ?: ''));
            $trip = RgTrip::create(['owner_id' => Auth::id(), 'title' => $place !== '' ? 'Trip to ' . $place : 'My Philippine trip', 'days' => 3, 'pace' => 'balanced']);
        } else {
            $trip = $this->mine(RgTrip::findOrFail((int) $tripId));
        }
        $item = $this->createItem($trip, $request);
        $trip->touch();
        return response()->json(['ok' => true, 'trip' => ['id' => $trip->id, 'title' => $trip->title, 'url' => route('dashboard.trips.show', $trip)], 'item' => $this->itemJson($item)]);
    }

    /** After signing in from a "Save to trip" button: back to the page the visitor was on. */
    public function returnTo(Request $request)
    {
        $to = (string) $request->query('to', '');
        return ($to !== '' && str_starts_with($to, '/') && !str_starts_with($to, '//') && !str_contains($to, '\\'))
            ? redirect($to)
            : redirect()->route('dashboard.trips.index');
    }

    /** The signed-in user's trips, for the add-to-trip menu on public pages. */
    public function mineJson()
    {
        return response()->json(['trips' => RgTrip::where('owner_id', Auth::id())->orderByDesc('updated_at')->limit(20)->get(['id', 'title'])]);
    }

    // ---------------------------------------------------------------------------------

    private function createItem(RgTrip $trip, Request $request): RgTripItem
    {
        $d = $request->validate([
            'kind' => 'required|in:' . implode(',', array_keys(RgTripItem::KINDS)),
            'title' => 'required|string|max:200',
            'place' => 'nullable|string|max:120',
            'province' => 'nullable|string|max:120',
            'url' => ['nullable', 'string', 'max:500', 'regex:~^(/|https?://)~'],
            'image' => ['nullable', 'string', 'max:500', 'regex:~^(/storage/|https?://)~'],
            'source_type' => 'nullable|in:keyword,spot,resort,fiesta,custom',
            'source_id' => 'nullable|integer',
            'note' => 'nullable|string|max:1000',
            'day' => 'nullable|integer|min:0|max:' . $trip->days,
        ]);
        // the same place added twice stays one item
        if (!empty($d['source_type']) && !empty($d['source_id'])) {
            $dup = RgTripItem::where('trip_id', $trip->id)->where('source_type', $d['source_type'])->where('source_id', $d['source_id'])->first();
            if ($dup) return $dup;
        }
        if ($d['kind'] !== 'note') {
            $dup = RgTripItem::where('trip_id', $trip->id)->whereRaw('LOWER(title) = ?', [mb_strtolower($d['title'])])
                ->where(fn ($q) => !empty($d['place']) ? $q->where('place', $d['place'])->orWhereNull('place') : $q)->first();
            if ($dup) return $dup;
        }
        $day = (int) ($d['day'] ?? 0);
        return RgTripItem::create($d + ['trip_id' => $trip->id, 'day' => $day, 'position' => TripPlanner::nextPosition($trip->id, $day)]);
    }

    private function itemJson(RgTripItem $i): array
    {
        return $i->only(['id', 'day', 'position', 'kind', 'title', 'place', 'province', 'url', 'image', 'time_label', 'note']);
    }

    private function validated(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'title' => ($creating ? 'required' : 'sometimes') . '|string|max:160',
            'start_date' => 'nullable|date',
            'days' => ($creating ? 'required' : 'sometimes') . '|integer|min:1|max:30',
            'travelers' => 'nullable|string|max:60',
            'pace' => 'nullable|in:' . implode(',', array_keys(RgTrip::PACES)),
            'interests' => 'nullable|array',
            'interests.*' => 'in:' . implode(',', array_keys(RgTrip::INTERESTS)),
            'notes' => 'nullable|string|max:2000',
        ]);
        if (array_key_exists('pace', $data) && !$data['pace']) $data['pace'] = 'balanced';
        return $data;
    }

    private function done(Request $request, RgTrip $trip, string $msg, array $extra = [])
    {
        return $request->expectsJson() ? response()->json(['ok' => true, 'message' => $msg] + $extra) : back()->with('flash', $msg);
    }
}
