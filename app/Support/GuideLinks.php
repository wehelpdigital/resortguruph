<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Finds the researched destination guides ("Tourist Spots in Lazi, Siquijor" town pages and
 * "Tourist Spots in Siquijor" province pages) for a blog post or a fiesta, so those pages can link
 * to the guides of the place they are about. A town guide is only matched together with its
 * province (or by an exact tag when the town name exists in one province only), so "San Juan"
 * never links to the wrong San Juan.
 */
class GuideLinks
{
    // famous places that are not town names: the town (or province) whose guide covers them
    private const ALIASES = [
        'boracay' => ['town' => 'Malay', 'prov' => 'Aklan'],
        'mactan' => ['town' => 'Lapu-Lapu City', 'prov' => 'Cebu'],
        'hundred islands' => ['town' => 'Alaminos City', 'prov' => 'Pangasinan'],
        'chocolate hills' => ['town' => 'Carmen', 'prov' => 'Bohol'],
        'siargao' => ['prov' => 'Surigao del Norte'],
    ];
    private const DIRECTIONS = ['northern', 'southern', 'eastern', 'western', 'north', 'south', 'east', 'west'];

    /** The guides as [towns => [[town, prov, url, label]], provinces => [norm prov => [prov, url, label]]], cached. */
    public static function index(): array
    {
        return Cache::remember('rg.guide_links.v1', 3600, function () {
            $towns = []; $provs = [];
            $rows = DB::table('rg_seo_pages as p')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')
                ->where('k.notes', 'town-research')->where('p.is_published', 1)
                ->get(['p.slug', 'p.h1']);
            foreach ($rows as $r) {
                if (preg_match('~^Tourist Spots in (.+), (.+)$~', (string) $r->h1, $m)) {
                    $towns[] = ['town' => $m[1], 'prov' => $m[2], 'url' => '/' . $r->slug, 'label' => (string) $r->h1];
                } elseif (preg_match('~^Tourist Spots in (.+)$~', (string) $r->h1, $m)) {
                    $provs[self::norm($m[1])] = ['prov' => $m[1], 'url' => '/' . $r->slug, 'label' => (string) $r->h1];
                }
            }
            return ['towns' => $towns, 'provinces' => $provs];
        });
    }

    public static function norm(string $s): string
    {
        $s = mb_strtolower(html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $s = strtr($s, ['ñ' => 'n', 'é' => 'e', 'á' => 'a', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);
        $s = preg_replace(['~\bsta\.\s*~', '~\bsto\.\s*~', '~\bmt\.\s*~'], ['santa ', 'santo ', 'mount '], $s);
        $s = preg_replace('~[^a-z0-9]+~', ' ', $s);
        return trim(preg_replace('~\s+~', ' ', $s));
    }

    /** The town name without "City" / "City of", for matching: "Baguio City" -> "baguio". */
    private static function townKey(string $town): string
    {
        $t = self::norm(preg_replace('~\(.*?\)~', '', $town));
        $t = preg_replace(['~^city of ~', '~ city$~'], '', $t);
        return trim($t);
    }

    /**
     * Where each place name occurs in the text, as [name => [[start, end], ...]], leaving out an
     * occurrence that is part of a longer place name ("cebu" inside "cebu city", "cagayan" inside
     * "cagayan de oro") or of a directional province ("samar" inside "northern samar").
     */
    private static function occurrences(string $hay, array $names): array
    {
        $spans = [];
        foreach (array_unique(array_filter($names)) as $n) {
            if (!preg_match_all('~(?<![a-z0-9])' . preg_quote($n, '~') . '(?![a-z0-9])~', $hay, $m, PREG_OFFSET_CAPTURE)) continue;
            foreach ($m[0] as [, $pos]) {
                $prevWord = preg_match('~([a-z]+)\s*$~', substr($hay, max(0, $pos - 12), min(12, $pos)), $w) ? $w[1] : '';
                if (in_array($prevWord, self::DIRECTIONS, true)) continue;
                $spans[$n][] = [$pos, $pos + strlen($n)];
            }
        }
        $all = [];
        foreach ($spans as $n => $list) foreach ($list as $s) $all[] = $s;
        foreach ($spans as $n => $list) {
            $spans[$n] = array_values(array_filter($list, function ($s) use ($all) {
                foreach ($all as $o) if ($o[0] <= $s[0] && $o[1] >= $s[1] && ($o[1] - $o[0]) > ($s[1] - $s[0])) return false;
                return true;
            }));
            if (!$spans[$n]) unset($spans[$n]);
        }
        return $spans;
    }

    /**
     * Guides for a text about places (a blog post): town guides first, in the order the text names
     * them, then province guides. Returns [['url' => ..., 'label' => ...], ...].
     */
    public static function forText(string $title, string $tags, string $extra = '', int $max = 4): array
    {
        $idx = self::index();
        $tagList = array_values(array_filter(array_map(fn ($t) => self::norm($t), preg_split('~[,;]~', $tags))));
        $hay = ' ' . self::norm($title . ' | ' . str_replace([',', ';'], ' | ', $tags) . ' | ' . $extra) . ' ';
        // a town is matched by its full name ("cebu city") and, unless that short form is also a
        // province ("Cebu", "Quezon", "Batangas"), by its name without "City" ("baguio")
        $keysOf = function (array $t) use ($idx) {
            $full = self::norm(preg_replace('~\(.*?\)~', '', $t['town']));
            $short = self::townKey($t['town']);
            return array_values(array_unique(array_filter([$full, isset($idx['provinces'][$short]) ? '' : $short])));
        };
        $names = array_keys($idx['provinces']);
        foreach ($idx['towns'] as $t) $names = array_merge($names, $keysOf($t), [self::norm($t['prov'])]);
        $names = array_merge($names, array_keys(self::ALIASES));
        $occ = self::occurrences($hay, $names);
        $provHit = [];
        foreach ($idx['provinces'] as $np => $p) if (isset($occ[$np])) $provHit[$np] = true;
        $townsByKey = [];
        foreach ($idx['towns'] as $t) foreach ($keysOf($t) as $k) $townsByKey[$k][] = $t;
        $found = [];
        foreach ($idx['towns'] as $t) {
            $hit = null;
            foreach ($keysOf($t) as $k) if (isset($occ[$k])) { $hit = $k; break; }
            if ($hit === null) continue;
            $np = self::norm($t['prov']);
            $provNamed = isset($occ[$np]);
            $uniqueTag = count($townsByKey[$hit]) === 1 && in_array($hit, $tagList, true);
            if (!$provNamed && !$uniqueTag) continue;
            $found[$t['url']] = ['url' => $t['url'], 'label' => $t['label'], 'pos' => $occ[$hit][0][0]];
            if (isset($idx['provinces'][$np])) $provHit[$np] = true;
        }
        foreach (self::ALIASES as $alias => $to) {
            if (!isset($occ[$alias])) continue;
            if (!empty($to['town'])) {
                foreach ($idx['towns'] as $t) if ($t['town'] === $to['town'] && $t['prov'] === $to['prov'] && !isset($found[$t['url']])) $found[$t['url']] = ['url' => $t['url'], 'label' => $t['label'], 'pos' => $occ[$alias][0][0]];
            }
            if (isset($idx['provinces'][self::norm($to['prov'])])) $provHit[self::norm($to['prov'])] = true;
        }
        uasort($found, fn ($a, $b) => $a['pos'] <=> $b['pos']);
        $out = array_values(array_map(fn ($f) => ['url' => $f['url'], 'label' => $f['label']], $found));
        // province guides in the order the text names them (a town's province: where the town is named)
        $provPos = [];
        foreach (array_keys(array_filter($provHit)) as $np) $provPos[$np] = $occ[$np][0][0] ?? PHP_INT_MAX;
        asort($provPos);
        foreach (array_keys($provPos) as $np) {
            if (isset($idx['provinces'][$np])) $out[] = ['url' => $idx['provinces'][$np]['url'], 'label' => $idx['provinces'][$np]['label']];
        }
        return array_slice(array_values(array_unique($out, SORT_REGULAR)), 0, $max);
    }

    /** Guides for one place (a fiesta): the town guide, then the province guide. */
    public static function forPlace(?string $town, ?string $prov): array
    {
        $idx = self::index();
        $out = [];
        $np = self::norm((string) $prov);
        $key = self::townKey((string) $town);
        if ($key !== '') {
            foreach ($idx['towns'] as $t) {
                if (self::townKey($t['town']) === $key && ($np === '' || self::norm($t['prov']) === $np)) { $out[] = ['url' => $t['url'], 'label' => $t['label']]; break; }
            }
        }
        if ($np !== '' && isset($idx['provinces'][$np])) $out[] = ['url' => $idx['provinces'][$np]['url'], 'label' => $idx['provinces'][$np]['label']];
        return $out;
    }
}
