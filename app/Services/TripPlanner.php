<?php

namespace App\Services;

use App\Models\RgResort;
use App\Models\RgTrip;
use App\Models\RgTripItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Trip planner: search the site's own content for things to add, and arrange a trip's items
 * into days (rule-based). The AI planner lives in TripAi.
 */
class TripPlanner
{
    /** Stops per day by pace (stays and notes do not count). */
    public const PER_DAY = ['relaxed' => 3, 'balanced' => 4, 'packed' => 5];

    /**
     * Places, destination guides, stays and festivals matching $q, as add-to-trip payloads.
     *
     * @return array<int, array<string, mixed>>
     */
    public function search(string $q, int $limit = 24): array
    {
        $q = trim($q);
        if (mb_strlen($q) < 2) return [];
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
        $out = [];

        // tourist spots (photographed spots from the town guides and the older spot library)
        $spots = DB::table('rg_tourist_spots as s')
            ->leftJoin('rg_media as m', 'm.id', '=', 's.media_id')
            ->leftJoin('rg_seo_pages as p', 'p.keyword_id', '=', 's.keyword_id')
            ->leftJoin('rg_keywords as k', 'k.id', '=', 's.keyword_id')
            ->where('s.status', 'published')
            ->where(fn ($w) => $w->where('s.name', 'like', $like)->orWhere('s.location', 'like', $like)->orWhere('s.region_label', 'like', $like))
            ->orderByRaw('CASE WHEN s.name LIKE ? THEN 0 ELSE 1 END', [$q . '%'])
            // spots from the town guides (exact town, checked photo) before the older spot library
            ->orderByRaw("CASE WHEN k.notes = 'town-research' THEN 0 ELSE 1 END")
            ->limit($limit)
            ->get(['s.id', 's.name', 's.location', 's.region_label', 's.description', 'm.path', 'p.slug', 'p.is_published', 'k.notes']);
        $seen = [];
        foreach ($spots as $s) {
            // a place in both libraries shows once (the town-guide entry, which sorts first);
            // town-guide spots with the same name are different places and all stay
            $key = trim(preg_replace('~\s+~', ' ', preg_replace('~\(.*?\)|[^a-z0-9 ]~', ' ', mb_strtolower($s->name))));
            if ($s->notes !== 'town-research' && isset($seen[$key])) continue;
            $seen[$key] = true;
            $out[] = [
                'kind' => 'place', 'title' => $s->name, 'place' => $s->location, 'province' => $s->region_label,
                'url' => ($s->slug && $s->is_published) ? '/' . $s->slug : null,
                'image' => $s->path ? '/storage/' . ltrim($s->path, '/') : null,
                'source_type' => 'spot', 'source_id' => $s->id, 'blurb' => Str::limit((string) $s->description, 120),
            ];
        }

        // destination guides (town guides, province pages and the older keyword guides)
        $pages = DB::table('rg_seo_pages as p')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')
            ->where('p.is_published', 1)
            ->where(fn ($w) => $w->where('p.h1', 'like', $like)->orWhere('k.phrase', 'like', $like))
            ->orderByRaw("CASE WHEN k.notes = 'town-research' THEN 0 ELSE 1 END")
            ->limit(12)
            ->get(['p.keyword_id', 'p.slug', 'p.h1', 'p.meta_description', 'p.og_image_path', 'k.notes']);
        foreach ($pages as $p) {
            [$place, $prov] = self::placeFromH1((string) $p->h1);
            $out[] = [
                'kind' => 'guide', 'title' => $p->h1, 'place' => $place, 'province' => $prov, 'url' => '/' . $p->slug,
                'image' => $p->og_image_path ? '/storage/' . ltrim($p->og_image_path, '/') : $this->pagePhoto((int) $p->keyword_id),
                'source_type' => 'keyword', 'source_id' => $p->keyword_id, 'blurb' => Str::limit((string) $p->meta_description, 120),
            ];
        }

        // stays (real, published resorts only)
        foreach (RgResort::real()->where('status', 'published')
            ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('city', 'like', $like)->orWhere('province', 'like', $like))
            ->limit(8)->get() as $r) {
            $out[] = [
                'kind' => 'stay', 'title' => $r->name, 'place' => $r->city, 'province' => $r->province, 'url' => route('resort.show', $r->slug),
                'image' => $r->hero_path ? '/storage/' . ltrim($r->hero_path, '/') : null,
                'source_type' => 'resort', 'source_id' => $r->id, 'blurb' => Str::limit((string) $r->tagline, 120),
            ];
        }

        // festivals
        if (Schema::hasTable('rg_fiestas')) {
            foreach (DB::table('rg_fiestas')->where('is_published', 1)
                ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('city_or_town', 'like', $like)->orWhere('province', 'like', $like))
                ->limit(6)->get() as $f) {
                $out[] = [
                    'kind' => 'festival', 'title' => $f->name, 'place' => $f->city_or_town, 'province' => $f->province, 'url' => route('fiestas.show', $f->slug),
                    'image' => $f->cover_image_path ? '/storage/' . ltrim($f->cover_image_path, '/') : null,
                    'source_type' => 'fiesta', 'source_id' => $f->id, 'blurb' => trim(($f->date_label ?: $f->month) . '. ' . Str::limit((string) $f->summary, 100)),
                ];
            }
        }
        return $out;
    }

    /** "Tourist Spots in El Nido, Palawan" -> ["El Nido", "Palawan"]. */
    public static function placeFromH1(string $h1): array
    {
        if (preg_match('~^Tourist Spots in (.+?), (.+)$~i', $h1, $m)) return [trim(preg_replace('~ Town$~', '', $m[1])), trim($m[2])];
        if (preg_match('~^Tourist Spots in (.+)$~i', $h1, $m)) return [null, trim($m[1])];
        if (preg_match('~ in ([A-Z][\w .\'-]+?)(?:,\s*([A-Z][\w .\'-]+))?$~u', $h1, $m)) return [trim($m[1]), isset($m[2]) ? trim($m[2]) : null];
        return [null, null];
    }

    /** First photographed spot of a guide page. */
    public function pagePhoto(int $keywordId): ?string
    {
        $path = DB::table('rg_tourist_spots as s')->join('rg_media as m', 'm.id', '=', 's.media_id')
            ->where('s.keyword_id', $keywordId)->orderBy('s.id')->value('m.path');
        return $path ? '/storage/' . ltrim($path, '/') : null;
    }

    /** Other photographed spots in the trip's towns that are not on the trip yet (suggestions). */
    public function suggestions(RgTrip $trip, int $limit = 12): array
    {
        $places = $trip->items->pluck('place')->filter()->unique()->values()->all();
        if (!$places) return [];
        $have = $trip->items->where('source_type', 'spot')->pluck('source_id')->filter()->all();
        return DB::table('rg_tourist_spots as s')->leftJoin('rg_media as m', 'm.id', '=', 's.media_id')
            ->leftJoin('rg_seo_pages as p', 'p.keyword_id', '=', 's.keyword_id')
            ->where('s.status', 'published')->whereIn('s.location', $places)
            ->when($have, fn ($q) => $q->whereNotIn('s.id', $have))
            ->whereNotNull('s.media_id')
            ->limit($limit)
            ->get(['s.id', 's.name', 's.location', 's.region_label', 's.description', 'm.path', 'p.slug', 'p.is_published'])
            ->map(fn ($s) => ['kind' => 'place', 'title' => $s->name, 'place' => $s->location, 'province' => $s->region_label,
                'url' => ($s->slug && $s->is_published) ? '/' . $s->slug : null, 'image' => $s->path ? '/storage/' . ltrim($s->path, '/') : null,
                'source_type' => 'spot', 'source_id' => $s->id, 'blurb' => Str::limit((string) $s->description, 120)])
            ->all();
    }

    /**
     * Rule-based arrangement: keep each town together, towns in the order they were added,
     * fill days by the trip's pace, put a stay on the first day in its town, and leave
     * the remaining days free. Notes keep their day.
     */
    public function arrange(RgTrip $trip): void
    {
        $items = $trip->items()->get();
        $days = max(1, (int) $trip->days);
        $perDay = self::PER_DAY[$trip->pace] ?? 4;

        // group by town (fall back to province, then "Other"), keep first-seen order
        $groups = [];
        foreach ($items as $it) {
            if ($it->kind === 'note') continue;
            $key = mb_strtolower(trim((string) ($it->place ?: $it->province ?: 'Other')));
            $groups[$key][] = $it;
        }
        // how many stop slots each group needs
        $need = [];
        foreach ($groups as $k => $g) $need[$k] = max(1, (int) ceil(count(array_filter($g, fn ($i) => $i->kind !== 'stay')) / $perDay));
        // squeeze when there are more stop-days than trip days
        while (array_sum($need) > $days && max($need) > 1) {
            $k = array_search(max($need), $need, true);
            $need[$k]--;
        }
        // spare days: give the busiest town another day while every day keeps at least two stops
        $stopCount = [];
        foreach ($groups as $k => $g) $stopCount[$k] = count(array_filter($g, fn ($i) => $i->kind !== 'stay'));
        while (array_sum($need) < $days) {
            $best = null; $ratio = 0;
            foreach ($need as $k => $n) if ($stopCount[$k] >= 2 * ($n + 1) && $stopCount[$k] / $n > $ratio) { $best = $k; $ratio = $stopCount[$k] / $n; }
            if ($best === null) break;
            $need[$best]++;
        }

        // more towns than days: share days between neighbouring towns (in the order added) so the
        // stops spread evenly, instead of piling every leftover town onto the last day
        $shared = [];
        if (count($groups) > $days) {
            $keys = array_keys($groups);
            $size = array_map(fn ($k) => max(1, $stopCount[$k]), $keys);
            $target = (int) ceil(array_sum($size) / $days);
            $d = 1; $acc = 0;
            foreach ($keys as $i => $k) {
                $left = count($keys) - $i;
                if ($acc > 0 && $d < $days && ($acc + $size[$i] > $target || $left <= $days - $d)) { $d++; $acc = 0; }
                $shared[$k] = $d;
                $acc += $size[$i];
            }
        }

        $day = 1; $plan = [];
        foreach ($groups as $k => $g) {
            $span = $shared ? 1 : $need[$k];
            $start = $shared ? $shared[$k] : min($day, $days);
            $stops = array_values(array_filter($g, fn ($i) => $i->kind !== 'stay'));
            $stays = array_values(array_filter($g, fn ($i) => $i->kind === 'stay'));
            foreach ($stays as $s) $plan[] = [$s, $start];
            foreach ($stops as $i => $s) $plan[] = [$s, min($days, $start + intdiv($i * $span, max(1, count($stops))))];
            $day = min($days, $start + $span);
            if ($start + $span > $days) $day = $days;
        }

        DB::transaction(function () use ($plan, $items) {
            $pos = [];
            // food stops go after the places of their day, stays first
            $order = ['stay' => 0, 'guide' => 1, 'place' => 2, 'festival' => 3, 'food' => 4];
            usort($plan, fn ($a, $b) => [$a[1], $order[$a[0]->kind] ?? 2] <=> [$b[1], $order[$b[0]->kind] ?? 2]);
            foreach ($plan as [$it, $d]) {
                $pos[$d] = ($pos[$d] ?? 0) + 1;
                $it->update(['day' => $d, 'position' => $pos[$d]]);
            }
            foreach ($items->where('kind', 'note') as $n) $n->update(['position' => ($pos[$n->day] ?? 0) + 1]);
        });

        $titles = [];
        foreach ($trip->fresh()->itemsByDay() as $d => $list) {
            if ($d === 0) continue;
            $towns = collect($list)->pluck('place')->filter()->unique()->values()->all();
            $titles[$d] = ['title' => $towns ? implode(' and ', array_slice($towns, 0, 2)) : 'Free day', 'summary' => '', 'tips' => []];
        }
        $trip->update(['plan_json' => ['days' => $titles], 'plan_source' => 'arranged', 'planned_at' => now()]);
    }

    /** Next free position at the end of a day. */
    public static function nextPosition(int $tripId, int $day): int
    {
        return (int) RgTripItem::where('trip_id', $tripId)->where('day', $day)->max('position') + 1;
    }
}
