<?php

namespace App\Http\Controllers;

use App\Services\UnifiedSearchIndex;
use Illuminate\Http\Request;

/**
 * Typeahead suggestions for the global nav search bar. Filters the
 * cached UnifiedSearchIndex server-side (so the ~1,100-item index is
 * never shipped on every page) and returns the top-ranked matches.
 */
class SearchController extends Controller
{
    public function suggest(Request $request)
    {
        $q = mb_strtolower(trim((string) $request->query('q', '')));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $index = app(UnifiedSearchIndex::class)->build();

        $scored = [];
        foreach ($index as $item) {
            $hay = (string) ($item['haystack'] ?? '');
            $pos = mb_strpos($hay, $q);
            if ($pos === false) {
                continue;
            }
            // Rank: label-prefix > word-start > anywhere; then search
            // volume as a tiebreak, and a small earlier-position bonus.
            $label = mb_strtolower((string) ($item['label'] ?? ''));
            if (mb_strpos($label, $q) === 0) {
                $score = 1000;
            } elseif (mb_strpos(' ' . $hay, ' ' . $q) !== false) {
                $score = 500;
            } else {
                $score = 150;
            }
            $score += min((int) ($item['volume'] ?? 0), 200000) / 2000;
            $score -= min($pos, 50);
            $scored[] = ['s' => $score, 'i' => $item];
        }

        usort($scored, fn ($a, $b) => $b['s'] <=> $a['s']);

        // Cap per type so the grouped dropdown shows variety across
        // Regions / Destinations / Stays / Food / Spots / Blog rather
        // than 18 of one kind.
        $perType = [];
        $results = [];
        foreach ($scored as $row) {
            $it = $row['i'];
            $type = (string) ($it['type'] ?? '');
            $perType[$type] = ($perType[$type] ?? 0) + 1;
            if ($perType[$type] > 6) {
                continue;
            }
            $results[] = [
                'type' => $type,
                'label' => (string) ($it['label'] ?? ''),
                'sub' => (string) ($it['sub'] ?? ''),
                'url' => (string) ($it['url'] ?? '#'),
                'image' => $it['image'] ?? null,
            ];
            if (count($results) >= 18) {
                break;
            }
        }

        // local businesses (free business profiles) by name or town; each one shown counts as a search
        // impression once per visitor session per 30 minutes, an opened one as a click (?src=search)
        $biz = $this->businesses($q);
        if ($biz) {
            $seen = (array) $request->session()->get('bz_search_seen', []);
            $rows = [];
            foreach ($biz as $b) {
                $results[] = ['type' => 'business', 'label' => $b['name'], 'sub' => $b['sub'], 'url' => $b['url'] . '?src=search', 'image' => $b['image']];
                if (time() - (int) ($seen[$b['id']] ?? 0) >= 1800 && !\App\Support\Behavior::isBot($request->userAgent())) {
                    $seen[$b['id']] = time();
                    $rows[] = [$b['id'], 'search', '', ['impressions' => 1]];
                }
            }
            if ($rows) {
                $request->session()->put('bz_search_seen', array_slice($seen, -200, null, true));
                \App\Services\BusinessStats::add($rows);
            }
        }

        return response()->json(['results' => $results]);
    }

    /** @return array<int, array{id: int, name: string, sub: string, url: string, image: ?string}> */
    private function businesses(string $q): array
    {
        if (!\App\Support\Phase::businessesOpen()) return [];
        try {
            return \Illuminate\Support\Facades\Cache::remember('bz_search_' . md5($q), 300, function () use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                return \App\Models\RgBusiness::published()
                    ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('town', 'like', $like))
                    ->orderByRaw('CASE WHEN LOWER(name) LIKE ? THEN 0 ELSE 1 END', [addcslashes($q, '%_\\') . '%'])
                    ->limit(5)->get(['id', 'name', 'slug', 'type', 'town', 'province', 'cover_path', 'logo_path'])
                    ->map(fn ($b) => ['id' => $b->id, 'name' => $b->name, 'sub' => trim($b->typeLabel() . ($b->placeLabel() ? ' · ' . $b->placeLabel() : '')),
                        'url' => $b->url(), 'image' => $b->coverUrl()])->all();
            });
        } catch (\Throwable $e) {
            return []; // tables not migrated yet
        }
    }
}
