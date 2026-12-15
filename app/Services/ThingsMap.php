<?php

namespace App\Services;

use App\Models\RgFiesta;
use Illuminate\Support\Facades\Cache;

/**
 * The maps of the Things to Do pages: every place the hub item guides name ("Where to do it", the
 * `where` lists in database/data/hub_items/{hub}.json) and every published fiesta at its town, one pin
 * per place (App\Services\PlaceLocator), drawn by partials/things-map with the Trace History map engine.
 *
 * Shape: filters [{label, color}], items [{n name, u url, f filter}], places [{x, y, name, rows: [[item,
 * note]]}], bbox, count. Hub data comes from files (cached a day, keyed by the files' times); the
 * fiesta map from the database (cached 10 minutes).
 */
class ThingsMap
{
    public const PALETTE = ['#0284c7', '#15803d', '#7c3aed', '#c2410c', '#be185d', '#0f766e', '#a16207', '#4338ca'];

    /** What each map is called on its page. */
    public const TEXT = [
        'activities' => ['h' => 'Where to do it, on the map', 'lede' => 'Every place our activity guides name, pinned at its town or site. Pick a kind of adventure or one activity, then tap a pin to see what you can do there.', 'noun' => ['activity', 'activities'], 'pick' => 'Every activity'],
        'buys' => ['h' => 'Where to buy it, on the map', 'lede' => 'The towns, markets and workshops our pasalubong guides name. Pick a kind of find or one item, then tap a pin to see what to bring home from there.', 'noun' => ['find', 'finds'], 'pick' => 'Every find'],
        'cultures' => ['h' => 'Where to meet them, on the map', 'lede' => 'The homelands and towns our culture guides name for each people. Pick a group of peoples or one people, then tap a pin to see who lives there.', 'noun' => ['people', 'peoples'], 'pick' => 'Every people'],
        'foods' => ['h' => 'Where to try it, on the map', 'lede' => 'The towns and kitchens our dish guides name. Pick a kind of dish or one dish, then tap a pin to see what to eat there.', 'noun' => ['dish', 'dishes'], 'pick' => 'Every dish'],
        'fiestas' => ['h' => 'Festivals on the map, month by month', 'lede' => 'Every festival in this guide, pinned at its town. Pick a month to see what is on, or one festival, then tap a pin.', 'noun' => ['festival', 'festivals'], 'pick' => 'Every festival'],
    ];

    public function __construct(private PlaceLocator $loc)
    {
    }

    public function hub(string $hub): array
    {
        $file = database_path('data/hub_items/' . $hub . '.json');
        $places = database_path('data/map_places.json');
        $v = (is_file($file) ? filemtime($file) : 0) . '.' . (is_file($places) ? filemtime($places) : 0);
        return Cache::remember('rg.thingsmap.v3.' . $hub . '.' . $v, 86400, fn () => $this->buildHub($hub));
    }

    public function fiestas(): array
    {
        return Cache::remember('rg.thingsmap.v3.fiestas', 600, fn () => $this->buildFiestas());
    }

    /** Map points for an item page's "Where to do it" list, one per row ([x, y, name] or null). */
    public function wherePoints(array $where): array
    {
        $out = [];
        foreach ($where as $w) {
            $hit = $this->loc->locate((string) ($w['place'] ?? ''));
            if (!$hit) { $out[] = null; continue; }
            [$x, $y] = HistoryTrails::project((float) $hit['ll'][0], (float) $hit['ll'][1]);
            $out[] = ['x' => $x, 'y' => $y, 'name' => (string) $w['place'], 'area' => $hit['level'] === 'province'];
        }
        return $out;
    }

    private function buildHub(string $hub): array
    {
        $filters = [];
        $items = [];
        $rows = [];
        foreach (HubItems::categories($hub) as $ci => $cat) {
            $f = count($filters);
            $filters[] = ['label' => self::shortLabel((string) ($cat['label'] ?? '')), 'color' => self::PALETTE[$ci % count(self::PALETTE)]];
            foreach ($cat['items'] ?? [] as $it) {
                $slug = (string) ($it['slug'] ?? '');
                $content = $slug !== '' ? HubItems::content($hub, $slug) : null;
                if (!$content || !$content['where']) continue;
                $idx = count($items);
                $items[] = ['n' => (string) ($it['name'] ?? $content['title']), 'u' => HubItems::url($hub, $slug), 'f' => $f];
                foreach ($content['where'] as $w) {
                    foreach ($this->loc->locateAll($w['place']) as $hit) $rows[] = [$hit, $idx, self::note($w['place'], $hit, $w['note'])];
                }
            }
        }
        return $this->assemble($filters, $items, $rows);
    }

    private function buildFiestas(): array
    {
        $filters = [];
        // one colour per month, round the year (cool months blue, summer red, rainy months green), grey for movable feasts
        $colors = ['#1d4ed8', '#7c3aed', '#c026d3', '#db2777', '#e11d48', '#ea580c', '#d97706', '#65a30d', '#16a34a', '#0d9488', '#0891b2', '#0369a1'];
        foreach (array_values(RgFiesta::MONTH_LABELS) as $i => $label) $filters[] = ['label' => mb_substr($label, 0, 3), 'color' => $colors[$i % 12]];
        $filters[] = ['label' => 'Movable', 'color' => '#64748b'];
        $items = [];
        $rows = [];
        try {
            $list = RgFiesta::where('is_published', 1)->orderBy('month')->orderBy('name')->get(['name', 'slug', 'city_or_town', 'province', 'month', 'date_label']);
        } catch (\Throwable $e) {
            $list = collect();
        }
        foreach ($list as $fz) {
            $town = trim((string) $fz->city_or_town);
            $prov = trim((string) $fz->province);
            $hits = $this->loc->locateAll(trim($town . ', ' . $prov, ', '));
            if (!$hits && $prov !== '') $hits = array_filter([$this->loc->locate($prov)]);
            if (!$hits) continue;
            $idx = count($items);
            $items[] = ['n' => (string) $fz->name, 'u' => route('fiestas.show', $fz->slug, false), 'f' => $fz->month ? (int) $fz->month - 1 : 12];
            $when = trim((string) $fz->date_label) ?: ($fz->month ? (RgFiesta::MONTH_LABELS[$fz->month] ?? '') : '');
            foreach ($hits as $hit) $rows[] = [$hit, $idx, $when . ($hit['level'] === 'province' && $town !== '' ? ' · ' . $town : '')];
        }
        return $this->assemble($filters, $items, $rows);
    }

    /** One pin per place, the busiest places first. */
    private function assemble(array $filters, array $items, array $rows): array
    {
        $places = [];
        foreach ($rows as [$hit, $idx, $note]) {
            $k = $hit['key'];
            if (!isset($places[$k])) {
                [$x, $y] = HistoryTrails::project((float) $hit['ll'][0], (float) $hit['ll'][1]);
                $places[$k] = ['x' => $x, 'y' => $y, 'name' => $hit['label'], 'area' => $hit['level'] === 'province', 'rows' => []];
            }
            // an item once per place (a dish listed at two stalls of one town)
            foreach ($places[$k]['rows'] as $r) if ($r[0] === $idx) continue 2;
            $places[$k]['rows'][] = [$idx, $note];
        }
        $places = array_values($places);
        usort($places, fn ($a, $b) => [count($b['rows']), $a['name']] <=> [count($a['rows']), $b['name']]);
        return [
            'filters' => $filters,
            'items' => $items,
            'places' => $places,
            'bbox' => $places ? HistoryTrails::bbox($places) : [0, 0, 1000, 1753],
            'count' => count($places),
        ];
    }

    /** The row's note: the site named before the town ("Kayangan Lake") leads its note. */
    private static function note(string $place, array $hit, string $note): string
    {
        $first = trim((string) preg_split('~\s*,\s*~', trim((string) preg_replace('~\s*\(.*?\)\s*~', ' ', $place)))[0]);
        $label = mb_strtolower($hit['label']);
        $lead = $first !== '' && !str_starts_with($label, mb_strtolower($first)) && $hit['level'] !== 'town' ? $first : '';
        $note = trim($note);
        if ($lead !== '' && stripos($note, $lead) === false) $note = $lead . ($note !== '' ? ': ' . $note : '');
        return mb_strlen($note) > 220 ? rtrim(mb_substr($note, 0, 217), " ,.;:") . '…' : $note;
    }

    /** "Northern Luzon: Cordillera / Igorot Groups" -> "Cordillera / Igorot Groups". */
    private static function shortLabel(string $label): string
    {
        $label = trim((string) preg_replace('~\s*\(.*?\)\s*~', ' ', $label));
        if (str_contains($label, ':')) $label = trim(substr($label, strpos($label, ':') + 1));
        return str_replace(' & ', ' and ', $label);
    }
}
