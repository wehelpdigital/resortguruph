<?php

namespace App\Support;

/**
 * The real places a resort / hotel / restaurant keyword guide is about: "Resorts and places to stay in El Nido",
 * "Restaurants in and around SM Megamall". Named places to stay and to eat from OpenStreetMap
 * (database/data/keyword_places/, built by tools/keyword-places/build.php from the HOT Philippines export, ODbL),
 * shown by partials/keyword-places with a map link each. No ratings, prices or rankings: the list says what is
 * there, the reader checks the place. The guides had no such list while listings are closed, so a page for
 * "resort in el nido" said little about resorts.
 *
 * meta() also replaces the seeded meta title and description of those pages ("Resort in El Nido: Local Picks",
 * "Local picks ... with honest takes from people who have stayed") with what the page has, while the stored text
 * is still that template; text written in the admin is kept.
 */
final class KeywordPlaces
{
    private const DIR = 'database/data/keyword_places';
    private static ?array $index = null;

    /** The place data of a page, or null: ['kind' stay|eat, 'class', 'scope' town|prov|site|near, 'label', 'full', 'total', 'groups' => [...]]. */
    public static function forPage(string $slug): ?array
    {
        $idx = self::index();
        $key = $idx['pages'][$slug] ?? null;
        $file = $key ? ($idx['files'][$key] ?? null) : null;
        if (!$file) return null;
        $f = base_path(self::DIR . '/' . $file . '.json');
        $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        if (!is_array($d) || empty($d['groups'])) return null;
        $d['shown'] = array_sum(array_map(fn ($g) => count($g['items']), $d['groups']));
        return $d['shown'] >= 3 ? $d : null;
    }

    public static function index(): array
    {
        if (self::$index === null) {
            $f = base_path(self::DIR . '/_index.json');
            self::$index = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
        }
        return self::$index;
    }

    /** The slug of the list page for a place key (a province guide's town group links to that town's page). */
    public static function pageFor(string $kind, string $town, string $prov): ?string
    {
        static $byPlace = null;
        if ($byPlace === null) {
            $byPlace = [];
            // pages that name another page as canonical (tools/content-audit/same_place_canonicals.php) are not linked
            $copies = \Illuminate\Support\Facades\DB::table('rg_seo_pages')->where('is_published', 1)
                ->whereNotNull('canonical_url')->where('canonical_url', '!=', '')->get(['slug', 'canonical_url'])
                ->filter(fn ($r) => trim((string) parse_url($r->canonical_url, PHP_URL_PATH), '/') !== $r->slug)
                ->pluck('slug')->flip()->all();
            foreach (self::index()['pages'] ?? [] as $slug => $key) {
                if (isset($copies[$slug])) continue;
                [$k, $class, $where] = explode('|', $key, 3) + ['', '', ''];
                if (!str_starts_with($where, 'town:')) continue;
                $parts = explode('|', substr($where, 5));
                if (count($parts) !== 2) continue; // a barangay list (Pansol) is not the town's page
                $pk = $k . '|' . mb_strtolower($parts[0]) . '|' . $parts[1];
                // the plainest phrase wins: "resort-in-el-nido" before "resort-in-el-nido-palawan"
                if (!isset($byPlace[$pk]) || strlen($slug) < strlen($byPlace[$pk])) $byPlace[$pk] = $slug;
            }
        }
        return $byPlace[$kind . '|' . mb_strtolower($prov) . '|' . $town] ?? null;
    }

    /** What a place is: "Resort", "Beach cottages", "Café" (the name says it better than OpenStreetMap's tag). */
    public static function kindLabel(string $name, string $kind): string
    {
        foreach (['Glamping' => 'Glamping', 'Hostel' => 'Hostel', 'Resort' => 'Resort', 'Cottage' => 'Cottages', 'Villa' => 'Villas', 'Inn' => 'Inn', 'Lodge' => 'Lodge',
            'Pension' => 'Pension house', 'Homestay' => 'Homestay', 'Guest ?house' => 'Guesthouse', 'Hotel' => 'Hotel', 'Suites' => 'Hotel', 'Apartelle' => 'Apartelle'] as $w => $label) {
            if ($kind !== 'restaurant' && $kind !== 'cafe' && $kind !== 'fast_food' && $kind !== 'food_court' && preg_match('~\b' . $w . 's?\b~i', $name)) return $label;
        }
        return ['resort' => 'Resort', 'hotel' => 'Hotel', 'guest_house' => 'Guesthouse', 'motel' => 'Inn', 'hostel' => 'Hostel', 'chalet' => 'Cottages',
            'apartment' => 'Apartment', 'restaurant' => 'Restaurant', 'cafe' => 'Café', 'fast_food' => 'Quick bites', 'food_court' => 'Food court'][$kind] ?? 'Place';
    }

    /** "Resorts and places to stay", "Japanese restaurants" ... for the section heading. */
    public static function noun(array $d): string
    {
        if ($d['kind'] === 'stay') {
            return ['beach' => 'Beach resorts and places to stay', 'hotel' => 'Hotels and places to stay', 'airbnb' => 'Apartments and places to stay'][$d['class']] ?? 'Resorts and places to stay';
        }
        if (!empty($d['filtered'])) {
            return ['japanese' => 'Japanese restaurants', 'chinese' => 'Chinese restaurants', 'korean' => 'Korean restaurants', 'italian' => 'Italian restaurants and pizza',
                'filipino' => 'Filipino restaurants', 'seafood' => 'Seafood restaurants', 'steak' => 'Steak and grill restaurants', 'buffet' => 'Buffets',
                'lechon' => 'Places for lechon', 'floating' => 'Floating restaurants', 'breakfast' => 'Places for breakfast', 'fastfood' => 'Fast food places'][$d['class']] ?? 'Restaurants';
        }
        return 'Restaurants and cafés';
    }

    /** "in El Nido", "in and around SM Megamall", "near Sual". */
    public static function where(array $d): string
    {
        // "near Agoo" (the town has few places of its own, so the list reaches around it)
        if ($d['scope'] === 'near') return preg_match('~^(near|around)\b~i', $d['label']) ? $d['label'] : 'near ' . $d['label'];
        if ($d['scope'] === 'site') return ($d['kind'] === 'eat' ? 'in and around ' : 'near ') . $d['label'];
        return 'in ' . $d['label'];
    }

    /** The areas with the most places, for the summary line: ["Corong-Corong", "Villa Libertad", "Bucana"]. */
    public static function topAreas(array $d, int $n = 3): array
    {
        if ($d['scope'] === 'prov') return array_slice(array_values(array_filter(array_map(fn ($g) => $g['label'], $d['groups']))), 0, $n);
        if ($d['scope'] !== 'town') return [];
        $c = [];
        foreach ($d['groups'] as $g) foreach ($g['items'] as $it) if (($it[4] ?? '') !== '') $c[$it[4]] = ($c[$it[4]] ?? 0) + 1;
        arsort($c);
        return array_slice(array_keys(array_filter($c, fn ($v) => $v >= 2)), 0, $n);
    }

    /**
     * The guide's meta title and description, when the stored ones are still the seeded templates: a title that
     * names the list ("Resort in El Nido: 36 Places to Stay, by Area") and a description of what the page has.
     */
    public static function meta($page, $keyword, ?array $d): void
    {
        $title = (string) $page->meta_title;
        $desc = (string) $page->meta_description;
        $brand = ' | ' . \App\Models\RgSetting::get('site_name', 'Tourist Guide Ph');
        $bare = trim((string) preg_replace('~\s*\|\s*[^|]+$~', '', $title));
        $seededTitle = $title === '' || preg_match('~:\s*(Local Picks|Local Food Picks|Where Locals Eat|Honest Picks)$~i', $bare)
            || mb_strtolower($bare) === mb_strtolower(trim((string) $keyword->phrase))
            || preg_match('~^(Where to Eat|Best Places to Eat|What to Eat|Where Locals Eat) in [^:]+$~i', $bare);
        $seededDesc = $desc === '' || preg_match('~honest takes from people who have stayed|covering the cuisine, the best times to go and what to order~i', $desc);
        // the keyword as the seeded title wrote it ("Resort in El Nido", "Where to Eat in Makati")
        $kw = trim((string) preg_replace('~\s*:.*$~', '', $bare !== '' ? $bare : (string) ($page->h1 ?: $page->title)));
        if ($kw === '' || mb_strlen($kw) > 50) return;
        $isStay = $keyword->category !== 'food';

        if ($seededTitle && $d) {
            // no count after "Top 10 ..." (a count would contradict it)
            $n = $d['total'] >= 5 && !preg_match('~^top\s+\d+~i', $kw) ? number_format($d['total']) : '';
            $what = $isStay ? 'Places to Stay' : (!empty($d['filtered']) ? self::titleCase(self::noun($d))
                // "Where to Eat in Eastwood: 72 Restaurants and Cafés", not "... Places to Eat" twice
                : (preg_match('~places to eat|where to eat|what to eat~i', $kw) ? 'Restaurants and Cafés' : 'Places to Eat'));
            $by = $d['scope'] === 'prov' ? ', by Town' : ($d['scope'] === 'town' ? ', by Area' : '');
            $cands = fn (string $name) => [
                $name . ': ' . ($n ? $n . ' ' : '') . $what . $by . $brand,
                $name . ': ' . ($n ? $n . ' ' : '') . $what . $by,
                $name . ': ' . ($n ? $n . ' ' : '') . $what,
                // a long name ("Best Places to Eat in Ayala Malls Manila Bay") leaves room for the count only
                $name . ($n ? ': ' . $n . ' Places' : ''),
                $name,
            ];
            $page->meta_title = self::pick($cands($kw));
            // restaurant lists carry the year people search with, when it fits (it moves on by itself every 1 January)
            if (!$isStay && !preg_match('~\b20\d\d\b~', $kw)) {
                $dated = self::pick($cands($kw . ' ' . PageMeta::year()));
                if (mb_strlen($dated) <= 60) $page->meta_title = $dated;
            }
        }
        if ($seededDesc) {
            $place = $d ? $d['full'] : self::placeOf($kw);
            if (mb_strtolower($place) === 'philippines') $place = 'the Philippines';
            // the page's own phrase leads, so near-twin pages about one place ("Restaurant in Mall of Asia",
            // "Seafood Restaurant in MOA") never share a description
            $lead = $kw . ': ';
            if ($d && $isStay) {
                $areas = self::topAreas($d);
                $s = $lead . number_format($d['total']) . ' places to stay ' . ($d['scope'] === 'town' ? 'in ' . $place : self::where($d))
                    . ($areas ? ', ' . ($d['scope'] === 'prov' ? 'by town: ' : 'by area: ') . self::list($areas) : '') . '. Plus what to see nearby, local food and how to get there.';
            } elseif ($d) {
                $s = $lead . number_format($d['total']) . ' ' . (!empty($d['filtered']) ? mb_strtolower(self::noun($d)) : 'restaurants and cafés') . ' ' . self::where($d) . ', with a map link for each. Plus what to order, when to go and how to get there.';
            } elseif ($isStay) {
                $s = $lead . 'the areas of ' . $place . ' to base yourself in, what to see nearby, local food and how to get there.';
            } else {
                $s = $lead . 'where to eat in ' . $place . ', what to order, when to go and how to get there.';
            }
            if (mb_strlen($s) > 165) $s = (string) preg_replace('~\. Plus .*$~', '.', $s);
            // a long phrase and a long area list: the areas go first
            if (mb_strlen($s) > 165) $s = (string) preg_replace('~, by (area|town): [^.]*\.$~', '.', $s);
            $page->meta_description = $s;
        }
    }

    /**
     * A restaurant guide around a mall or district is searched as "sm dasma restaurants list": the title meta() wrote
     * ("Restaurant in SM Calamba 2027: 22 Places to Eat") becomes "SM Calamba Restaurants List 2027: 22 Places to Eat".
     * Run after PageMeta::apply(): a title written there or in the admin does not have that form or was not changed here.
     */
    public static function listTitle($page, ?array $d): void
    {
        if (!$d || $d['kind'] !== 'eat' || $d['scope'] !== 'site' || !empty($d['filtered']) || !$page->isDirty('meta_title')) return;
        if (!preg_match('~^Restaurants? in (.+?)(?: 20\d\d)?: ([\d,]+) Places(?: to Eat)?(?: \| .+)?$~i', (string) $page->meta_title, $m)) return;
        $lead = $m[1] . ' Restaurants List ' . PageMeta::year() . ': ' . $m[2] . ' Places';
        foreach ([$lead . ' to Eat', $lead] as $t) if (mb_strlen($t) <= 60) { $page->meta_title = $t; return; }
    }

    private static function pick(array $cands): string
    {
        foreach ($cands as $c) if (mb_strlen($c) >= 50 && mb_strlen($c) <= 60) return $c;
        $fit = array_values(array_filter($cands, fn ($c) => mb_strlen($c) <= 60));
        usort($fit, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        return $fit[0] ?? end($cands);
    }

    private static function titleCase(string $s): string
    {
        return preg_replace_callback('~\b(\p{Ll})(\p{L}*)~u', fn ($m) => in_array($m[0], ['and', 'in', 'of', 'to', 'for'], true) ? $m[0] : mb_strtoupper($m[1]) . $m[2], $s);
    }

    private static function list(array $a): string
    {
        return count($a) > 1 ? implode(', ', array_slice($a, 0, -1)) . ' and ' . end($a) : ($a[0] ?? '');
    }

    private static function placeOf(string $kw): string
    {
        return preg_match('~\b(?:in|at|near)\s+(.+)$~i', $kw, $m) ? trim($m[1]) : $kw;
    }
}
