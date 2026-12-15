<?php

namespace App\Services;

use App\Models\RgResort;
use App\Models\RgTrip;
use App\Models\RgTripItem;
use App\Support\GuideHtml;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * The trip builder's brains: which places to recommend for a province, a trip length, a pace and the
 * traveler's interests, and how places fit into days given rough travel times (TravelGeo).
 *
 * Days are planned from where the traveler sleeps: each day starts at the night's base, visits
 * nearby places in an efficient order, and returns, unless the last stop is far, in which case the
 * traveler stays the night near it and the next day starts there. A day holds as much sightseeing
 * plus travel as the pace allows; what does not fit in the trip's days is reported, not squeezed in.
 */
class TripRecommender
{
    /** Minutes of sightseeing plus travel one day can hold, by pace. */
    public const DAY_BUDGET = ['relaxed' => 420, 'balanced' => 540, 'packed' => 660];
    /** Most stops a day, by pace. */
    public const DAY_STOPS = ['relaxed' => 3, 'balanced' => 4, 'packed' => 5];
    /** Farther than this from the night's base (minutes): stay over near the last stop. */
    public const MAX_RETURN = 150;

    public const REGIONS = [
        'north-luzon' => 'North Luzon', 'metro-manila' => 'Near Manila', 'batangas' => 'Near Manila', 'cavite' => 'Near Manila',
        'laguna' => 'Near Manila', 'quezon' => 'Near Manila', 'rizal' => 'Near Manila', 'pampanga' => 'Near Manila', 'bulacan' => 'Near Manila',
        'bicol' => 'Bicol', 'palawan' => 'Palawan and Mindoro', 'visayas' => 'Visayas', 'mindanao' => 'Mindanao',
    ];

    public function __construct(private TravelGeo $geo)
    {
    }

    // ------------------------------------------------------------------ destinations and places

    /** Provinces with enough photographed places to plan a trip around, biggest first. */
    public function destinations(): array
    {
        return Cache::remember('trip_destinations_v2', 600, function () {
            $count = []; $towns = []; $photo = [];
            $rows = DB::table('rg_tourist_spots as s')->join('rg_media as m', 'm.id', '=', 's.media_id')->where('s.status', 'published')
                ->orderByRaw('s.featured_order is null')->orderBy('s.featured_order')->orderBy('s.id')->get(['s.slug', 'm.path']);
            foreach ($rows as $r) {
                $sp = $this->geo->spot($r->slug);
                if (!$sp || empty($sp['ll'])) continue;
                $p = $sp['p'];
                $count[$p] = ($count[$p] ?? 0) + 1;
                if (!empty($sp['k'])) $towns[$p][$sp['k']] = true;
                $src = '/storage/' . ltrim((string) $r->path, '/');
                if (!isset($photo[$p]) && GuideHtml::usable($src)) $photo[$p] = $src;
            }
            $out = [];
            foreach ($count as $p => $n) {
                if ($n < 4 || !isset($photo[$p])) continue;
                $page = DB::table('rg_seo_pages')->where('slug', 'tourist-spots-in-' . Str::slug($p))->where('is_published', 1)->first(['slug', 'og_image_path']);
                $cover = $page && $page->og_image_path ? '/storage/' . ltrim((string) $page->og_image_path, '/') : '';
                $out[] = [
                    'p' => $p, 'n' => $n, 'towns' => count($towns[$p] ?? []),
                    'cover' => $cover !== '' && GuideHtml::usable($cover) ? $cover : $photo[$p],
                    'region' => self::REGIONS[$this->geo->province($p)['cl'] ?? 'mindanao'] ?? 'Mindanao',
                    'guide' => $page ? '/' . $page->slug : null,
                    // the province's position, for the rough time from where the traveler sets off
                    'll' => $this->geo->province($p)['ll'] ?? null, 'i' => $this->geo->province($p)['i'] ?? 'luzon',
                ];
            }
            usort($out, fn ($a, $b) => $b['n'] <=> $a['n']);
            return $out;
        });
    }

    /**
     * Everything worth adding in a province: photographed places, local food with a checked photo,
     * food stops (where to buy or eat a local dish), festivals and listed stays, each with a position
     * and a usual visit length.
     */
    public function candidates(string $prov): array
    {
        return Cache::remember('trip_cands_v8_' . md5($prov), 600, fn () => $this->buildCandidates($prov));
    }

    private function buildCandidates(string $prov): array
    {
        $out = []; $seen = []; $byTown = []; $seenImg = []; $seenLl = [];
        $rows = DB::table('rg_tourist_spots as s')->join('rg_media as m', 'm.id', '=', 's.media_id')
            ->leftJoin('rg_seo_pages as p', 'p.keyword_id', '=', 's.keyword_id')->leftJoin('rg_keywords as k', 'k.id', '=', 's.keyword_id')
            ->where('s.status', 'published')
            ->orderByRaw("CASE WHEN k.notes = 'town-research' THEN 0 ELSE 1 END")->orderByRaw('s.featured_order is null')->orderBy('s.featured_order')->orderBy('s.id')
            ->get(['s.id', 's.slug', 's.name', 's.location', 's.description', 's.featured_order', 'm.path', 'p.slug as page', 'p.is_published', 'k.notes']);
        // the older spot library holds the well-known sights: a town-guide spot it also lists is a famous one
        $known = [];
        foreach (DB::table('rg_tourist_spots as s')->leftJoin('rg_keywords as k', 'k.id', '=', 's.keyword_id')
            ->where(fn ($q) => $q->whereNull('k.notes')->orWhere('k.notes', '!=', 'town-research'))->pluck('s.name') as $name) {
            $known[self::canon((string) $name)] = true;
        }
        foreach ($rows as $s) {
            $g = $this->geo->spot($s->slug);
            if (!$g || $g['p'] !== $prov || empty($g['ll'])) continue;
            $name = (string) ($g['n'] ?? $s->name); // a day trip from another town's page keeps its own name, without the "(20 min away)"
            if (preg_match('~\bfestival\b~i', $name)) continue; // festivals come from the festival guide, with their dates
            // the same place in the older library and in a town guide shows once (the town guide's)
            $nk = self::canon($name);
            if (isset($seen[$nk]) && ($s->notes !== 'town-research' || $seen[$nk] === ($g['k'] ?? ''))) continue;
            // one place listed by two neighbouring towns (Masungi Georeserve from Tanay and from Baras); a common
            // name ("Rizal Monument", "San Isidro Parish Church") in another town is another place
            if (isset($seen[$nk], $seenLl[$nk]) && !preg_match(self::COMMON_NAME, $nk) && TravelGeo::km($seenLl[$nk], $g['ll']) < 30) {
                self::$dropped[] = $name . ' @ ' . ($g['town'] ?? '') . ' (listed by another town)';
                continue;
            }
            // "Hidden Beach and Secret Lagoon (Tour C)" when "Hidden Beach" is already in: one card
            foreach (array_keys($seen) as $sk) {
                $sk = (string) $sk;
                if (mb_strlen($sk) >= 8 && mb_strlen($nk) >= 8 && $sk !== $nk && (str_contains(' ' . $nk . ' ', ' ' . $sk . ' ') || str_contains(' ' . $sk . ' ', ' ' . $nk . ' '))) continue 2;
            }
            $src = '/storage/' . ltrim((string) $s->path, '/');
            if (!GuideHtml::usable($src)) continue;
            // one card per photo: the same picture under a second name is the same place (Apo Island from
            // Dauin and from Zamboanguita) or a photo that belongs to the first one
            if (isset($seenImg[$src])) { self::$dropped[] = $name . ' @ ' . ($g['town'] ?? '') . ' (same photo)'; continue; }
            $type = $g['t'] ?? 'other';
            // the same place under another name in that town ("Cathedral of San John the Evangelist" and
            // "Santuario de San Juan Evangelista", "Tondaligan Beach Park" and "Bonuan Blue Beach (Tondaligan)")
            $tk = (string) ($g['k'] ?? '');
            $sig = self::sig($name, (string) ($g['town'] ?? ''), $prov);
            if ($tk !== '' && self::sameAs($sig, $type, $byTown[$tk] ?? [])) { self::$dropped[] = $name . ' @ ' . ($g['town'] ?? ''); continue; }
            $seen[$nk] = $g['k'] ?? '';
            $seenLl[$nk] = $g['ll'];
            if ($tk !== '') $byTown[$tk][] = ['sig' => $sig, 'type' => $type];
            $seenImg[$src] = true;
            $out[] = [
                'key' => 's' . $s->id, 'kind' => 'place', 'title' => $name, 'place' => $g['town'] ?? (string) $s->location, 'province' => $prov,
                'type' => $type, 'visit' => TravelGeo::visit($type), 'tags' => TravelGeo::interestsOf($type), 'll' => $g['ll'], 'i' => $g['i'],
                'town' => $g['k'] ?? null, 'image' => $src, 'url' => ($s->page && $s->is_published) ? '/' . $s->page : null,
                'blurb' => Str::limit(trim(strip_tags((string) $s->description)), 150), 'guide' => !empty($g['g']), 'featured' => $s->featured_order !== null || self::listed($nk, $known),
                'source_type' => 'spot', 'source_id' => (int) $s->id,
            ];
        }

        $this->addHistoryStops($prov, $out, $seenImg);

        $seenDish = [];
        foreach ($this->geo->foods($prov) as $f) {
            // one card per dish in a province (the same dish from two towns would share a key)
            $dk = GuideHtml::nameKey($f['n']);
            if ($dk === '' || isset($seenDish[$dk])) continue;
            $seenDish[$dk] = true;
            $t = $this->geo->town($prov, $f['town']);
            $photo = GuideHtml::subjectPhoto('food', $f['n'], $f['town']);
            $photo = ($photo !== '' && GuideHtml::usable($photo)) ? $photo : '';
            // the planner shows a picture of every dish: a checked photo of the dish itself when the local one is missing
            if ($photo === '') {
                $dish = GuideHtml::subjectPhoto('dish', $f['n']);
                $photo = ($dish !== '' && GuideHtml::usable($dish)) ? $dish : '';
            }
            // where to buy or eat it: a stop of its own on a food trip (only with a photo, like every card)
            if ($t && $photo !== '' && trim((string) ($f['w'] ?? '')) !== '') {
                $out[] = [
                    'key' => 'g' . substr(md5($prov . '|' . $f['n']), 0, 10), 'kind' => 'eat', 'title' => $f['n'], 'place' => $t['n'], 'province' => $prov,
                    'type' => 'food', 'visit' => TravelGeo::visit('food'), 'tags' => ['food'], 'll' => $t['ll'], 'i' => $t['i'], 'town' => $t['k'],
                    'image' => $photo ?: null, 'url' => null, 'blurb' => Str::limit($f['d'], 150), 'where' => trim((string) $f['w']), 'guide' => false, 'featured' => false,
                    'source_type' => 'custom', 'source_id' => null,
                ];
            }
            if ($photo === '' || !$t) continue;
            $out[] = [
                'key' => 'f' . substr(md5($prov . '|' . $f['n']), 0, 10), 'kind' => 'food', 'title' => $f['n'], 'place' => $t['n'], 'province' => $prov,
                'type' => 'food', 'visit' => TravelGeo::visit('food'), 'tags' => ['food'], 'll' => $t['ll'], 'i' => $t['i'], 'town' => $t['k'],
                'image' => $photo, 'url' => null, 'blurb' => Str::limit($f['d'], 150), 'where' => $f['w'], 'guide' => false, 'featured' => false,
                'source_type' => 'custom', 'source_id' => null,
            ];
        }

        if (Schema::hasTable('rg_fiestas')) {
            foreach (DB::table('rg_fiestas')->where('is_published', 1)->where('province', $prov)->get() as $f) {
                $t = $this->geo->findTown($f->city_or_town, $prov);
                $cover = $f->cover_image_path ? '/storage/' . ltrim((string) $f->cover_image_path, '/') : '';
                if (!$t || $cover === '' || !GuideHtml::usable($cover)) continue;
                $out[] = [
                    'key' => 'e' . $f->id, 'kind' => 'festival', 'title' => (string) $f->name, 'place' => $t['n'], 'province' => $prov,
                    'type' => 'festival', 'visit' => TravelGeo::visit('festival'), 'tags' => ['culture'], 'll' => $t['ll'], 'i' => $t['i'], 'town' => $t['k'],
                    'image' => $cover, 'url' => route('fiestas.show', $f->slug), 'blurb' => Str::limit((string) $f->summary, 150),
                    'month' => (int) $f->month, 'when' => (string) ($f->date_label ?: ''), 'guide' => false, 'featured' => false,
                    'source_type' => 'fiesta', 'source_id' => (int) $f->id,
                ];
            }
        }

        foreach (RgResort::real()->where('status', 'published')->where('province', $prov)->limit(12)->get() as $r) {
            $t = $this->geo->findTown($r->city, $prov);
            $ll = ($r->lat && $r->lng) ? [(float) $r->lat, (float) $r->lng] : ($t['ll'] ?? null);
            if (!$ll || !$r->hero_path) continue; // every card in the planner has a picture
            $out[] = [
                'key' => 'r' . $r->id, 'kind' => 'stay', 'title' => (string) $r->name, 'place' => $t['n'] ?? (string) $r->city, 'province' => $prov,
                'type' => 'stay', 'visit' => 0, 'tags' => [], 'll' => $ll, 'i' => $t['i'] ?? ($this->geo->province($prov)['i'] ?? 'luzon'), 'town' => $t['k'] ?? null,
                'image' => $r->hero_path ? '/storage/' . ltrim((string) $r->hero_path, '/') : null, 'url' => route('resort.show', $r->slug),
                'blurb' => Str::limit((string) $r->tagline, 150), 'guide' => false, 'featured' => false, 'source_type' => 'resort', 'source_id' => (int) $r->id,
            ];
        }
        // the photo credit for each card (Creative Commons photos are shown with their author and licence)
        $paths = array_values(array_unique(array_filter(array_map(fn ($c) => isset($c['image']) ? ltrim(preg_replace('~^/storage/~', '', (string) $c['image']), '/') : null, $out))));
        $credits = [];
        foreach (array_chunk($paths, 500) as $chunk) {
            foreach (DB::table('rg_media')->whereIn('path', $chunk)->whereNotNull('credit')->get(['path', 'credit']) as $m) $credits[$m->path] = (string) $m->credit;
        }
        foreach ($out as &$c) {
            $p = isset($c['image']) ? ltrim(preg_replace('~^/storage/~', '', (string) $c['image']), '/') : '';
            $c['credit'] = $credits[$p] ?? null;
        }
        unset($c);
        return $out;
    }

    /** The card key of a Trace History stop (also used to leave out stops a trip already has). */
    public static function historyKey(string $prov, string $name, ?string $townKey): string
    {
        return 'h' . substr(md5($prov . '|' . self::canon($name) . '|' . (string) $townKey), 0, 10);
    }

    /**
     * The places of the Trace History trails in this province (App\Services\HistoryTrails). A stop that
     * is already a spot card (the same photo, or a name of the same place within 3 km) puts its trail on
     * that card; the others become heritage cards of their own, with the stop's checked photo, linking
     * to the stop on its trail page. A place on two trails is one card with both.
     */
    private function addHistoryStops(string $prov, array &$out, array &$seenImg): void
    {
        $loc = app(PlaceLocator::class);
        $made = [];
        foreach (HistoryTrails::pages() as $tp) {
            foreach (array_values($tp['stops']) as $si => $st) {
                if (!isset($st['lat'], $st['lng']) || ($loc->province((string) ($st['province'] ?? '')) ?? '') !== $prov) continue;
                $name = trim((string) ($st['name'] ?? ''));
                if ($name === '') continue;
                $ll = [(float) $st['lat'], (float) $st['lng']];
                $trail = ['t' => (string) ($tp['card_title'] ?? $tp['h1']), 'u' => HistoryTrails::url($tp['slug']) . '#stop-' . ($si + 1), 'd' => (string) ($st['date'] ?? '')];
                $photo = (string) ($st['photo'] ?? '');
                $hit = null;
                foreach ($out as $i => $c) {
                    if ($c['kind'] !== 'place') continue;
                    // a one-word name ("Rizal") must be the same spot; a longer one may be a few streets off; the
                    // same photo counts only with a matching name (a river cruise card can carry the church photo)
                    $km = TravelGeo::km($c['ll'], $ll);
                    $words = $km < 3 ? self::sameName($c['title'], $name) : 0;
                    if ($words >= 2 || ($words === 1 && ($km < .8 || ($photo !== '' && $c['image'] === $photo)))) { $hit = $i; break; }
                }
                $t = $this->geo->findTown((string) ($st['town'] ?? ''), $prov);
                $key = self::historyKey($prov, $name, $t['k'] ?? null);
                $hit ??= $made[$key] ?? null;
                if ($hit !== null) {
                    $have = array_column($out[$hit]['trails'] ?? [], 't');
                    if (!in_array($trail['t'], $have, true)) $out[$hit]['trails'][] = $trail;
                    continue;
                }
                // every card in the planner has a picture: a stop without a checked photo is left out
                if ($photo === '' || !GuideHtml::usable($photo) || isset($seenImg[$photo])) continue;
                $type = self::historyType($name);
                $text = trim((string) ($st['title'] ?? ''));
                $text = ($text !== '' ? rtrim($text, '.') . '. ' : '') . trim(strip_tags((string) ($st['today'] ?? '')));
                $made[$key] = count($out);
                $seenImg[$photo] = true;
                $out[] = [
                    'key' => $key, 'kind' => 'place', 'title' => $name, 'place' => $t['n'] ?? (string) ($st['town'] ?? ''), 'province' => $prov,
                    'type' => $type, 'visit' => TravelGeo::visit($type), 'tags' => TravelGeo::interestsOf($type), 'll' => $ll,
                    'i' => $t['i'] ?? ($this->geo->province($prov)['i'] ?? 'luzon'), 'town' => $t['k'] ?? null, 'image' => $photo, 'url' => $trail['u'],
                    'blurb' => Str::limit($text, 150), 'guide' => false, 'featured' => true, 'source_type' => 'history', 'source_id' => null,
                    'trails' => [$trail],
                ];
            }
        }
    }

    /** What kind of place a history stop is, from its name. */
    public static function historyType(string $name): string
    {
        if (preg_match('~\b(church|cathedral|basilica|parish|chapel|convent|mosque)\b~i', $name)) return 'church';
        if (preg_match('~\b(museum|museo)\b~i', $name)) return 'museum';
        if (preg_match('~\b(lighthouse|faro)\b~i', $name)) return 'landmark';
        return 'heritage';
    }

    /**
     * Two names of one place: one's distinctive words inside the other's ("Fort Santiago" in "Fort
     * Santiago, Intramuros"). Returns how many words the shorter name has (0 when they differ).
     */
    private static function sameName(string $a, string $b): int
    {
        $wa = array_values(array_unique(array_diff(explode(' ', self::canon($a)), self::SIG_SKIP, ['', 'ni', 'nina', 'ng', 'marker', 'site', 'ruins'])));
        $wb = array_values(array_unique(array_diff(explode(' ', self::canon($b)), self::SIG_SKIP, ['', 'ni', 'nina', 'ng', 'marker', 'site', 'ruins'])));
        if (!$wa || !$wb) return 0;
        return (!array_diff($wa, $wb) || !array_diff($wb, $wa)) ? min(count($wa), count($wb)) : 0;
    }

    /** Names left out as the same place as one already kept (for checking the dedupe). */
    public static array $dropped = [];

    /** Names many towns have, so the same name in another town is another place. */
    private const COMMON_NAME = '~\b(church|parish|cathedral|chapel|shrine|plaza|hall|capitol|market|palengke|monument|school|park|museum|port|pier|wharf|bridge|cemetery|boulevard|baywalk|public|municipal|town|poblacion)\b~';

    /** Words that do not tell two places apart (kept out of a name's signature). */
    private const SIG_SKIP = ['the', 'of', 'and', 'de', 'del', 'dela', 'la', 'las', 'los', 'el', 'ng', 'sa', 'san', 'santa', 'santo', 'sto', 'sta', 'st', 'saint',
        'our', 'lady', 'church', 'parish', 'cathedral', 'metropolitan', 'minor', 'basilica', 'diocesan', 'national', 'shrine', 'santuario', 'chapel', 'museum',
        'museo', 'park', 'plaza', 'town', 'city', 'municipal', 'provincial', 'public', 'old', 'new', 'heritage', 'site', 'area', 'center', 'centre',
        'market', 'palengke', 'beach', 'resort', 'view', 'viewpoint', 'deck', 'spot', 'tourist', 'complex', 'garden', 'gardens', 'philippines', 'its', 'rice', 'terraces', 'terrace', 'surf'];
    /** Spanish and English names of the same saint count as one. */
    private const SIG_SAME = ['juan' => 'john', 'evangelista' => 'evangelist', 'pedro' => 'peter', 'pablo' => 'paul', 'jose' => 'joseph',
        'santiago' => 'james', 'nicolas' => 'nicholas', 'agustin' => 'augustine', 'miguel' => 'michael', 'antonio' => 'anthony',
        'francisco' => 'francis', 'andres' => 'andrew', 'lorenzo' => 'lawrence', 'tomas' => 'thomas', 'vicente' => 'vincent', 'catalina' => 'catherine',
        'guillermo' => 'william', 'bautista' => 'baptist', 'inmaculada' => 'immaculate', 'concepcion' => 'conception'];

    /** The words that set a place apart, brackets included ("Bonuan Blue Beach (Tondaligan)"), town and province left out. */
    private static function sig(string $name, string $town, string $prov): array
    {
        $k = mb_strtolower(html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $k = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $k) ?: $k;
        $drop = array_merge(explode(' ', GuideHtml::nameKey($town)), explode(' ', GuideHtml::nameKey($prov)));
        $out = [];
        foreach (preg_split('~[^a-z0-9]+~', $k, -1, PREG_SPLIT_NO_EMPTY) as $w) {
            $w = self::SIG_SAME[$w] ?? $w;
            if (strlen($w) < 3 || in_array($w, self::SIG_SKIP, true) || in_array($w, $drop, true)) continue;
            $out[$w] = true;
        }
        return array_keys($out);
    }

    /** Is a place with this signature and type already among the town's kept places? */
    private static function sameAs(array $sig, string $type, array $kept): bool
    {
        foreach ($kept as $o) {
            $a = $sig; $b = $o['sig'];
            if ($a && $b) {
                $common = count(array_intersect($a, $b));
                // mostly the same words: the same place (one shared word only counts for the same kind of place)
                if ($common / count(array_unique(array_merge($a, $b))) >= 0.6 && ($common >= 2 || $type === $o['type'])) return true;
                if ($type === $o['type'] && $common === min(count($a), count($b))) return true; // one name inside the other
            } elseif ($type === $o['type'] && $type === 'church') {
                return true; // "Batac Church" next to "Batac Church (Immaculate Conception Parish)"
            }
        }
        return false;
    }

    /** Name key for "is this the same place": no brackets, "St." = "Saint", no possessive s. */
    private static function canon(string $name): string
    {
        $k = GuideHtml::nameKey(preg_replace('~\(.*?\)~', '', $name));
        $k = preg_replace('~\bst\b~u', 'saint', $k);
        $k = preg_replace('~\b(s|the)\b~u', '', (string) $k);
        return trim((string) preg_replace('~\s+~u', ' ', (string) $k));
    }

    /** Is this name (or a longer or shorter form of it) in the set? "chocolate hills complex" ~ "chocolate hills". */
    private static function listed(string $nk, array $set): bool
    {
        if (isset($set[$nk])) return true;
        if (mb_strlen($nk) < 8) return false;
        foreach (array_keys($set) as $k) {
            $k = (string) $k;
            if (mb_strlen($k) >= 8 && (str_contains(' ' . $nk . ' ', ' ' . $k . ' ') || str_contains(' ' . $k . ' ', ' ' . $nk . ' '))) return true;
        }
        return false;
    }

    /** Good towns to stay in: many places nearby, central, a city helps. Best first. */
    public function bases(string $prov, array $cands): array
    {
        $places = array_values(array_filter($cands, fn ($c) => $c['kind'] === 'place'));
        $towns = [];
        foreach ($places as $p) {
            if (empty($p['town'])) continue;
            $towns[$p['town']] = ($towns[$p['town']] ?? 0) + 1;
        }
        $out = [];
        foreach ($towns as $tk => $n) {
            $t = $this->geo->town($prov, $tk);
            if (!$t) continue;
            $sum = 0;
            foreach ($places as $p) $sum += min(240, TravelGeo::leg($t, $p)[0]);
            $avg = $places ? $sum / count($places) : 0;
            $out[] = ['k' => $tk, 'n' => $t['n'], 'count' => $n, 'll' => $t['ll'], 'i' => $t['i'], 'score' => $n * 1.2 + (!empty($t['c']) ? 1.5 : 0) - $avg / 45];
        }
        usort($out, fn ($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($out, 0, 8);
    }

    // ------------------------------------------------------------------ recommendations

    /**
     * Places for a trip, ranked for the traveler, with a ready-made pick that fits the days.
     *
     * @param  string[]  $interests
     * @param  string[]  $exclude  candidate keys already on the trip
     */
    public function recommend(string $prov, ?string $baseKey, int $days, string $pace, array $interests, ?int $month, array $exclude = [], ?int $budget = null): array
    {
        $days = max(1, min(30, $days));
        $pace = isset(self::DAY_BUDGET[$pace]) ? $pace : 'balanced';
        $budget = self::budget($pace, $budget);
        $cands = array_values(array_filter($this->candidates($prov), fn ($c) => !in_array($c['key'], $exclude, true)));
        $bases = $this->bases($prov, $cands);
        $base = null;
        foreach ($bases as $b) if ($b['k'] === $baseKey) $base = $b;
        if (!$base && $baseKey && ($t = $this->geo->town($prov, $baseKey))) $base = ['k' => $t['k'], 'n' => $t['n'], 'll' => $t['ll'], 'i' => $t['i'], 'count' => 0];
        $base ??= $bases[0] ?? null;

        foreach ($cands as &$c) {
            [$m, $mode] = $base ? TravelGeo::leg($base, $c) : [0, 'near'];
            $c['from'] = $m; $c['mode'] = $mode;
            $c['match'] = array_values(array_intersect($c['tags'], $interests));
            $c['score'] = 1 + 2 * min(2, count($c['match'])) + ($c['guide'] ? 0.6 : 0) + ($c['featured'] ? 1.5 : 0)
                - ($mode === 'boat' || $mode === 'flight' ? 1.5 : 0) - $m / 180;
            if ($c['kind'] === 'festival') $c['score'] += ($month && ($c['month'] ?? 0) === $month) ? 2 : -3;
        }
        unset($c);
        usort($cands, fn ($a, $b) => $b['score'] <=> $a['score']);

        // a ready-made pick: the best places that still fit the days at this pace. Interests take turns
        // (heritage, then beaches, then heritage...) so one does not crowd out the other, and no single
        // kind of place (five churches) takes over.
        $places = array_values(array_filter($cands, fn ($c) => $c['kind'] === 'place'));
        $inMonth = array_values(array_filter($cands, fn ($c) => $c['kind'] === 'festival' && $month && ($c['month'] ?? 0) === $month));
        $lanes = [];
        foreach ($interests ?: ['beaches', 'nature', 'heritage'] as $int) {
            // a food trip: places to buy or eat the local food (food stops, markets, farms)
            if ($int === 'food') { $lanes[$int] = array_values(array_filter($cands, fn ($c) => $c['kind'] === 'eat' || ($c['kind'] === 'place' && in_array('food', $c['tags'], true)))); continue; }
            $lanes[$int] = array_values(array_filter($places, fn ($c) => in_array($int, $c['tags'], true)));
            if ($int === 'culture') $lanes[$int] = array_merge($inMonth, $lanes[$int]);
        }
        $lanes['any'] = $places;
        $picked = []; $types = []; $tried = [];
        $cap = $days * self::DAY_STOPS[$pace];
        $typeCap = max(2, $days + 1);
        for ($round = 0, $progress = true; $progress && count($picked) < $cap && $round < 60; $round++) {
            $progress = false;
            foreach ($lanes as $lane => &$queue) {
                if ($lane === 'any' && $interests && $round < 2) continue;
                while ($queue && count($picked) < $cap) {
                    $c = array_shift($queue);
                    if (isset($tried[$c['key']])) continue;
                    $tried[$c['key']] = true;
                    if (($types[$c['type']] ?? 0) >= $typeCap) continue;
                    // across the water only when it is what you came for and the trip is long enough for the crossing
                    if (in_array($c['mode'] ?? '', ['boat', 'flight'], true) && (!$c['match'] || $days < 4)) continue;
                    $try = array_merge($picked, [$c]);
                    if ($this->planDays($try, $base, $days, $pace, $budget)['overflow']) continue;
                    $picked = $try;
                    $types[$c['type']] = ($types[$c['type']] ?? 0) + 1;
                    $progress = true;
                    break;
                }
            }
            unset($queue);
        }
        $pickKeys = array_column($picked, 'key');
        // local food: dishes from the towns on the plan, or close to where you stay
        $onPlan = array_flip(array_filter(array_column($picked, 'town')));
        $eaten = array_flip(array_map(fn ($c) => $c['title'] . '|' . $c['town'], array_filter($picked, fn ($c) => $c['kind'] === 'eat')));
        $foods = array_values(array_filter($cands, fn ($c) => $c['kind'] === 'food' && !isset($eaten[$c['title'] . '|' . $c['town']]) && (isset($onPlan[$c['town']]) || ($c['from'] ?? 999) <= 60)));
        foreach (array_slice($foods, 0, in_array('food', $interests, true) ? min(5, $days + 2) : min(2, $days)) as $f) $pickKeys[] = $f['key'];

        $fit = $this->planDays($this->timed($cands, $pickKeys), $base, $days, $pace, $budget);
        return [
            'province' => $prov, 'base' => $base ? ['k' => $base['k'], 'n' => $base['n']] : null,
            'bases' => array_map(fn ($b) => ['k' => $b['k'], 'n' => $b['n'], 'count' => $b['count'], 'll' => $b['ll'], 'i' => $b['i']], $bases),
            'budget' => $budget, 'max_return' => self::MAX_RETURN,
            'k' => TravelGeo::profile(),
            // where to catch a bus, van, boat or flight, for the commute steps
            'hubs' => $this->geo->hubsFor($prov),
            // real places to stay per town, from OpenStreetMap (name, kind, lat, lng, barangay)
            'stays' => array_map(fn ($l) => array_slice($l, 0, 6), $this->geo->stays($prov)),
            'items' => array_map(fn ($c) => $this->card($c), $cands),
            'picks' => $pickKeys,
            'fit' => $this->fitSummary($fit, $days, $pace, $budget),
        ];
    }

    /** Minutes of sightseeing plus travel a day holds: the traveler's own hours, else the pace's usual day. */
    public static function budget(string $pace, ?int $budget = null): int
    {
        return $budget ? max(180, min(960, $budget)) : (self::DAY_BUDGET[$pace] ?? 540);
    }

    /** Plan check for a chosen set of candidate keys (the builder calls this as the traveler picks). */
    public function fit(string $prov, ?string $baseKey, int $days, string $pace, array $keys, array $visits = [], ?int $budget = null): array
    {
        $pace = isset(self::DAY_BUDGET[$pace]) ? $pace : 'balanced';
        $budget = self::budget($pace, $budget);
        $cands = $this->candidates($prov);
        $base = $this->baseFor($prov, $baseKey, $cands);
        // the traveler's own time at a stop counts instead of the usual time
        $stops = array_map(fn ($c) => isset($visits[$c['key']]) ? ['visit' => max(10, min(720, (int) $visits[$c['key']]))] + $c : $c, $this->timed($cands, $keys, true));
        return $this->fitSummary($this->planDays($stops, $base, max(1, min(30, $days)), $pace, $budget), $days, $pace, $budget);
    }

    /**
     * The chosen candidates that take time on the road and on site (not stays). A dish is eaten along the
     * way, unless the traveler put it on the route as a side trip ($sideTrips): then it is a timed stop.
     */
    private function timed(array $cands, array $keys, bool $sideTrips = false): array
    {
        $skip = $sideTrips ? ['stay'] : ['stay', 'food'];
        return array_values(array_filter($cands, fn ($c) => in_array($c['key'], $keys, true) && !in_array($c['kind'], $skip, true)));
    }

    public function baseFor(string $prov, ?string $baseKey, array $cands): ?array
    {
        if ($baseKey && ($t = $this->geo->town($prov, $baseKey))) return ['k' => $t['k'], 'n' => $t['n'], 'll' => $t['ll'], 'i' => $t['i']];
        return $this->bases($prov, $cands)[0] ?? null;
    }

    private function card(array $c): array
    {
        $from = $c['from'] ?? 0;
        $band = match (true) {
            in_array($c['mode'] ?? '', ['boat', 'flight'], true) => 'water',
            $from <= 35 => 'near', $from <= 80 => 'hour', $from <= 140 => 'two', default => 'far',
        };
        return [
            'key' => $c['key'], 'kind' => $c['kind'], 'title' => $c['title'], 'place' => $c['place'], 'type' => $c['type'],
            'type_label' => $c['kind'] === 'eat' ? 'Food stop' : (TravelGeo::TYPE_LABEL[$c['type']] ?? 'Place'), 'visit' => $c['visit'],
            'visit_label' => $c['kind'] === 'food' ? 'Try it in ' . $c['place'] : ($c['visit'] ? TravelGeo::label($c['visit']) . ' there' : ''),
            'from' => $from, 'from_label' => $c['kind'] === 'food' ? '' : ($from <= 15 ? 'in town' : TravelGeo::label($from) . ($c['mode'] === 'boat' ? ' by boat' : ($c['mode'] === 'flight' ? ' with a flight' : ''))),
            'band' => $band, 'image' => $c['image'], 'url' => $c['url'], 'blurb' => $c['blurb'], 'match' => $c['match'] ?? [], 'tags' => $c['tags'],
            'when' => $c['when'] ?? null, 'month' => $c['month'] ?? null, 'where' => $c['where'] ?? null, 'trails' => $c['trails'] ?? null,
            'll' => $c['ll'], 'i' => $c['i'], 'town' => $c['town'] ?? null, 'score' => round($c['score'] ?? 0, 2), 'credit' => $c['credit'] ?? null,
        ];
    }

    private function fitSummary(array $fit, int $days, string $pace, ?int $budget = null): array
    {
        return [
            'need' => $fit['need'], 'days' => $days, 'budget' => self::budget($pace, $budget), 'overflow' => $fit['overflow'],
            'drive' => $fit['drive'], 'drive_label' => TravelGeo::label(max(5, $fit['drive'])),
            'plan' => array_map(fn ($d) => [
                'towns' => $d['towns'], 'stops' => $d['stops'], 'used' => $d['used'], 'drive' => $d['drive'],
                'drive_label' => TravelGeo::label(max(5, $d['drive'])), 'night' => $d['night'], 'moved' => $d['moved'],
            ], $fit['days']),
        ];
    }

    // ------------------------------------------------------------------ planning days

    /**
     * Fit stops into days. Each stop: key, ll, i (island), visit (minutes), town (grouping key), place (name).
     *
     * @return array{days: array, need: int, overflow: string[], drive: int}
     */
    public function planDays(array $stops, ?array $base, int $days, string $pace, ?int $budget = null): array
    {
        $budget ??= self::DAY_BUDGET[$pace] ?? 540;
        $maxStops = self::DAY_STOPS[$pace] ?? 4;
        $stops = array_values(array_filter($stops, fn ($s) => !empty($s['ll'])));
        if (!$stops) return ['days' => [], 'need' => 0, 'overflow' => [], 'drive' => 0];
        $base ??= ['ll' => $stops[0]['ll'], 'i' => $stops[0]['i'] ?? 'luzon', 'n' => $stops[0]['place'] ?? ''];

        // one group per town, the longest visit first so a big stop opens the day there
        $groups = [];
        foreach ($stops as $s) {
            $gk = $s['town'] ?? (round($s['ll'][0], 2) . ',' . round($s['ll'][1], 2));
            $groups[$gk]['stops'][] = $s;
        }
        foreach ($groups as &$g) {
            $g['ll'] = [array_sum(array_map(fn ($s) => $s['ll'][0], $g['stops'])) / count($g['stops']), array_sum(array_map(fn ($s) => $s['ll'][1], $g['stops'])) / count($g['stops'])];
            $g['i'] = $g['stops'][0]['i'] ?? 'luzon';
            $g['n'] = $g['stops'][0]['place'] ?? '';
            usort($g['stops'], fn ($a, $b) => $b['visit'] <=> $a['visit']);
        }
        unset($g);

        $out = []; $night = ['ll' => $base['ll'], 'i' => $base['i'] ?? 'luzon', 'n' => $base['n'] ?? '']; $cur = $night; $day = null;
        $close = function (?array $next = null) use (&$day, &$out, &$cur, &$night, $budget) {
            if (!$day || !$day['stops']) { $day = null; return; }
            [$back] = TravelGeo::leg($cur, $night);
            // far from the night's base, or the drive back would make the day too long: sleep near the last stop
            // or tomorrow carries on near here (the rest of Pagudpud): stay instead of driving back and forth
            $carryOn = $next && $back >= 75 && TravelGeo::leg($cur, $next)[0] + 45 < TravelGeo::leg($night, $next)[0];
            if ($back > self::MAX_RETURN || ($back >= 90 && $day['used'] + $back > $budget) || $carryOn) {
                $night = $cur; $day['night'] = $cur['n']; $day['moved'] = true;
            } else {
                $day['used'] += $back; $day['drive'] += $back; $day['night'] = $night['n']; $day['moved'] = false;
            }
            $out[] = $day; $day = null; $cur = $night;
        };
        foreach ($this->route($night, array_values($groups)) as $g) {
            $queue = $g['stops'];
            $here = ['ll' => $g['ll'], 'i' => $g['i'], 'n' => $g['n']];
            while ($queue) {
                $day ??= ['stops' => [], 'legs' => [], 'used' => 0, 'drive' => 0, 'start' => $night['n'], 'night' => null, 'moved' => false, 'towns' => []];
                [$leg, $mode] = TravelGeo::leg($cur, $here);
                $back = min(TravelGeo::leg($here, $night)[0], self::MAX_RETURN);
                $t = $day['used'] + $leg; $take = [];
                foreach ($queue as $i => $s) {
                    if (count($day['stops']) + count($take) >= $maxStops) break;
                    $add = $s['visit'] + ($take ? 10 : 0);
                    if ($t + $add + $back <= $budget || (!$day['stops'] && !$take)) { $take[] = $i; $t += $add; }
                }
                if (!$take) { $close($here); continue; }
                foreach ($take as $n => $i) {
                    $day['stops'][] = $queue[$i]['key'];
                    $day['legs'][] = $n === 0 ? [$leg, $mode] : [10, 'near'];
                    $day['drive'] += $n === 0 ? $leg : 10;
                }
                $day['used'] = $t;
                if (!in_array($g['n'], $day['towns'], true)) $day['towns'][] = $g['n'];
                $cur = $here;
                $queue = array_values(array_diff_key($queue, array_flip($take)));
                if ($queue) $close($here);
            }
        }
        $close();

        $need = count($out);
        $overflow = [];
        if ($need > $days) {
            foreach (array_slice($out, $days) as $d) array_push($overflow, ...$d['stops']);
            $out = array_slice($out, 0, $days);
        }
        return ['days' => $out, 'need' => $need, 'overflow' => $overflow, 'drive' => array_sum(array_column($out, 'drive'))];
    }

    /** Visit order: nearest town next, then untangled (2-opt) so the route does not cross itself. */
    private function route(array $start, array $groups): array
    {
        $left = $groups; $path = []; $cur = $start;
        while ($left) {
            $best = null; $bd = INF;
            foreach ($left as $i => $g) { $d = TravelGeo::leg($cur, $g)[0]; if ($d < $bd) { $bd = $d; $best = $i; } }
            $path[] = $left[$best]; $cur = $left[$best]; unset($left[$best]);
        }
        $n = count($path);
        $cost = fn ($a, $b) => TravelGeo::leg($a, $b)[0];
        for ($pass = 0, $better = true; $better && $pass < 30; $pass++) {
            $better = false;
            for ($i = 0; $i < $n - 1; $i++) {
                for ($j = $i + 1; $j < $n; $j++) {
                    $a = $i === 0 ? $start : $path[$i - 1]; $b = $path[$i]; $c = $path[$j]; $d = $path[$j + 1] ?? null;
                    $before = $cost($a, $b) + ($d ? $cost($c, $d) : 0);
                    $after = $cost($a, $c) + ($d ? $cost($b, $d) : 0);
                    if ($after + 1 < $before) {
                        $path = array_merge(array_slice($path, 0, $i), array_reverse(array_slice($path, $i, $j - $i + 1)), array_slice($path, $j + 1));
                        $better = true;
                    }
                }
            }
        }
        return $path;
    }

    // ------------------------------------------------------------------ trips

    /** The province a trip is about: its destination, or where most of its places are. */
    public function provinceOf(RgTrip $trip): ?string
    {
        if ($trip->destination) return $trip->destination;
        $p = $trip->items->pluck('province')->filter()->countBy()->sortDesc()->keys()->first();
        return $p && $this->geo->province((string) $p) ? (string) $p : null;
    }

    /**
     * Where each item is and how long a visit takes, keyed by item id.
     *
     * @return array<int, array{ll: array, i: string, town: ?string, place: string, visit: int}>
     */
    public function pointsFor(RgTrip $trip): array
    {
        $prov = $this->provinceOf($trip);
        $items = $trip->relationLoaded('items') ? $trip->items : $trip->items()->get();
        $slugs = DB::table('rg_tourist_spots')->whereIn('id', $items->where('source_type', 'spot')->pluck('source_id')->filter()->all())->pluck('slug', 'id');
        $resorts = RgResort::whereIn('id', $items->where('source_type', 'resort')->pluck('source_id')->filter()->all())->get()->keyBy('id');
        $fiestas = Schema::hasTable('rg_fiestas') ? DB::table('rg_fiestas')->whereIn('id', $items->where('source_type', 'fiesta')->pluck('source_id')->filter()->all())->get()->keyBy('id') : collect();
        $out = [];
        foreach ($items as $it) {
            if ($it->kind === 'note') continue;
            $p = null; $type = $it->kind === 'guide' ? 'guide' : (in_array($it->kind, ['food', 'eat'], true) ? 'food' : ($it->kind === 'festival' ? 'festival' : ($it->kind === 'stay' ? 'stay' : 'other')));
            if ($it->source_type === 'spot' && isset($slugs[$it->source_id]) && ($g = $this->geo->spot($slugs[$it->source_id])) && !empty($g['ll'])) {
                $p = ['ll' => $g['ll'], 'i' => $g['i'], 'town' => $g['k'] ?? null, 'place' => $g['town'] ?? (string) $it->place];
                $type = $g['t'] ?? 'other';
            } elseif ($it->source_type === 'history' && ($hs = HistoryTrails::stopAt((string) $it->url))) {
                $t = $this->geo->findTown((string) ($hs['town'] ?? $it->place), $it->province ?: $prov);
                $p = ['ll' => [(float) $hs['lat'], (float) $hs['lng']], 'i' => $t['i'] ?? 'luzon', 'town' => $t['k'] ?? null, 'place' => $t['n'] ?? (string) $it->place];
                $type = self::historyType((string) $it->title);
            } elseif ($it->source_type === 'resort' && ($r = $resorts[$it->source_id] ?? null) && $r->lat && $r->lng) {
                $t = $this->geo->findTown($r->city, $r->province);
                $p = ['ll' => [(float) $r->lat, (float) $r->lng], 'i' => $t['i'] ?? 'luzon', 'town' => $t['k'] ?? null, 'place' => $t['n'] ?? (string) $r->city];
            } else {
                $town = $it->place;
                $tprov = $it->province ?: $prov;
                if ($it->source_type === 'fiesta' && ($f = $fiestas[$it->source_id] ?? null)) { $town = $f->city_or_town; $tprov = $f->province; }
                if ($it->source_type === 'keyword') { [$town, $hp] = TripPlanner::placeFromH1((string) $it->title); $tprov = $hp ?: $tprov; }
                $t = $this->geo->findTown($town, $tprov ?: $prov);
                if ($t) $p = ['ll' => $t['ll'], 'i' => $t['i'], 'town' => $t['k'], 'place' => $t['n']];
            }
            // the traveler's own time at the stop, else the usual time for that kind of place
            if ($p) $out[$it->id] = $p + ['visit' => (int) ($it->visit_minutes ?: TravelGeo::visit($type)), 'usual' => TravelGeo::visit($type), 'type' => $type];
        }
        return $out;
    }

    /** Where the traveler sleeps: the trip's base town, else the town holding most of its places. */
    public function baseOf(RgTrip $trip, array $points): ?array
    {
        $prov = $this->provinceOf($trip);
        if ($trip->base_place && ($t = $this->geo->findTown($trip->base_place, $prov))) return ['k' => $t['k'], 'n' => $t['n'], 'll' => $t['ll'], 'i' => $t['i']];
        $byTown = [];
        foreach ($points as $p) if ($p['town'] && ($p['type'] ?? '') !== 'stay') $byTown[$p['town']][] = $p;
        if (!$byTown) return null;
        uasort($byTown, fn ($a, $b) => count($b) <=> count($a));
        $first = reset($byTown)[0];
        return ['k' => $first['town'], 'n' => $first['place'], 'll' => $first['ll'], 'i' => $first['i']];
    }

    /**
     * Arrange a trip's places into days by travel time (see planDays). Stays go to the day the traveler
     * sleeps in their town, notes keep their day, and what does not fit goes back to Ideas.
     *
     * @return array{need: int, overflow: int, placed: int}|null  null when no place has a position
     */
    public function arrangeTrip(RgTrip $trip): ?array
    {
        TravelGeo::setMode($trip->transport);
        $trip->load('items');
        $points = $this->pointsFor($trip);
        $stops = [];
        foreach ($trip->items as $it) {
            if (in_array($it->kind, ['note', 'stay', 'food'], true) || !isset($points[$it->id])) continue;
            $stops[] = ['key' => (string) $it->id] + $points[$it->id];
        }
        if (!$stops) return null;
        $base = $this->baseOf($trip, $points);
        $days = max(1, (int) $trip->days);
        $full = self::tripBudget($trip);
        $fit = $this->planDays($stops, $base, $days, (string) $trip->pace, $full);
        // spare days: spread the stops out (lighter days) rather than leave days empty
        if ($fit['need'] < $days && !$fit['overflow']) {
            foreach ([0.85, 0.72, 0.6, 0.5] as $f) {
                $try = $this->planDays($stops, $base, $days, (string) $trip->pace, (int) round($full * $f));
                if ($try['overflow'] || $try['need'] > $days) break;
                $fit = $try;
                if ($try['need'] >= $days) break;
            }
        }

        $dayOf = []; $legs = []; $plan = [];
        foreach ($fit['days'] as $i => $d) {
            foreach ($d['stops'] as $n => $id) { $dayOf[(int) $id] = [$i + 1, $n + 1]; $legs[(int) $id] = $d['legs'][$n]; }
            $plan[$i + 1] = [
                'title' => $d['towns'] ? implode(' and ', array_slice($d['towns'], 0, 2)) . (count($d['towns']) > 2 ? ' and more' : '') : 'Free day',
                'summary' => 'About ' . substr(TravelGeo::label(max(5, $d['drive'])), 6) . ' on the road.' . ($d['moved'] ? ' Stay overnight in ' . $d['night'] . '.' : ''),
                'tips' => [], 'drive' => $d['drive'], 'used' => $d['used'], 'night' => $d['night'], 'moved' => $d['moved'], 'start' => $d['start'],
            ];
        }
        for ($d = 1; $d <= $days; $d++) $plan[$d] ??= ['title' => 'Free day', 'summary' => 'Nothing planned yet. Rest, or add a place from the recommendations.', 'tips' => []];

        DB::transaction(function () use ($trip, $points, $dayOf, $fit, $plan, $days) {
            $pos = [];
            $nights = [];
            foreach ($plan as $d => $p) if (!empty($p['night'])) $nights[$d] = TravelGeo::townKey($p['night']);
            foreach ($trip->items as $it) {
                if (isset($dayOf[$it->id])) {
                    [$d, $p] = $dayOf[$it->id];
                    $it->update(['day' => $d, 'position' => $p + 1]);
                    $pos[$d] = max($pos[$d] ?? 1, $p + 1);
                }
            }
            foreach ($trip->items as $it) {
                if ($it->kind === 'stay') {
                    $tk = $points[$it->id]['town'] ?? null;
                    $d = $tk ? (array_search($tk, $nights, true) ?: 1) : ($it->day ?: 1);
                    $it->update(['day' => min($d, $days), 'position' => 1]);
                } elseif ($it->kind === 'note') {
                    if ($it->day > 0) $it->update(['position' => ($pos[$it->day] ?? 1) + 1]);
                } elseif ($it->kind === 'food') {
                    // eaten along the way: the day that passes through its town, else the day that comes closest
                    $fp = $points[$it->id] ?? null;
                    $best = null; $bd = INF;
                    foreach ($fit['days'] as $i => $day) {
                        foreach ($day['stops'] as $sid) {
                            $sp = $points[(int) $sid] ?? null;
                            if (!$fp || !$sp) continue;
                            $dist = ($fp['town'] && $fp['town'] === $sp['town']) ? 0 : TravelGeo::km($fp['ll'], $sp['ll']);
                            if ($dist < $bd) { $bd = $dist; $best = $i + 1; }
                        }
                    }
                    $d = $best ?? ($it->day ?: 1);
                    $pos[$d] = ($pos[$d] ?? 1) + 1;
                    $it->update(['day' => min($d, $days), 'position' => $pos[$d]]);
                } elseif (!isset($dayOf[$it->id])) {
                    // did not fit, or has no position: Ideas, unless it has none and was already on a day
                    if (in_array((string) $it->id, $fit['overflow'], true) || !isset($points[$it->id])) {
                        if (isset($points[$it->id]) || $it->day === 0) $it->update(['day' => 0]);
                    }
                }
            }
        });

        $trip->update(['plan_json' => array_merge((array) ($trip->plan_json ?? []), ['days' => $plan, 'legs' => $legs, 'base' => $base['n'] ?? null, 'overview' => null]),
            'plan_source' => 'arranged', 'planned_at' => now(), 'base_place' => $trip->base_place ?: ($base['n'] ?? null)]);
        return ['need' => $fit['need'], 'overflow' => count($fit['overflow']), 'placed' => count($dayOf)];
    }

    /** Client-side data for live travel times on the trip page. */
    public function liveGeo(RgTrip $trip, array $points): array
    {
        TravelGeo::setMode($trip->transport);
        $base = $this->baseOf($trip, $points);
        $plan = (array) ($trip->plan_json['days'] ?? []);
        $starts = [];
        $night = $base;
        for ($d = 1; $d <= (int) $trip->days; $d++) {
            $starts[$d] = $night ? ['ll' => $night['ll'], 'i' => $night['i'], 'n' => $night['n']] : null;
            if (!empty($plan[$d]['moved']) && !empty($plan[$d]['night']) && ($t = $this->geo->findTown($plan[$d]['night'], $this->provinceOf($trip)))) {
                $night = ['ll' => $t['ll'], 'i' => $t['i'], 'n' => $t['n']];
            }
        }
        $plan = (array) ($trip->plan_json ?? []);
        return [
            'base' => $base ? ['n' => $base['n'], 'll' => $base['ll'], 'i' => $base['i']] : null,
            'starts' => $starts, 'budget' => self::tripBudget($trip), 'hours' => (int) ($plan['hours'] ?? 0),
            'k' => TravelGeo::profile(),
            // the trip there and home (counted in the first and last day when the traveler said so), and the
            // commute steps picked for a leg, keyed by the item the leg arrives at
            'arrive' => $plan['arrive'] ?? null, 'home' => $plan['home'] ?? null, 'commute' => (object) ($plan['commute'] ?? []),
            // the days the traveler kept although they run past the hours set
            'long' => array_values(array_map('intval', (array) ($plan['long'] ?? []))), 'days' => (int) $trip->days,
            'icons' => !empty($plan['commute']) ? TravelGeo::STEP_ICONS : (object) [],
        ];
    }

    /** A saved trip's day: the hours the traveler set in the builder, else the pace's usual day. */
    public static function tripBudget(RgTrip $trip): int
    {
        $h = (int) (($trip->plan_json ?? [])['hours'] ?? 0);
        return self::budget((string) $trip->pace, $h ? $h * 60 : null);
    }

    /**
     * Save a route the traveler built stop by stop: items go on the days and in the order chosen
     * (no re-arranging), dishes go to the day that passes through their town, and the days get
     * their travel summary. $route: [{stops: [key...], night: "Town"|null, moved: bool}, ...]
     * A dish on the route itself is a side trip: a timed food stop.
     *
     * @return array<string, int>  item id by stop key
     */
    public function applyRoute(RgTrip $trip, string $prov, array $route, array $foodKeys = [], array $visits = [], array $stays = []): array
    {
        $payloads = $this->itemsFromKeys($prov, array_merge(...array_map(fn ($d) => $d['stops'] ?? [], $route ?: [[]])) ?: [], true);
        $foods = $this->itemsFromKeys($prov, $foodKeys, true);
        $cands = [];
        foreach ($this->candidates($prov) as $c) $cands[$c['key']] = $c;

        // only places that are on our OpenStreetMap list for that night's town are saved
        $known = $this->geo->stays($prov);
        $stayItems = [];
        foreach ($stays as $di => $st) {
            $t = $this->geo->findTown((string) ($st['town'] ?? ''), $prov);
            if (!$t) continue;
            foreach ($known[$t['k']] ?? [] as $row) {
                if (mb_strtolower($row[0]) !== mb_strtolower((string) ($st['name'] ?? ''))) continue;
                $stayItems[(int) $di + 1] = ['kind' => 'stay', 'title' => Str::limit($row[0], 195, ''), 'place' => $t['n'], 'province' => $prov,
                    'url' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($row[0] . ', ' . $t['n'] . ', ' . $prov),
                    'image' => null, 'source_type' => 'custom', 'source_id' => null,
                    'note' => Str::limit(ucfirst($row[1]) . ($row[4] ? ' in ' . $row[4] : '') . '. Listed on OpenStreetMap: check rates and book directly.', 990)];
                break;
            }
        }
        $ids = [];
        DB::transaction(function () use ($trip, $route, $payloads, $foods, $cands, $visits, $stayItems, &$ids) {
            foreach ($stayItems as $day => $item) RgTripItem::create($item + ['trip_id' => $trip->id, 'day' => $day, 'position' => 99]);
            $dayTowns = [];
            foreach ($route as $d => $day) {
                foreach (array_values($day['stops'] ?? []) as $p => $key) {
                    if (!isset($payloads[$key]) || isset($ids[$key])) continue;
                    $mins = isset($visits[$key]) ? max(10, min(720, (int) $visits[$key])) : null;
                    $payload = $payloads[$key];
                    if ($payload['kind'] === 'food') $payload['kind'] = 'eat';
                    $ids[$key] = RgTripItem::create($payload + ['trip_id' => $trip->id, 'day' => $d + 1, 'position' => $p + 1, 'visit_minutes' => $mins])->id;
                    if (isset($cands[$key])) $dayTowns[$d + 1][] = $cands[$key];
                }
            }
            foreach ($foods as $key => $f) {
                if (isset($ids[$key])) continue; // already on the route as a food stop
                $c = $cands[$key] ?? null; $best = 1; $bd = INF;
                foreach ($dayTowns as $d => $stops) foreach ($stops as $s) {
                    $dist = ($c && $c['town'] && $c['town'] === $s['town']) ? 0 : ($c ? TravelGeo::km($c['ll'], $s['ll']) : INF);
                    if ($dist < $bd) { $bd = $dist; $best = $d; }
                }
                RgTripItem::create($f + ['trip_id' => $trip->id, 'day' => $best, 'position' => 50]);
            }
        });
        $moved = [];
        foreach ($route as $d => $day) if (!empty($day['moved']) && !empty($day['night'])) $moved[$d + 1] = (string) $day['night'];
        $this->describeDays($trip->fresh(), $moved, 'built');
        return $ids;
    }

    /**
     * Day titles, drive time and where each night is, from the items' current order. $moved maps a
     * day to the town the traveler sleeps in when it is not the base.
     */
    public function describeDays(RgTrip $trip, array $moved = [], string $source = 'arranged'): void
    {
        TravelGeo::setMode($trip->transport);
        $trip->load('items');
        $points = $this->pointsFor($trip);
        $base = $this->baseOf($trip, $points);
        $night = $base ? ['ll' => $base['ll'], 'i' => $base['i'], 'n' => $base['n']] : null;
        $plan = [];
        for ($d = 1; $d <= max(1, (int) $trip->days); $d++) {
            $stops = $trip->items->where('day', $d)->sortBy('position')->filter(fn ($it) => isset($points[$it->id]) && !in_array($it->kind, ['note', 'stay', 'food'], true));
            if ($stops->isEmpty()) { $plan[$d] = ['title' => 'Free day', 'summary' => 'Nothing planned yet. Rest, or add a place from the recommendations.', 'tips' => []]; continue; }
            $cur = $night; $drive = 0; $used = 0; $towns = [];
            foreach ($stops as $it) {
                $p = $points[$it->id];
                $leg = $cur ? TravelGeo::leg($cur, $p)[0] : 0;
                $drive += $leg; $used += $leg + $p['visit'];
                $cur = ['ll' => $p['ll'], 'i' => $p['i'], 'n' => $p['place']];
                if (!in_array($p['place'], $towns, true)) $towns[] = $p['place'];
            }
            $start = $night['n'] ?? '';
            if (isset($moved[$d])) {
                $t = $this->geo->findTown($moved[$d], $this->provinceOf($trip));
                $night = $t ? ['ll' => $t['ll'], 'i' => $t['i'], 'n' => $t['n']] : $cur;
            } elseif ($night && $cur) {
                $back = TravelGeo::leg($cur, $night)[0]; $drive += $back; $used += $back;
            }
            $plan[$d] = [
                'title' => implode(' and ', array_slice($towns, 0, 2)) . (count($towns) > 2 ? ' and more' : ''),
                'summary' => 'About ' . substr(TravelGeo::label(max(5, $drive)), 6) . ' on the road.' . (isset($moved[$d]) ? ' Stay overnight in ' . ($night['n'] ?? $moved[$d]) . '.' : ''),
                'tips' => [], 'drive' => $drive, 'used' => $used, 'night' => $night['n'] ?? null, 'moved' => isset($moved[$d]), 'start' => $start,
            ];
        }
        $trip->update(['plan_json' => array_merge((array) ($trip->plan_json ?? []), ['days' => $plan, 'base' => $base['n'] ?? null, 'overview' => null]),
            'plan_source' => $source, 'planned_at' => now(), 'base_place' => $trip->base_place ?: ($base['n'] ?? null)]);
    }

    /** Turn chosen candidate keys into trip items (used by the builder). */
    public function itemsFromKeys(string $prov, array $keys, bool $keyed = false): array
    {
        $out = [];
        foreach ($this->candidates($prov) as $c) {
            if (!in_array($c['key'], $keys, true)) continue;
            $out[$keyed ? $c['key'] : count($out)] = [
                'kind' => $c['kind'], 'title' => Str::limit($c['title'], 195, ''), 'place' => $c['place'], 'province' => $prov,
                'url' => $c['url'], 'image' => $c['image'], 'source_type' => $c['source_type'], 'source_id' => $c['source_id'],
                'note' => in_array($c['kind'], ['food', 'eat'], true) && !empty($c['where']) ? Str::limit('Where: ' . $c['where'], 990) : ($c['kind'] === 'festival' && !empty($c['when']) ? Str::limit($c['when'], 990) : null),
            ];
        }
        return $out;
    }
}
