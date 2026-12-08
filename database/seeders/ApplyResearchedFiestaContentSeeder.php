<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Applies researched fiesta content (place_intro, why_go, what_unique,
 * history, key_events, tip, tags, facts) from
 * database/data/researched_fiestas.json to the matching rg_fiestas row.
 *
 * For each fiesta we wipe its existing content blocks and rebuild the
 * block stream in canonical order:
 *
 *   1.  section_header — name + date_label as subtitle
 *   2.  short_version — first paragraph of place_intro (TLDR card)
 *   3.  facts_list — facts array (When/Where/Patron/Crowd)
 *       text_section — "What to expect", the rest of place_intro
 *   4.  text_section — Why go
 *   5.  text_section — What makes it unique
 *   6.  place_history — researched origin
 *   7.  attractions — key events (named highlights)
 *   8.  local_tip — insider tip
 *   9.  tag_pills — hashtag terms
 *  10.  map_embed — auto-built from city + province
 *  11.  external_guides — the entry's sources, else DOT / search shortcuts
 *  12.  author — Tourist Guide PH editorial team
 *
 * Re-running it rebuilds every fiesta in the file and drops later hand
 * edits; tools/fiesta-research/apply.php applies single entries.
 *
 * Idempotent: re-runs wipe and rebuild from the JSON so any edits to
 * the source data flow through cleanly.
 */
class ApplyResearchedFiestaContentSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/researched_fiestas.json');
        if (!is_file($path)) {
            $this->command->warn("Missing {$path} — skip.");
            return;
        }
        $entries = json_decode((string) file_get_contents($path), true) ?: [];
        $this->command->info('Researched fiestas: ' . count($entries));

        $count = 0;
        foreach ($entries as $entry) {
            $slug = $entry['slug'] ?? null;
            if (!$slug) continue;
            if (!$this->applyEntry($entry)) {
                $this->command->warn("  {$slug}: no rg_fiestas row, skip");
                continue;
            }
            $count++;
            $this->command->info("  {$slug}");
        }
        $this->command->info("Fiestas updated: {$count}");
    }

    /**
     * Rebuild one fiesta's blocks from a researched entry (also used by
     * tools/fiesta-research/apply.php for single fiestas). False when the
     * slug has no rg_fiestas row.
     */
    public function applyEntry(array $entry): bool
    {
        $fiesta = DB::table('rg_fiestas')->where('slug', (string) ($entry['slug'] ?? ''))->first();
        if (!$fiesta) return false;

        DB::transaction(function () use ($entry, $fiesta) {
            // Wipe existing blocks for this fiesta — every re-run is
            // a full rebuild, so the block stream stays canonical and
            // we never accumulate orphans from earlier seeds.
            DB::table('rg_content_blocks')
                ->where('owner_type', 'fiesta')
                ->where('owner_id', $fiesta->id)
                ->delete();

            $blocks = $this->buildBlocks($entry, $fiesta);
            $sortOrder = 1;
            foreach ($blocks as $block) {
                DB::table('rg_content_blocks')->insert([
                    'owner_type' => 'fiesta',
                    'owner_id' => $fiesta->id,
                    'sort_order' => $sortOrder++,
                    'block_type' => $block['type'],
                    'payload_json' => json_encode($block['payload'], JSON_UNESCAPED_UNICODE),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
        return true;
    }

    /**
     * Build the canonical block stream from a researched entry. Each
     * returned element is [type, payload], to be inserted in order.
     */
    private function buildBlocks(array $entry, object $fiesta): array
    {
        $blocks = [];
        // older entries carry the two characters "\n" instead of real line breaks
        array_walk_recursive($entry, function (&$v) {
            if (is_string($v)) $v = str_replace(['\r\n', '\n'], "\n", $v);
        });
        // headings use the name without its bracketed part ("Hala Bira", not "Hala Bira (Boracay Ati-Atihan)")
        $hName = trim(preg_replace('~\s*\([^)]*\)~', '', (string) $fiesta->name)) ?: $fiesta->name;
        $fiesta = clone $fiesta;
        $fiesta->name = $hName;
        // one named town (not "Various towns", "Glan + Alabel" or empty)
        $oneTown = trim((string) $fiesta->city_or_town) !== '' && !str_contains((string) $fiesta->city_or_town, '+') && !preg_match('~^various\b~i', (string) $fiesta->city_or_town);

        // 1. Section header — name + date_label
        $blocks[] = ['type' => 'section_header', 'payload' => [
            'heading' => $fiesta->name . ' at a glance',
            'subtitle' => trim(implode(' · ', array_filter([
                $fiesta->date_label,
                $fiesta->city_or_town . ($fiesta->province ? ', ' . $fiesta->province : ''),
            ]))),
        ]];

        // 2. Short version (the first paragraph of place_intro is the TLDR card)
        $intro = trim((string) ($entry['place_intro'] ?? ''));
        $introParas = $intro !== '' ? array_values(array_filter(array_map('trim', preg_split('~\n\s*\n~', $intro)))) : [];
        if ($introParas) {
            $blocks[] = ['type' => 'short_version', 'payload' => [
                'eyebrow' => 'The short version',
                'body' => $introParas[0],
                'accent_color' => 'amber',
            ]];
        }

        // 3. Facts list
        $facts = $entry['facts'] ?? [];
        if ($facts) {
            $blocks[] = ['type' => 'facts_list', 'payload' => [
                'heading' => '',
                'cards' => array_map(fn ($f) => [
                    'icon' => $f['icon'] ?? 'info',
                    'color' => $f['color'] ?? 'amber',
                    'label' => $f['label'] ?? '',
                    'big' => $f['big'] ?? '',
                    'detail' => $f['detail'] ?? '',
                ], $facts),
            ]];
        }

        // 3b. The rest of place_intro, under its own heading
        if (count($introParas) > 1) {
            $blocks[] = ['type' => 'text_section', 'payload' => [
                'heading' => 'What to expect at ' . $fiesta->name,
                'heading_level' => 'h2',
                'anchor' => 'what-to-expect',
                'body' => implode("\n\n", array_slice($introParas, 1)),
            ]];
        }

        // 4. Why go
        $whyGo = trim((string) ($entry['why_go'] ?? ''));
        if ($whyGo !== '') {
            $blocks[] = ['type' => 'text_section', 'payload' => [
                'heading' => $entry['headings']['why_go'] ?? ('Why ' . $fiesta->name . ' is worth the trip'),
                'heading_level' => 'h2',
                'anchor' => 'why-go',
                'body' => $whyGo,
            ]];
        }

        // 5. What unique
        $whatUnique = trim((string) ($entry['what_unique'] ?? ''));
        if ($whatUnique !== '') {
            $blocks[] = ['type' => 'text_section', 'payload' => [
                'heading' => $entry['headings']['what_unique'] ?? ('What makes ' . $fiesta->name . ' different'),
                'heading_level' => 'h2',
                'anchor' => 'what-unique',
                'body' => $whatUnique,
            ]];
        }

        // 6. Place history — origin / founding / cultural roots
        $history = $entry['history'] ?? [];
        $sources = array_values(array_filter((array) ($entry['sources'] ?? []), fn ($s) => !empty($s['url']) && preg_match('~^https?://~', (string) $s['url'])));
        if (!empty($history['body']) && empty($history['citation_url']) && $sources) {
            $history['citation_label'] = $sources[0]['publisher'] ?? $sources[0]['title'] ?? '';
            $history['citation_url'] = $sources[0]['url'];
        }
        if (!empty($history['body'])) {
            $blocks[] = ['type' => 'place_history', 'payload' => [
                'eyebrow' => 'Festival history',
                'heading' => $history['heading'] ?? ('How ' . $fiesta->name . ' began'),
                'body' => $history['body'],
                'founded' => $history['founded'] ?? '',
                'citation_label' => $history['citation_label'] ?? '',
                'citation_url' => $history['citation_url'] ?? '',
            ]];
        }

        // 7. Attractions = key events
        $events = $entry['key_events'] ?? [];
        if ($events) {
            $blocks[] = ['type' => 'attractions', 'payload' => [
                'heading' => $entry['headings']['key_events'] ?? ('Highlights at ' . $fiesta->name),
                'intro' => '',
                'items' => array_map(fn ($e) => [
                    'name' => $e['name'] ?? '',
                    'short' => '',
                    'blurb' => $e['blurb'] ?? '',
                    'image' => '',
                    'images' => [],
                    'url' => '',
                ], $events),
            ]];
        }

        // 8. Local tip
        $tip = trim((string) ($entry['tip'] ?? ''));
        if ($tip !== '') {
            $blocks[] = ['type' => 'local_tip', 'payload' => [
                'eyebrow' => 'Local tip from ' . ($oneTown ? $fiesta->city_or_town : ($fiesta->province ?: 'a regular')),
                'body' => $tip,
                'color' => 'amber',
            ]];
        }

        // 9. Tag pills
        $tags = $entry['tags'] ?? [];
        if ($tags) {
            $palettes = ['amber', 'rose', 'emerald', 'indigo', 'pink', 'cyan', 'violet', 'slate'];
            $items = [];
            foreach (array_values($tags) as $i => $t) {
                $items[] = ['text' => $t, 'color' => $palettes[$i % count($palettes)]];
            }
            $blocks[] = ['type' => 'tag_pills', 'payload' => [
                'label' => 'Themes', 'items' => $items,
            ]];
        }

        // 10. Map embed — derived from city + province (the province alone for "Various" or "Glan + Alabel")
        $place = trim(($oneTown ? $fiesta->city_or_town . ', ' : '') . ($fiesta->province ?? ''), ', ');
        if ($place !== '') {
            $blocks[] = ['type' => 'map_embed', 'payload' => [
                'heading' => 'Where ' . $fiesta->name . ' happens',
                'embed_url' => 'https://www.google.com/maps?q=' . rawurlencode($place . ', Philippines') . '&output=embed',
                'height' => 420,
            ]];
        }

        // 11. External links: the sources the entry was written from, else search shortcuts for verification
        if ($sources) {
            $colors = ['blue', 'emerald', 'slate', 'amber'];
            $items = [];
            foreach (array_slice($sources, 0, 6) as $i => $s) {
                $items[] = [
                    'name' => trim((string) ($s['publisher'] ?? '')) ?: (string) parse_url($s['url'], PHP_URL_HOST),
                    'url' => $s['url'],
                    'color' => $colors[$i % count($colors)],
                    'blurb' => trim((string) ($s['title'] ?? '')),
                ];
            }
            $blocks[] = ['type' => 'external_guides', 'payload' => [
                'heading' => 'Sources and further reading',
                'intro' => 'Dates and programs change from year to year. Check the latest schedule with the organizers before you go.',
                'footnote' => 'External links open in a new tab. We do not get paid for clicks.',
                'items' => $items,
            ]];
        } else {
            $blocks[] = ['type' => 'external_guides', 'payload' => [
                'heading' => 'Plan + cross-check ' . $fiesta->name,
                'intro' => '',
                'footnote' => 'External links open in a new tab. We do not get paid for clicks.',
                'items' => [
                    ['name' => 'Google search', 'url' => 'https://www.google.com/search?q=' . rawurlencode($fiesta->name . ' ' . ($fiesta->city_or_town ?? '') . ' schedule'), 'color' => 'blue', 'blurb' => ''],
                    ['name' => 'Department of Tourism', 'url' => 'https://philippines.travel/?search=' . rawurlencode($fiesta->name), 'color' => 'emerald', 'blurb' => ''],
                    ['name' => 'Wikipedia', 'url' => 'https://en.wikipedia.org/wiki/Special:Search?search=' . rawurlencode($fiesta->name), 'color' => 'slate', 'blurb' => ''],
                    ['name' => 'Facebook page search', 'url' => 'https://www.facebook.com/search/pages/?q=' . rawurlencode($fiesta->name), 'color' => 'blue', 'blurb' => ''],
                ],
            ]];
        }

        // 12. Author byline
        $blocks[] = ['type' => 'author', 'payload' => [
            'eyebrow' => 'Written by',
            'name' => 'Tourist Guide PH Editorial',
            'role' => 'DIY travel writers, Philippines',
            'bio' => 'Our small team writes about resorts, food finds, and the year-round fiesta calendar across the Philippines.',
            'avatar' => '',
            'links' => [],
            'more_url' => '/philippine-fiestas-festivals-guide',
            'more_label' => 'See more Philippine fiestas',
        ]];

        return $blocks;
    }
}
