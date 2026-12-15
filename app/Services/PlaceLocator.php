<?php

namespace App\Services;

/**
 * Puts a written place name on the map: "El Nido, Palawan", "Anilao, Mabini, Batangas",
 * "Taboan Public Market, Cebu City", "Sorsogon". Used by the Things to Do maps (App\Services\ThingsMap).
 *
 * Order: the checked positions in database/data/map_places.json (built by `php artisan rg:map-places`,
 * OpenStreetMap through Nominatim, for named sites such as "Tubbataha Reefs Natural Park"), then the
 * town centres of database/data/trip_geo.json (a site inside a town is pinned at the town), then the
 * province centre. Names of a whole region or "nationwide" are not placed.
 *
 * Result: ['ll' => [lat, lng], 'key' => group key, 'label' => "El Nido, Palawan", 'prov' => province,
 * 'level' => site | town | near | province] or null.
 */
class PlaceLocator
{
    /** Islands and old names that point at one town: "Boracay" is in Malay. */
    private const TOWN_ALIASES = [
        'boracay' => ['Aklan', 'malay'],
        'boracay island' => ['Aklan', 'malay'],
        'mactan' => ['Cebu', 'lapu lapu'],
        'mactan island' => ['Cebu', 'lapu lapu'],
        'malapascua' => ['Cebu', 'daanbantayan'],
        'malapascua island' => ['Cebu', 'daanbantayan'],
        'montalban' => ['Rizal', 'rodriguez'],
        'baliwag' => ['Bulacan', 'baliuag'],
        'baliwag city' => ['Bulacan', 'baliuag'],
        'san jose de buenavista' => ['Antique', 'san jose'],
        'general mariano alvarez' => ['Cavite', 'gen mariano alvarez'],
        'santo tomas' => [null, 'sto tomas'],
        'bgc' => ['Metro Manila', 'taguig'],
        'bonifacio global city' => ['Metro Manila', 'taguig'],
        'makati city' => ['Metro Manila', 'makati'],
        'binondo' => ['Metro Manila', 'manila'],
        'intramuros' => ['Metro Manila', 'manila'],
        'quiapo' => ['Metro Manila', 'manila'],
        'ermita' => ['Metro Manila', 'manila'],
        'malate' => ['Metro Manila', 'manila'],
        'tondo' => ['Metro Manila', 'manila'],
        'divisoria' => ['Metro Manila', 'manila'],
        'cubao' => ['Metro Manila', 'quezon'],
        'diliman' => ['Metro Manila', 'quezon'],
        'metro cebu' => ['Cebu', 'cebu'],
        'metro davao' => ['Davao del Sur', 'davao'],
        'metro iloilo' => ['Iloilo', 'iloilo'],
    ];

    /** Province names as people write them. */
    private const PROVINCE_ALIASES = [
        'ncr' => 'Metro Manila', 'national capital region' => 'Metro Manila',
        'western samar' => 'Samar', 'mt province' => 'Mountain Province', 'mountain province' => 'Mountain Province',
        'compostela valley' => 'Davao de Oro', 'north cotabato' => 'Cotabato', 'cotabato province' => 'Cotabato',
        'maguindanao del norte' => 'Maguindanao', 'maguindanao del sur' => 'Maguindanao',
        'davao' => 'Davao del Sur', 'mindoro oriental' => 'Oriental Mindoro', 'mindoro occidental' => 'Occidental Mindoro',
        'samal island' => 'Davao del Norte', 'island garden city of samal' => 'Davao del Norte',
    ];

    /** Words that name no single place, and places outside the country. */
    private const NOWHERE = '~\b(nationwide|across the country|all over|most (towns|provinces|regions|cities)|everywhere|online|supermarkets?|malls? nationwide|various|malaysia|sabah|indonesia|spain|mexico|china|japan|taiwan|hawaii|guam|united states|usa)\b~i';

    /** Regions and island groups: too wide for a pin. */
    private const REGION = '~^(the )?(northern |southern |eastern |western |central |upper |lower )?(ilocos( region)?|bicol( region)?|visayas|mindanao|luzon|cordillera|cagayan valley|central luzon|southern tagalog|tagalog (provinces|region)|calabarzon|mimaropa|soccsksargen|caraga|barmm|davao region|zamboanga peninsula|northern mindanao|negros|panay( island)?|mindoro|samar island|leyte island|sulu archipelago)$~i';

    /** Towns of trip_geo.json filed under the wrong province (TravelGeo::NOT_ORIGINS): never used. */
    private const SLIPS = ['Metro Manila|isabela', 'Metro Manila|cotabato'];

    private static ?array $cache = null;
    private static ?array $provKeys = null;
    private static ?array $folded = null;

    public function __construct(private TravelGeo $geo)
    {
    }

    /** The checked positions file: normalised name => [lat, lng] (or null when Nominatim found nothing usable). */
    public static function checked(): array
    {
        if (self::$cache === null) {
            $f = database_path('data/map_places.json');
            $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
            self::$cache = is_array($d['places'] ?? null) ? $d['places'] : [];
        }
        return self::$cache;
    }

    public static function norm(string $s): string
    {
        return \App\Support\GuideHtml::nameKey($s);
    }

    private function provinces(): array
    {
        if (self::$provKeys === null) {
            self::$provKeys = [];
            foreach (array_keys($this->geo->data()['provinces'] ?? []) as $p) self::$provKeys[self::norm($p)] = $p;
            foreach (self::PROVINCE_ALIASES as $k => $p) self::$provKeys[$k] = $p;
        }
        return self::$provKeys;
    }

    public function province(string $part): ?string
    {
        $k = self::norm($part);
        return $this->provinces()[$k] ?? $this->provinces()[trim((string) preg_replace('~ province$~', '', $k))] ?? null;
    }

    /** A town in $prov (or a unique one anywhere): also "Sto. Tomas" for "Santo Tomas", "Gen." for "General". */
    public function town(?string $prov, string $name): ?array
    {
        $t = $this->findTown($prov, $name);
        return $t && !in_array($t['p'] . '|' . $t['k'], self::SLIPS, true) ? $t : null;
    }

    private static function fold(string $s): string
    {
        return strtr($s, ['ñ' => 'n', 'Ñ' => 'n', 'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', ' ' => '']);
    }

    private function findTown(?string $prov, string $name): ?array
    {
        $k = self::norm($name);
        if ($k === '') return null;
        if (isset(self::TOWN_ALIASES[$k])) {
            [$ap, $ak] = self::TOWN_ALIASES[$k];
            if ($ap === null || $prov === null || $ap === $prov) {
                $t = $this->geo->town($ap ?? $prov, $ak);
                if ($t) return $t;
            }
        }
        foreach (array_unique([$name, preg_replace(['~^santo ~i', '~^santa ~i', '~^general ~i', '~^saint ~i'], ['Sto ', 'Sta ', 'Gen ', 'San '], $name)]) as $n) {
            $t = $this->geo->town($prov, (string) $n);
            if ($t) return $t;
        }
        // "Los Banos" for "Los Baños"
        if (self::$folded === null) {
            self::$folded = [];
            foreach (array_keys($this->geo->data()['towns'] ?? []) as $key) {
                if (in_array($key, self::SLIPS, true)) continue;
                $kp = substr($key, 0, strpos($key, '|'));
                self::$folded[self::fold(substr($key, strlen($kp) + 1))][] = [$kp, substr($key, strlen($kp) + 1)];
            }
        }
        $want = TravelGeo::townKey($name);
        $hits = array_values(array_filter(self::$folded[self::fold($want)] ?? [], fn ($c) => !$prov || $c[0] === $prov));
        if (count($hits) === 1 && $hits[0][1] !== $want) return $this->geo->town($hits[0][0], $hits[0][1]);
        // "Bacolod City", "City of San Fernando", plain "Bacolod": the one city of that name (Bacolod in
        // Lanao del Norte is a town); two cities of one name ("San Fernando") stay unplaced
        if ($prov) return null;
        $hit = null;
        foreach ($this->geo->data()['towns'] ?? [] as $key => $t) {
            if (in_array($key, self::SLIPS, true)) continue;
            $kp = substr($key, 0, strpos($key, '|'));
            if (empty($t['c']) || substr($key, strlen($kp) + 1) !== $want) continue;
            if ($hit) return null;
            $hit = $this->geo->town($kp, $want);
        }
        return $hit;
    }

    /** "Carcar Public Market", "Silay City Hall area": a town named by the first words of a part. */
    private function leadingTown(?string $prov, string $part): ?array
    {
        $w = preg_split('~\s+~', trim($part));
        for ($n = min(3, count($w) - 1); $n >= 1; $n--) {
            $t = $this->town($prov, implode(' ', array_slice($w, 0, $n)));
            if ($t) return $t;
        }
        return null;
    }

    /** Every place a name lists: "Pasay and Manila", "Bauko and Tadian, Mountain Province". */
    public function locateAll(string $place): array
    {
        $place = trim($place);
        if ($place === '' || preg_match(self::NOWHERE, $place)) return [];
        $parts = array_map('trim', explode(',', $place));
        $out = [];
        foreach ($parts as $i => $p) {
            if (!preg_match('~\s(and|&)\s~i', $p)) continue;
            foreach (preg_split('~\s*(?:\band\b|&)\s*~i', $p) as $alt) {
                if (trim($alt) === '') continue;
                $q = $parts;
                $q[$i] = trim($alt);
                $hit = $this->locate(implode(', ', $q));
                if ($hit) $out[$hit['key']] = $hit;
            }
            return array_values($out);
        }
        $hit = $this->locate($place);
        return $hit ? [$hit] : [];
    }

    public function locate(string $place, ?string $provHint = null): ?array
    {
        $place = trim($place);
        if ($place === '' || preg_match(self::NOWHERE, $place) || preg_match(self::REGION, trim((string) preg_replace('~\s*\(.*?\)\s*~', ' ', $place)))) return null;
        $clean = trim((string) preg_replace('~\s*\(.*?\)\s*~', ' ', $place));
        $parts = array_values(array_filter(array_map('trim', preg_split('~\s*[,;]\s*|\s+\+\s+~', $clean)), fn ($p) => $p !== ''));
        if (!$parts) return null;

        // the province: the last part that names one ("Cebu City" is a town, "Cebu" the province)
        $prov = null;
        $pi = count($parts);
        for ($i = count($parts) - 1; $i >= 0; $i--) {
            if (preg_match('~\bcity\b~i', $parts[$i])) continue;
            $p = $this->province($parts[$i]);
            if ($p) { $prov = $p; $pi = $i; break; }
        }
        if (!$prov && $provHint) $prov = $this->province($provHint) ?? $provHint;

        // the town: the first part that is one
        $town = null;
        $ti = -1;
        for ($i = 0; $i < $pi; $i++) {
            $t = $this->town($prov, $parts[$i]);
            if (!$t && $prov && $pi === count($parts)) $t = $this->town(null, $parts[$i]);
            if ($t) { $town = $t; $ti = $i; break; }
        }
        if (!$town && !$prov) {
            // no province named: a town known by a unique name anywhere ("Mandaue City", "Vigan")
            foreach ($parts as $i => $p) {
                $t = $this->town(null, $p);
                if ($t) { $town = $t; $ti = $i; break; }
            }
        }
        if (!$town) {
            for ($i = 0; $i < $pi; $i++) {
                $t = $this->leadingTown($prov, $parts[$i]);
                if ($t) { $town = $t; $ti = max(1, $i); break; }
            }
        }
        $prov = $town['p'] ?? $prov;

        // a site checked on OpenStreetMap
        $hit = self::checked()[self::norm($place)] ?? null;
        if (is_array($hit) && count($hit) >= 2) {
            return [
                'll' => [(float) $hit[0], (float) $hit[1]],
                'key' => 'site:' . round((float) $hit[0], 2) . ',' . round((float) $hit[1], 2),
                'label' => $ti > 0 || !$town ? $parts[0] . ($town ? ', ' . self::townName($town) : ($prov && $prov !== $parts[0] ? ', ' . $prov : '')) : self::townLabel($town),
                'prov' => $prov,
                'level' => 'site',
            ];
        }
        if ($town && !empty($town['ll'])) {
            // "Boracay" is pinned at Malay: the island's name then leads the note, as for a site in a town
            $exact = $ti === 0 && TravelGeo::townKey($parts[0]) === $town['k'];
            return [
                'll' => $town['ll'],
                'key' => 'town:' . $town['p'] . '|' . $town['k'],
                'label' => self::townLabel($town),
                'prov' => $town['p'],
                'level' => $exact ? 'town' : 'near',
            ];
        }
        if ($prov) {
            $pd = $this->geo->province($prov);
            if (!empty($pd['ll'])) {
                return ['ll' => $pd['ll'], 'key' => 'prov:' . $prov, 'label' => $prov, 'prov' => $prov, 'level' => 'province'];
            }
        }
        return null;
    }

    /** "Manila City" is just Manila. */
    private static function townName(array $t): string
    {
        return $t['n'] === 'Manila City' ? 'Manila' : $t['n'];
    }

    private static function townLabel(array $t): string
    {
        return self::townName($t) . ', ' . $t['p'];
    }

    /**
     * What `rg:map-places` should look up on OpenStreetMap for $place: [query, expected province, town centre or null]
     * when its first part names a site rather than a town or province, else null.
     */
    public function lookupFor(string $place, ?string $provHint = null): ?array
    {
        $clean = trim((string) preg_replace('~\s*\(.*?\)\s*~', ' ', $place));
        if ($clean === '' || preg_match(self::NOWHERE, $clean) || preg_match(self::REGION, $clean) || preg_match('~\s(and|&)\s~i', $clean)) return null;
        $parts = array_values(array_filter(array_map('trim', preg_split('~\s*[,;]\s*~', $clean)), fn ($p) => $p !== ''));
        if (!$parts) return null;
        $hit = $this->locate($place, $provHint);
        if ($hit && in_array($hit['level'], ['town', 'site'], true)) return null;
        // a named natural or historic site with no town or province given ("Mount Pinatubo", "Davao Gulf")
        if (!$hit) return preg_match('~^(mount|mt|lake|bay|gulf|island|falls|river|cape|reef|volcano|bank|strait)\b|\b(mount|mt|lake|bay|gulf|islands?|falls|river|cape|reefs?|volcano|bank|strait|park|national park|natural park|shrine|church|cathedral|museum)$~i', $parts[0]) ? [$clean . ', Philippines', null, null] : null;
        // "Sorsogon" alone, or a market or "pasalubong centers" in a town: the town or province is the answer
        if ($hit['level'] === 'province' && count($parts) === 1 && $this->province($parts[0])) return null;
        if (preg_match('~\b(markets?|stores?|shops?|centers?|centres?|stalls?|outlets?|vendors?|bakeries|bakery|restaurants?|carinderias?|eateries|malls?|branches|towns?|villages?|barangays?|communities|poblacion|downtown|city proper|area|region|coast|province)\b~i', $parts[0])) return null;
        return [$clean . ', Philippines', $hit['prov'], $hit['level'] === 'near' ? $hit['ll'] : null];
    }
}
