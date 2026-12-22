<?php

namespace App\Services;

use App\Models\RgBusiness;
use App\Models\RgTrip;
use App\Models\RgTripItem;
use Illuminate\Support\Str;

/**
 * Local businesses in the trip builder: the published businesses the AI (or the rules) placed in the towns
 * of the province being planned, as stop cards shaped like the builder's own (keys "b{id}"), and the trip
 * items they become when the trip is saved (source_type business). Kept apart from TripRecommender.
 */
class BusinessTripStops
{
    /** Minutes a traveler usually spends there, by business type. */
    public const VISIT = ['resort' => 180, 'hotel' => 30, 'inn' => 30, 'restaurant' => 60, 'cafe' => 45, 'food_stall' => 30, 'pasalubong' => 30,
        'store' => 30, 'tour' => 180, 'activity' => 120, 'transport' => 30, 'spa' => 90, 'other' => 45];

    public function __construct(private TravelGeo $geo, private BusinessRecs $recs)
    {
    }

    /** Stop cards for the builder. */
    public function cards(string $prov): array
    {
        $out = [];
        foreach ($this->recs->forProvince($prov) as $r) {
            $tk = (string) ($r['town_key'] ?: ($r['towns'][0] ?? ''));
            $t = str_contains($tk, '|') ? $this->geo->town(...explode('|', $tk, 2)) : null;
            $ll = ($r['lat'] !== null && $r['lng'] !== null) ? [(float) $r['lat'], (float) $r['lng']] : ($t['ll'] ?? null);
            if (!$ll) continue;
            $visit = self::VISIT[$r['type']] ?? 45;
            $amen = (array) json_decode((string) ($r['amenities'] ?? '[]'), true);
            $out[] = [
                'key' => 'b' . $r['id'], 'kind' => 'place', 'biz' => (int) $r['id'],
                'title' => (string) $r['name'], 'place' => $t['n'] ?? (string) $r['town'], 'type' => 'business',
                'type_label' => RgBusiness::TYPES[$r['type']][0] ?? 'Business', 'visit' => $visit,
                'visit_label' => in_array($r['type'], ['hotel', 'inn'], true) ? 'Check in, about ' . TravelGeo::label($visit) : TravelGeo::label($visit) . ' there',
                'from' => 0, 'from_label' => '', 'band' => 'near',
                'image' => RgBusiness::mediaUrl($r['cover_path'] ?: $r['logo_path']),
                'url' => route('business.show', $r['slug']),
                'blurb' => Str::limit((string) $r['short_description'], 160),
                'match' => [], 'tags' => $this->tags((string) $r['type'], $amen),
                'll' => $ll, 'i' => $t['i'] ?? ($this->geo->province($prov)['i'] ?? 'luzon'), 'town' => $t['k'] ?? null,
                // the builder ranks by score * 30 minus the extra travel: a business sits among the good fits, never above every place
                'score' => round(1 + 3 * min(100, (int) $r['score']) / 100, 2), 'credit' => null,
                'towns' => array_values(array_unique(array_map(fn ($k) => substr((string) $k, strpos((string) $k, '|') + 1), (array) $r['towns']))),
            ];
        }
        return $out;
    }

    private function tags(string $type, array $amenities): array
    {
        return match ($type) {
            'restaurant', 'cafe', 'food_stall', 'pasalubong' => ['food'],
            'resort' => in_array('beachfront', $amenities, true) ? ['beaches', 'family'] : ['family'],
            'tour', 'activity' => in_array('family', $amenities, true) ? ['nature', 'family'] : ['nature'],
            default => [],
        };
    }

    /**
     * Save the business stops of a built route as trip items, at their place in each day (the route's own
     * positions, as TripRecommender::applyRoute numbers the other stops). Counts a trip add for each.
     *
     * @return array<string, int> route key => trip item id
     */
    public function addToTrip(RgTrip $trip, string $prov, array $route, array $visits = []): array
    {
        $want = [];
        foreach ($route as $d => $day) {
            foreach (array_values($day['stops'] ?? []) as $p => $key) {
                if (preg_match('~^b(\d+)$~', (string) $key, $m) && !isset($want[$key])) $want[$key] = [(int) $m[1], $d + 1, $p + 1];
            }
        }
        if (!$want) return [];
        $biz = RgBusiness::published()->whereIn('id', array_column($want, 0))->get()->keyBy('id');
        $ids = [];
        $stats = [];
        foreach ($want as $key => [$id, $day, $pos]) {
            $b = $biz[$id] ?? null;
            if (!$b) continue;
            $t = app(BusinessPlacer::class)->townOf($b);
            $mins = isset($visits[$key]) ? max(10, min(720, (int) $visits[$key])) : (self::VISIT[$b->type] ?? 45);
            $ids[$key] = RgTripItem::create([
                // a lodging picked as a stop of the day stays a stop (the night's stay is the route's own "night")
                'trip_id' => $trip->id, 'day' => $day, 'position' => $pos, 'kind' => $b->tripKind() === 'stay' ? 'place' : $b->tripKind(),
                'title' => Str::limit($b->name, 195, ''), 'place' => $t['n'] ?? $b->town, 'province' => $b->province ?: $prov,
                'url' => '/business/' . $b->slug, 'image' => RgBusiness::mediaUrl($b->cover_path ?: $b->logo_path),
                'source_type' => 'business', 'source_id' => $b->id, 'visit_minutes' => $mins,
                'note' => $b->short_description ? Str::limit($b->short_description, 990) : null,
            ])->id;
            $stats[] = [$b->id, 'trip', 'prov:' . $prov, ['trip_adds' => 1]];
        }
        BusinessStats::add($stats);
        return $ids;
    }
}
