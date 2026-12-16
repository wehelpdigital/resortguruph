<?php
/**
 * Apply researched "where" lists and prose edits to the hub item files (brief: WHERE.md).
 *
 *   php tools/hub-items/apply_where.php out.json [out2.json ...] [--apply]
 *
 * Dry run by default. Each item is checked (known hub and slug, three or more entries with a
 * place and a note, house style in every new text, each edit's text found exactly once in its
 * field) and held with its problems listed when something is wrong. --apply writes the hub files
 * (4-space JSON, as they are) and saves the old items to storage/app/content-backups/.
 */
$args = array_slice($argv, 1);
$apply = in_array('--apply', $args, true);
$files = array_values(array_filter($args, fn ($a) => $a !== '--apply'));
if (!$files) { fwrite(STDERR, "usage: php tools/hub-items/apply_where.php out.json [...] [--apply]\n"); exit(1); }

$root = dirname(__DIR__, 2);
const BANNED = ['delve', 'tapestry', 'vibrant', 'bustling', 'nestled', 'embark', 'unveil', 'unlock', 'elevate', 'realm',
    'breathtaking', 'plethora', 'myriad', 'robust', 'seamless', 'leverage', 'dive into', 'hidden gem', 'must-visit',
    'must-try', 'testament to', 'rich history', 'steeped in', 'in conclusion', 'whether you'];

function lint(string $field, string $t): array
{
    $bad = [];
    if (preg_match('~[\x{2013}\x{2014}]|--~u', $t)) $bad[] = "$field: long dash";
    if (str_contains($t, '!')) $bad[] = "$field: exclamation point";
    if (preg_match('~₱|\bPHP\s?\d|\bpesos?\b|\bP\d[\d,]*(\.\d\d)?\b~u', $t)) $bad[] = "$field: price";
    if (preg_match('~\bwikipedia\b~i', $t)) $bad[] = "$field: names Wikipedia";
    $low = mb_strtolower(preg_replace('~\brobusta\b~i', '', $t));
    foreach (BANNED as $w) if (preg_match('~\b' . preg_quote($w, '~') . '~u', $low)) $bad[] = "$field: \"$w\"";
    return $bad;
}

/** A reference into an item: "intro", "sections.2.body", "faq.0.a", "tips.1". */
function &fieldRef(array &$item, string $path)
{
    $null = null;
    $ref = &$item;
    foreach (explode('.', $path) as $k) {
        if (!is_array($ref)) return $null;
        $k = ctype_digit($k) ? (int) $k : $k;
        if (!array_key_exists($k, $ref)) return $null;
        $ref = &$ref[$k];
    }
    return $ref;
}

$hubs = [];
$stats = ['changed' => 0, 'unchanged' => 0, 'held' => 0];
$backup = [];
foreach ($files as $file) {
    $entries = json_decode((string) file_get_contents($file), true);
    if (!is_array($entries)) { fwrite(STDERR, "$file: not a JSON array\n"); exit(1); }
    foreach ($entries as $e) {
        $hub = (string) ($e['hub'] ?? '');
        $slug = (string) ($e['slug'] ?? '');
        if (!in_array($hub, ['activities', 'buys', 'cultures', 'foods'], true)) { echo "  ?? $hub/$slug: unknown hub\n"; $stats['held']++; continue; }
        $hubs[$hub] ??= json_decode((string) file_get_contents("$root/database/data/hub_items/$hub.json"), true);
        if (!isset($hubs[$hub][$slug]) || !is_array($hubs[$hub][$slug])) { echo "  ?? $hub/$slug: no such item\n"; $stats['held']++; continue; }
        if (!empty($e['unchanged'])) { $stats['unchanged']++; continue; }

        $item = $hubs[$hub][$slug];
        $old = $item;
        $bad = [];
        $log = [];

        if (isset($e['where'])) {
            $where = [];
            foreach ((array) $e['where'] as $i => $w) {
                $place = trim((string) ($w['place'] ?? ''));
                $note = trim((string) ($w['note'] ?? ''));
                if ($place === '' || $note === '') { $bad[] = "where.$i: empty place or note"; continue; }
                $was = null;
                foreach ($old['where'] ?? [] as $ow) if (($ow['place'] ?? '') === $place && ($ow['note'] ?? '') === $note) $was = true;
                if (!$was) {
                    $bad = array_merge($bad, lint("where.$i.place", $place), lint("where.$i.note", $note));
                    $log[] = "      + $place: $note";
                }
                $where[] = ['place' => $place, 'note' => $note];
            }
            // At least three, or as many as the item had before when that was fewer.
            if (count($where) < min(3, max(1, count($old['where'] ?? [])))) $bad[] = 'fewer than three entries';
            $places = array_map(fn ($w) => mb_strtolower($w['place']), $where);
            if (count($places) !== count(array_unique($places))) $bad[] = 'the same place twice';
            foreach ($old['where'] ?? [] as $ow) {
                $kept = false;
                foreach ($where as $w) if ($w['place'] === ($ow['place'] ?? '')) $kept = true;
                if (!$kept) $log[] = "      - {$ow['place']}";
            }
            $item['where'] = $where;
        }

        foreach ((array) ($e['edits'] ?? []) as $x) {
            $path = (string) ($x['field'] ?? '');
            $find = (string) ($x['find'] ?? '');
            $rep = (string) ($x['replace'] ?? '');
            if (!preg_match('~^(intro|sections\.\d+\.(body|heading)|tips\.\d+|faq\.\d+\.(q|a))$~', $path)) { $bad[] = "edit $path: unknown field"; continue; }
            $ref = &fieldRef($item, $path);
            if (!is_string($ref)) { $bad[] = "edit $path: no such field"; unset($ref); continue; }
            if ($find === '' || substr_count($ref, $find) !== 1) { $bad[] = "edit $path: text found " . ($find === '' ? 0 : substr_count($ref, $find)) . ' times'; unset($ref); continue; }
            $bad = array_merge($bad, lint("edit $path", $rep));
            $ref = str_replace($find, $rep, $ref);
            unset($ref);
            $log[] = "      ~ $path: \"" . mb_substr($find, 0, 60) . '" -> "' . mb_substr($rep, 0, 90) . '"';
        }

        foreach ((array) ($e['sources_add'] ?? []) as $u) {
            $u = trim((string) $u);
            if (!preg_match('~^https?://~', $u)) { $bad[] = "source $u: not a URL"; continue; }
            if (!in_array($u, $item['sources'] ?? [], true)) { $item['sources'][] = $u; $log[] = "      s $u"; }
        }

        if ($bad) {
            echo "  HELD  $hub/$slug: " . implode('; ', array_unique($bad)) . "\n";
            $stats['held']++;
            continue;
        }
        if ($item === $old) { $stats['unchanged']++; continue; }
        echo "  ok    $hub/$slug\n" . implode("\n", $log) . "\n";
        if (!empty($e['notes'])) echo "      note: {$e['notes']}\n";
        $backup[$hub][$slug] = $old;
        $hubs[$hub][$slug] = $item;
        $stats['changed']++;
    }
}

if ($apply && $backup) {
    $dir = "$root/storage/app/content-backups";
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    $b = "$dir/hub-where-" . date('Ymd-His') . '.json';
    file_put_contents($b, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
    foreach (array_keys($backup) as $hub) {
        file_put_contents("$root/database/data/hub_items/$hub.json", json_encode($hubs[$hub], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
    }
    echo "backup: $b\n";
}
echo json_encode($stats) . ($apply ? '' : ' (dry run, --apply to write)') . "\n";
