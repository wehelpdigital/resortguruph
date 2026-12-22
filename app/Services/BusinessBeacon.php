<?php

namespace App\Services;

use App\Models\RgBusiness;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Reads one batch from public/js/rg-bz.js (POST /bz/b) into rg_business_stats.
 *
 * Body: {"v": 1, "pv": "<page view id>", "e": [{"t": "i"|"c", "b": <business id>, "s": "keyword"|"trip"|"business",
 * "p": "page:<id>" | "prov:<Province>" | "", "c": "open"|"call"|"website"|"facebook"|"directions"|"email"}]}
 *
 * - "i" is an impression (a card at least half on screen for a second), "c" a click: on a card (counted as a
 *   click), or on a contact button of the business page (surface business, counted by kind).
 * - Each event counts once per page view (the pv id), also when the browser sends the batch twice.
 * - Only published businesses count, keyword events only on a guide the business is placed on, trip events
 *   only in a province where it is offered. Anything else in the batch is dropped without an error.
 */
class BusinessBeacon
{
    public const MAX_EVENTS = 60;

    /** @return int how many counts were added */
    public function record(array $data): int
    {
        $pv = (string) ($data['pv'] ?? '');
        if (!preg_match('~^[A-Za-z0-9]{8,32}$~', $pv)) return 0;
        $events = $data['e'] ?? null;
        if (!is_array($events) || !$events) return 0;

        $clean = [];
        foreach (array_slice(array_values($events), 0, self::MAX_EVENTS) as $e) {
            if (!is_array($e)) continue;
            $t = $e['t'] ?? null;
            $b = filter_var($e['b'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $s = (string) ($e['s'] ?? '');
            $p = (string) ($e['p'] ?? '');
            $c = (string) ($e['c'] ?? '');
            if (!in_array($t, ['i', 'c'], true) || !$b) continue;
            if ($s === 'keyword') {
                if (!preg_match('~^page:(\d{1,10})$~', $p)) continue;
                $counter = $t === 'i' ? 'impressions' : 'clicks';
            } elseif ($s === 'trip') {
                if (!preg_match('~^prov:[\pL .\'()\-]{2,60}$~u', $p)) continue;
                $counter = $t === 'i' ? 'impressions' : 'clicks';
            } elseif ($s === 'business') {
                // the business page: its view is counted by the server, the beacon only brings the contact taps
                if ($t !== 'c' || !isset(BusinessStats::CONTACTS[$c])) continue;
                $p = '';
                $counter = BusinessStats::CONTACTS[$c];
            } else {
                continue;
            }
            $clean[$t . '|' . $b . '|' . $s . '|' . $p . '|' . ($s === 'business' ? $c : '')] = [(int) $b, $s, $p, $counter];
        }
        if (!$clean) return 0;

        // once per page view: what this page view already sent is remembered for two hours
        $memoKey = 'bzb:' . $pv;
        $memo = (array) Cache::get($memoKey, []);
        $clean = array_diff_key($clean, $memo);
        if (!$clean) return 0;

        $ids = array_values(array_unique(array_column($clean, 0)));
        $live = RgBusiness::published()->whereIn('id', $ids)->pluck('id')->flip();
        $pagePlaced = $tripPlaced = [];
        $pages = []; $provs = [];
        foreach ($clean as [$b, $s, $p]) {
            if ($s === 'keyword') $pages[(int) substr($p, 5)] = true;
            if ($s === 'trip') $provs[substr($p, 5)] = true;
        }
        if ($pages) {
            foreach (DB::table('rg_business_placements')->where('target_type', 'page')->where('status', 'active')
                ->whereIn('business_id', $ids)->whereIn('page_id', array_keys($pages))->get(['business_id', 'page_id']) as $r) {
                $pagePlaced[$r->business_id . '|' . $r->page_id] = true;
            }
        }
        if ($provs) {
            foreach (DB::table('rg_business_placements')->where('target_type', 'trip')->where('status', 'active')
                ->whereIn('business_id', $ids)->whereIn('province', array_keys($provs))->distinct()->get(['business_id', 'province']) as $r) {
                $tripPlaced[$r->business_id . '|' . $r->province] = true;
            }
        }

        $rows = [];
        foreach ($clean as $k => [$b, $s, $p, $counter]) {
            if (!isset($live[$b])) continue;
            if ($s === 'keyword' && !isset($pagePlaced[$b . '|' . (int) substr($p, 5)])) continue;
            if ($s === 'trip' && !isset($tripPlaced[$b . '|' . substr($p, 5)])) continue;
            $rows[] = [$b, $s, $p, [$counter => 1]];
            $memo[$k] = 1;
        }
        if (!$rows) return 0;
        Cache::put($memoKey, $memo, now()->addHours(2));
        BusinessStats::add($rows);
        return count($rows);
    }
}
