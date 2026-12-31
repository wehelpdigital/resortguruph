<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\RgAuditLog;
use App\Models\RgBusiness;
use App\Models\RgTrip;
use App\Models\RgTripItem;
use App\Services\BusinessStats;
use App\Services\BusinessTripStops;
use App\Services\TripAi;
use App\Services\TravelGeo;
use App\Services\TripPlanner;
use App\Services\TripRecommender;
use App\Services\TripThemes;
use App\Support\Phase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** "Plan your trip": the signed-in traveler's trips, the day-by-day builder (open to everyone), and add-to-trip from guide pages. */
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

    public function show(RgTrip $trip, TripPlanner $planner, TripAi $ai, TripRecommender $rec)
    {
        $this->mine($trip)->load('items');
        $points = $rec->pointsFor($trip);
        return view('dashboard.trips.show', [
            'trip' => $trip,
            'byDay' => $trip->itemsByDay(),
            'points' => $points,
            'live' => $rec->liveGeo($trip, $points),
            'province' => $rec->provinceOf($trip),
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
        // the community page links to the shared page, so turning the link off also takes the trip off it
        $on = $request->boolean('public');
        $this->mine($trip)->update(['is_public' => $on] + ($on ? [] : ['community_at' => null]));
        return $this->done($request, $trip, $trip->is_public ? 'Share link is on. Anyone with the link can view this trip.' : 'Share link is off. Only you can see this trip.');
    }

    /** Add an item: a search result, a suggestion, or a custom place or note. */
    public function addItem(Request $request, RgTrip $trip)
    {
        $this->mine($trip);
        // a recommendation card sends its key; the server rebuilds the item from our own data
        if ($request->filled('rec_key')) {
            $d = $request->validate(['rec_key' => 'string|max:20', 'rec_prov' => 'required|string|max:80']);
            $payload = app(TripRecommender::class)->itemsFromKeys($d['rec_prov'], [$d['rec_key']])[0] ?? null;
            abort_unless($payload, 404);
            $request->replace($payload + ['day' => (int) $request->input('day', 0)]);
        }
        $item = $this->createItem($trip, $request);
        $trip->touch();
        $points = app(TripRecommender::class)->pointsFor($trip->load('items'));
        return $request->expectsJson()
            ? response()->json(['ok' => true, 'item' => $this->itemJson($item), 'html' => view('dashboard.trips.item', ['it' => $item, 'trip' => $trip, 'points' => $points])->render()])
            : back()->with('flash', '"' . $item->title . '" added.');
    }

    public function updateItem(Request $request, RgTrip $trip, RgTripItem $item)
    {
        $this->mine($trip);
        abort_unless($item->trip_id === $trip->id, 404);
        $data = $request->validate([
            'time_label' => 'nullable|string|max:40',
            'visit_minutes' => 'nullable|integer|min:10|max:720',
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

    public function arrange(Request $request, RgTrip $trip, TripPlanner $planner, TripRecommender $rec)
    {
        $this->mine($trip)->load('items');
        if ($trip->items->where('kind', '!=', 'note')->isEmpty()) return back()->withErrors(['trip' => 'Add a few places first.']);
        $res = $rec->arrangeTrip($trip);
        if ($res === null) {
            $planner->arrange($trip);
            return back()->with('flash', 'Arranged into days by town. Drag anything to fine-tune it.');
        }
        return back()->with('flash', $this->arrangedMessage($res, $trip->days));
    }

    private function arrangedMessage(array $res, int $days): string
    {
        $msg = 'Arranged by travel time from where you stay.';
        if ($res['overflow'] > 0) {
            $msg .= ' ' . $res['overflow'] . ' ' . ($res['overflow'] === 1 ? 'place did' : 'places did') . ' not fit in ' . $days . ' ' . ($days === 1 ? 'day' : 'days')
                . ' and went back to Ideas. The whole list needs about ' . $res['need'] . ' days.';
        }
        return $msg . ' Drag anything to fine-tune it.';
    }

    // ------------------------------------------------------------------ the trip builder

    /** The animated builder: destination, days and pace, interests, then recommended places that fit. */
    public function create(TripRecommender $rec)
    {
        // open to everyone while accounts are open: a signed-out visitor is asked for one when the trip is created
        if (!Auth::check() && !Phase::accountsOpen()) return redirect()->route('login');
        $destinations = $rec->destinations();
        return view('dashboard.trips.create', [
            'destinations' => $destinations,
            'interests' => RgTrip::INTERESTS,
            // the first step: follow a trail or a hero, markers, food, beaches, nature or a custom trip
            'themes' => TripThemes::forBuilder(array_column($destinations, 'p')),
        ]);
    }

    public function recommend(Request $request, TripRecommender $rec, TravelGeo $geo)
    {
        $d = $this->planInput($request, $geo);
        $exclude = [];
        if ($request->filled('trip')) {
            $trip = $this->mine(RgTrip::findOrFail((int) $request->query('trip')))->load('items');
            foreach ($trip->items as $it) {
                if ($it->source_type === 'spot') $exclude[] = 's' . $it->source_id;
                if ($it->source_type === 'fiesta') $exclude[] = 'e' . $it->source_id;
                if ($it->source_type === 'resort') $exclude[] = 'r' . $it->source_id;
                if ($it->source_type === 'history') $exclude[] = TripRecommender::historyKey($d['prov'], (string) $it->title, $geo->findTown((string) $it->place, $d['prov'])['k'] ?? null);
                if ($it->source_type === 'thing' && $it->url) $exclude[] = TripRecommender::thingKey($d['prov'], (string) $it->url);
                // a dish on the trip, as a food stop or as food to try, is not suggested again in either form
                if (in_array($it->kind, ['food', 'eat'], true)) {
                    $h = substr(md5($d['prov'] . '|' . $it->title), 0, 10);
                    array_push($exclude, 'f' . $h, 'g' . $h);
                }
            }
        }
        return response()->json($rec->recommend($d['prov'], $d['base'] ?? null, $d['days'], $d['pace'] ?? 'balanced', $d['interests'] ?? [], $d['month'] ?? null, $exclude, $d['budget']));
    }

    /** The local businesses (free business profiles) the builder offers as stops in a province. */
    public function businesses(Request $request, BusinessTripStops $stops, TravelGeo $geo)
    {
        $prov = (string) $request->validate(['prov' => 'required|string|max:80'])['prov'];
        abort_unless(in_array($prov, $geo->provinces(), true), 404);
        return response()->json(['items' => $stops->cards($prov)])->header('Cache-Control', 'private, max-age=300');
    }

    /** Every town a traveler can set off from, and the airports, for the builder's first step. */
    public function places(TravelGeo $geo)
    {
        return response()->json(['towns' => $geo->origins(), 'airports' => $geo->hubsFor('')['airports']])
            ->header('Cache-Control', 'private, max-age=86400');
    }

    /** Terminals and ports in and around a province (the traveler's home province, for the trip there). */
    public function hubs(Request $request, TravelGeo $geo)
    {
        $prov = (string) $request->validate(['prov' => 'required|string|max:80'])['prov'];
        abort_unless(in_array($prov, $geo->provinces(), true), 404);
        return response()->json($geo->hubsFor($prov))->header('Cache-Control', 'private, max-age=86400');
    }

    public function fit(Request $request, TripRecommender $rec, TravelGeo $geo)
    {
        $d = $this->planInput($request, $geo) + $request->validate(['keys' => 'array|max:120', 'keys.*' => 'string|max:20',
            'visits' => 'nullable|array|max:200', 'visits.*' => 'integer|min:10|max:720']);
        return response()->json($rec->fit($d['prov'], $d['base'] ?? null, $d['days'], $d['pace'] ?? 'balanced', $d['keys'] ?? [], $d['visits'] ?? [], $d['budget']));
    }

    /** Road shapes for the preview's animated map (runs of [lat, lng] points, one line per leg). */
    public function roads(Request $request, \App\Services\RoadRoutes $roads)
    {
        $d = $request->validate(['runs' => 'required|array|max:40', 'runs.*' => 'array|min:2|max:25', 'runs.*.*' => 'array|size:2', 'runs.*.*.*' => 'numeric|between:-180,180']);
        return response()->json(['runs' => $roads->lines($d['runs'])]);
    }

    /** Create the trip from the builder: the chosen places, arranged into days. */
    public function storePlan(Request $request, TripRecommender $rec, TravelGeo $geo, BusinessTripStops $stops)
    {
        $d = $this->planInput($request, $geo) + $request->validate([
            'keys' => 'required_without:route|array|max:120', 'keys.*' => 'string|max:20',
            // a route built stop by stop: days in order, each with its stops and where you sleep
            'route' => 'nullable|array|max:30', 'route.*.stops' => 'array|max:15', 'route.*.stops.*' => 'string|max:20',
            'route.*.night' => 'nullable|string|max:120', 'route.*.moved' => 'nullable|boolean',
            'foods' => 'nullable|array|max:30', 'foods.*' => 'string|max:20',
            // minutes the traveler plans to spend at each stop, keyed by stop
            'visits' => 'nullable|array|max:200', 'visits.*' => 'integer|min:10|max:720',
            // a place to stay picked for a night (from the OpenStreetMap list), keyed by day index
            'stays' => 'nullable|array|max:30', 'stays.*.name' => 'required_with:stays|string|max:160', 'stays.*.town' => 'required_with:stays|string|max:120',
            'stays.*.kind' => 'nullable|string|max:20',
            'title' => 'nullable|string|max:160', 'start_date' => 'nullable|date', 'travelers' => 'nullable|string|max:60',
            // where the traveler sets off from, the trip there and home (and whether each counts in the first or
            // last day), the commute steps picked per leg (keyed by the stop the leg arrives at) and the long days
            // the traveler chose to keep
            'origin' => 'nullable|string|max:160',
            'arrive' => 'nullable|array', 'home' => 'nullable|array', 'arrive.count' => 'boolean', 'home.count' => 'boolean',
            'arrive.label' => 'nullable|string|max:120', 'home.label' => 'nullable|string|max:120',
            'arrive.steps' => 'array|max:10', 'home.steps' => 'array|max:10',
            'arrive.steps.*.m' => 'required|in:' . implode(',', array_keys(TravelGeo::STEP_MODES)), 'home.steps.*.m' => 'required|in:' . implode(',', array_keys(TravelGeo::STEP_MODES)),
            'arrive.steps.*.t' => 'nullable|string|max:160', 'home.steps.*.t' => 'nullable|string|max:160',
            'arrive.steps.*.min' => 'required|integer|min:0|max:2880', 'home.steps.*.min' => 'required|integer|min:0|max:2880',
            'commute' => 'nullable|array|max:150', 'commute.*.from' => 'required|string|max:20', 'commute.*.steps' => 'required|array|max:10',
            'commute.*.steps.*.m' => 'required|in:' . implode(',', array_keys(TravelGeo::STEP_MODES)),
            'commute.*.steps.*.t' => 'nullable|string|max:160', 'commute.*.steps.*.min' => 'required|integer|min:0|max:1440',
            'long' => 'nullable|array|max:30', 'long.*' => 'integer|min:0|max:29',
            // the kind of trip picked first (App\Services\TripThemes): a trail or hero by its slug
            'theme' => 'nullable|array', 'theme.kind' => 'required_with:theme|in:' . implode(',', array_keys(TripThemes::INTEREST)),
            'theme.slug' => 'nullable|string|max:120',
        ]);
        // signed out: keep the checked plan in the session and ask for an account; finishPlan() saves it after that
        if (!Auth::check()) {
            abort_unless(Phase::accountsOpen(), 403);
            if (empty($d['keys']) && !array_filter($d['route'] ?? [], fn ($day) => !empty($day['stops']))) return response()->json(['message' => 'Add at least one stop to your route.'], 422);
            $request->session()->put('pending_plan', $d);
            $request->session()->put('url.intended', route('dashboard.trips.plan.finish'));
            return response()->json(['ok' => true, 'signup' => true, 'redirect' => Phase::signUpUrl()]);
        }
        $base = !empty($d['base']) ? $geo->town($d['prov'], $d['base']) : null;

        if (!empty($d['route'])) {
            // validation rebuilds the array in rule order (a day with no stops can come before Day 1), so put
            // the days back in their order before reading them by position
            $route = $d['route'];
            ksort($route, SORT_NUMERIC);
            $route = array_slice(array_values($route), 0, $d['days']);
            if (!array_filter($route, fn ($day) => !empty($day['stops']))) return response()->json(['message' => 'Add at least one stop to your route.'], 422);
            $trip = RgTrip::create([
                'owner_id' => Auth::id(),
                'title' => trim((string) ($d['title'] ?? '')) ?: $d['days'] . ' ' . ($d['days'] === 1 ? 'day' : 'days') . ' in ' . $d['prov'],
                'destination' => $d['prov'], 'base_place' => $base['n'] ?? null,
                'start_date' => $d['start_date'] ?? null, 'days' => $d['days'], 'travelers' => $d['travelers'] ?? null,
                'pace' => $d['pace'] ?? 'balanced', 'transport' => $d['transport'] ?? 'car', 'interests' => $d['interests'] ?? [],
            ]);
            $ids = $rec->applyRoute($trip, $d['prov'], $route, $d['foods'] ?? [], $d['visits'] ?? [], $d['stays'] ?? []);
            // local businesses on the route (stop keys b{id}, App\Services\BusinessTripStops) are not known to the
            // recommender: they are added at their place in the day, then the days are described again
            if ($bizIds = $stops->addToTrip($trip, $d['prov'], $route, $d['visits'] ?? [])) {
                $ids += $bizIds;
                $moved = [];
                foreach ($route as $di => $day) if (!empty($day['moved']) && !empty($day['night'])) $moved[$di + 1] = (string) $day['night'];
                $rec->describeDays($trip->fresh(), $moved, 'built');
            }
            $trip->refresh()->update(['plan_json' => array_merge((array) ($trip->plan_json ?? []), $this->tripExtras($d, $route, $ids, $geo, $base))]);
            RgAuditLog::record('trip_created', ['target_type' => 'trip', 'target_id' => $trip->id]);
            session()->flash('flash', 'Your trip is ready, day by day as you planned it. Drag anything to fine-tune it.');
            return response()->json(['ok' => true, 'redirect' => route('dashboard.trips.show', $trip)]);
        }

        $items = $rec->itemsFromKeys($d['prov'], $d['keys'] ?? []);
        $bizKeys = array_values(array_filter($d['keys'] ?? [], fn ($k) => preg_match('~^b\d+$~', (string) $k)));
        if (!$items && !$bizKeys) return response()->json(['message' => 'Pick at least one place.'], 422);

        $trip = DB::transaction(function () use ($d, $base, $items) {
            $trip = RgTrip::create([
                'owner_id' => Auth::id(),
                'title' => trim((string) ($d['title'] ?? '')) ?: $d['days'] . ' ' . ($d['days'] === 1 ? 'day' : 'days') . ' in ' . $d['prov'],
                'destination' => $d['prov'], 'base_place' => $base['n'] ?? null,
                'start_date' => $d['start_date'] ?? null, 'days' => $d['days'], 'travelers' => $d['travelers'] ?? null,
                'pace' => $d['pace'] ?? 'balanced', 'transport' => $d['transport'] ?? 'car', 'interests' => $d['interests'] ?? [],
            ]);
            foreach ($items as $i => $it) RgTripItem::create($it + ['trip_id' => $trip->id, 'day' => 0, 'position' => $i + 1]);
            return $trip;
        });
        // picked local businesses go in with the rest, then everything is arranged into days together
        if ($bizKeys) {
            $stops->addToTrip($trip, $d['prov'], [['stops' => $bizKeys]], $d['visits'] ?? []);
            RgTripItem::where('trip_id', $trip->id)->where('source_type', 'business')->where('day', 1)->update(['day' => 0, 'position' => DB::raw('position + ' . (count($items) + 1))]);
        }
        $res = $rec->arrangeTrip($trip);
        RgAuditLog::record('trip_created', ['target_type' => 'trip', 'target_id' => $trip->id]);
        session()->flash('flash', 'Your trip is ready. ' . ($res ? $this->arrangedMessage($res, $trip->days) : ''));
        return response()->json(['ok' => true, 'redirect' => route('dashboard.trips.show', $trip)]);
    }

    /** After signing up or in: the trip planned while signed out (kept by storePlan) is created, once. */
    public function finishPlan(Request $request, TripRecommender $rec, TravelGeo $geo, BusinessTripStops $stops)
    {
        // the next page still sends sign_up to GA4
        $request->session()->reflash();
        $plan = $request->session()->pull('pending_plan');
        if (!is_array($plan)) return redirect()->route('dashboard.trips.index');
        $request->replace($plan);
        $res = $this->storePlan($request, $rec, $geo, $stops)->getData(true);
        if (empty($res['redirect'])) return redirect()->route('dashboard.trips.index')->withErrors(['trip' => $res['message'] ?? 'Could not create the trip. Please try again.']);
        // the builder's own page is gone by now, so the trip page counts the trip (layouts/dashboard)
        return redirect($res['redirect'])->with('trip_created', ['prov' => (string) $plan['prov'], 'days' => (int) $plan['days']]);
    }

    /**
     * What the builder adds to plan_json: the starting point, the trip there and home, the day's hours, the
     * commute steps per leg (keyed by the item the leg arrives at, "from" the item before it or "start") and
     * the long days kept on purpose.
     */
    private function tripExtras(array $d, array $route, array $ids, TravelGeo $geo, ?array $base): array
    {
        $steps = fn (array $list) => array_values(array_map(fn ($s) => [
            'm' => (string) $s['m'], 't' => \Illuminate\Support\Str::limit(trim((string) ($s['t'] ?? '')) ?: TravelGeo::STEP_MODES[$s['m']], 160, ''), 'min' => (int) $s['min'],
        ], array_slice($list, 0, 10)));
        $origin = $geo->origin($d['origin'] ?? null);
        $out = ['hours' => !empty($d['hours']) ? (int) $d['hours'] : null, 'origin' => null, 'arrive' => null, 'home' => null, 'commute' => [], 'long' => []];
        if ($origin) {
            $out['origin'] = ['n' => $origin['n'], 'p' => $origin['p'], 'k' => $origin['k']];
            foreach (['arrive', 'home'] as $w) {
                if (empty($d[$w]['steps'])) continue;
                $list = $steps($d[$w]['steps']);
                $out[$w] = ['count' => (bool) ($d[$w]['count'] ?? true), 'label' => \Illuminate\Support\Str::limit((string) ($d[$w]['label'] ?? ''), 120, ''),
                    'min' => array_sum(array_column($list, 'min')), 'steps' => $list, 'from' => $w === 'arrive' ? $origin['n'] : null, 'to' => $w === 'arrive' ? ($base['n'] ?? null) : $origin['n']];
            }
        }
        foreach ($route as $day) {
            $stops = array_values($day['stops'] ?? []);
            foreach ($stops as $p => $key) {
                $c = $d['commute'][$key] ?? null;
                if (!$c || !isset($ids[$key])) continue;
                if ($p > 0 && ($c['from'] !== $stops[$p - 1] || !isset($ids[$stops[$p - 1]]))) continue;
                $list = $steps($c['steps']);
                $out['commute'][$ids[$key]] = ['from' => $p === 0 ? 'start' : $ids[$stops[$p - 1]], 'min' => array_sum(array_column($list, 'min')), 'steps' => $list];
            }
        }
        foreach ($d['long'] ?? [] as $i) if ((int) $i < count($route)) $out['long'][] = (int) $i + 1;
        // the kind of trip: a trail or a hero only by a page that exists
        $kind = (string) ($d['theme']['kind'] ?? '');
        $slug = (string) ($d['theme']['slug'] ?? '');
        $out['theme'] = match (true) {
            $kind === 'trail' => \App\Services\HistoryTrails::page($slug) ? ['kind' => 'trail', 'slug' => $slug] : null,
            $kind === 'hero' => \App\Services\Heroes::page($slug) ? ['kind' => 'hero', 'slug' => $slug] : null,
            $kind !== '' => ['kind' => $kind],
            default => null,
        };
        return $out;
    }

    private function planInput(Request $request, TravelGeo $geo): array
    {
        $d = $request->validate([
            'prov' => 'required|string|max:80', 'base' => 'nullable|string|max:120',
            'days' => 'required|integer|min:1|max:30', 'pace' => 'nullable|in:' . implode(',', array_keys(RgTrip::PACES)),
            'interests' => 'nullable|array', 'interests.*' => 'in:' . implode(',', array_keys(RgTrip::INTERESTS)),
            'month' => 'nullable|integer|min:1|max:12',
            'transport' => 'nullable|in:' . implode(',', array_keys(TravelGeo::MODES)),
            // the most hours a day should hold (the builder warns past it)
            'hours' => 'nullable|integer|min:4|max:16',
        ]);
        abort_unless(in_array($d['prov'], $geo->provinces(), true), 404);
        $d['budget'] = !empty($d['hours']) ? (int) $d['hours'] * 60 : null;
        // travel times follow how the traveler gets around
        TravelGeo::setMode($d['transport'] ?? 'car');
        $d['days'] = (int) $d['days'];
        return $d;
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
        // a new account: the page they go back to still sends sign_up to GA4 (layouts/partials/sign-up-event)
        $request->session()->reflash();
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
            'source_type' => 'nullable|in:keyword,spot,resort,fiesta,custom,business',
            'source_id' => 'nullable|integer',
            'note' => 'nullable|string|max:1000',
            'day' => 'nullable|integer|min:0|max:' . $trip->days,
        ]);
        // a local business (its page's "Add to trip"): the item is filled from the business itself
        $biz = null;
        if (($d['source_type'] ?? null) === 'business') {
            $biz = !empty($d['source_id']) && Phase::businessesOpen() ? RgBusiness::published()->find((int) $d['source_id']) : null;
            if ($biz) {
                $d = array_merge($d, ['kind' => $biz->tripKind(), 'title' => mb_substr($biz->name, 0, 200), 'place' => $biz->town, 'province' => $biz->province,
                    'url' => '/business/' . $biz->slug, 'image' => RgBusiness::mediaUrl($biz->cover_path ?: $biz->logo_path)]);
            } else {
                $d['source_type'] = 'custom';
                $d['source_id'] = null;
            }
        }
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
        $item = RgTripItem::create($d + ['trip_id' => $trip->id, 'day' => $day, 'position' => TripPlanner::nextPosition($trip->id, $day)]);
        if ($biz) BusinessStats::bump($biz->id, 'business', '', 'trip_adds');
        return $item;
    }

    private function itemJson(RgTripItem $i): array
    {
        return $i->only(['id', 'day', 'position', 'kind', 'title', 'place', 'province', 'url', 'image', 'time_label', 'visit_minutes', 'note']);
    }

    private function validated(Request $request, bool $creating): array
    {
        $data = $request->validate([
            'title' => ($creating ? 'required' : 'sometimes') . '|string|max:160',
            'start_date' => 'nullable|date',
            'days' => ($creating ? 'required' : 'sometimes') . '|integer|min:1|max:30',
            'travelers' => 'nullable|string|max:60',
            'pace' => 'nullable|in:' . implode(',', array_keys(RgTrip::PACES)),
            'transport' => 'nullable|in:' . implode(',', array_keys(TravelGeo::MODES)),
            'interests' => 'nullable|array',
            'interests.*' => 'in:' . implode(',', array_keys(RgTrip::INTERESTS)),
            'notes' => 'nullable|string|max:2000',
        ]);
        if (array_key_exists('pace', $data) && !$data['pace']) $data['pace'] = 'balanced';
        if (array_key_exists('transport', $data) && !$data['transport']) $data['transport'] = 'car';
        return $data;
    }

    private function done(Request $request, RgTrip $trip, string $msg, array $extra = [])
    {
        return $request->expectsJson() ? response()->json(['ok' => true, 'message' => $msg] + $extra) : back()->with('flash', $msg);
    }
}
