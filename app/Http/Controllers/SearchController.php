<?php

namespace App\Http\Controllers;

use App\Services\UnifiedSearchIndex;
use App\Support\GuideExtras;
use App\Support\GuideLinks;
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
            // a town row answers a search for the town, not one for its province
            if (($item['type'] ?? '') === 'town' && $pos >= (int) mb_strpos((string) $item['label'], ',')) {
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
            // a town covered in its province guide comes after the pages of its own
            if (($item['type'] ?? '') === 'town') $score -= 1000;
            $scored[] = ['s' => $score, 'i' => $item];
        }
        if (!$scored) $scored = $this->closeMatches($index, $q);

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

        return response()->json(['results' => $results] + ($results ? [] : ['help' => $this->noMatch($q)]));
    }

    /**
     * For a search with no direct match: the words in any order, a word that is only begun, and small typing
     * mistakes ("davai" finds Davao). Every word has to fit, so a name we do not have finds nothing.
     */
    private function closeMatches(array $index, string $q): array
    {
        $words = array_diff(explode(' ', GuideLinks::norm($q)), ['', 'in', 'of', 'the', 'at', 'to', 'and', 'sa', 'ng']);
        $words = array_slice(array_values($words), 0, 6);
        if (!$words) return [];

        $hays = []; $vocab = [];
        foreach ($index as $i => $item) {
            $hays[$i] = array_unique(explode(' ', GuideLinks::norm((string) ($item['haystack'] ?? ''))));
            foreach ($hays[$i] as $w) $vocab[$w] = true;
        }
        // per typed word: the words of the index that fit it, with how far off they are
        $fits = [];
        foreach ($words as $n => $w) {
            $len = strlen($w);
            $max = $len >= 8 ? 2 : 1;
            foreach (array_keys($vocab) as $v) {
                $v = (string) $v;
                if ($v === '') continue;
                if (str_starts_with($v, $w)) { $fits[$n][$v] = 0; continue; }
                if ($len < 4 || $v[0] !== $w[0]) continue;
                if (abs(strlen($v) - $len) <= $max && ($d = levenshtein($v, $w)) <= $max) $fits[$n][$v] = $d;
                elseif ($len >= 5 && strlen($v) > $len && levenshtein(substr($v, 0, $len), $w) <= 1) $fits[$n][$v] = 2;
            }
            if (empty($fits[$n])) return [];
        }
        $out = [];
        foreach ($hays as $i => $hay) {
            $off = 0;
            foreach ($fits as $fit) {
                $best = null;
                foreach ($hay as $v) if (isset($fit[$v]) && ($best === null || $fit[$v] < $best)) $best = $fit[$v];
                if ($best === null) continue 2;
                $off += $best;
            }
            $out[] = ['s' => 1000 - 300 * $off + min((int) ($index[$i]['volume'] ?? 0), 200000) / 2000, 'i' => $index[$i]];
        }
        // the town rows only when no page fits
        return array_values(array_filter($out, fn ($r) => ($r['i']['type'] ?? '') !== 'town')) ?: $out;
    }

    /** A friendly line and a few guides for a search that found nothing (database/data/search_places.php). */
    private function noMatch(string $q): array
    {
        $norm = GuideLinks::norm($q);
        foreach ((require database_path('data/search_places.php'))['no_match'] as $n) {
            if (!preg_match($n['match'], $norm)) continue;
            return ['text' => $n['text'], 'links' => array_map(fn ($l) => ['label' => $l['label'], 'url' => url('/' . $l['slug'])], GuideExtras::live($n['links']))];
        }
        return ['text' => '', 'links' => []];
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
