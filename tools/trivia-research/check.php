<?php
/**
 * Checks trivia page files (the brief: TRIVIA.md) before they go into database/data/trivia:
 * house style (dashes, exclamation points, prices, banned words), meta lengths, and that every
 * item cites a listed source.
 *
 *   php tools/trivia-research/check.php file.json [...]
 */
$banned = ['delve', 'tapestry', 'vibrant', 'bustling', 'nestled', 'embark', 'unveil', 'unlock', 'elevate', 'realm', 'breathtaking',
    'plethora', 'myriad', 'robust', 'seamless', 'leverage', 'dive into', 'hidden gem', 'must-visit', 'must-try', 'picture this',
    'in conclusion', 'whether you\'re', 'whether you are'];
$bad = 0;
foreach (array_slice($argv, 1) as $file) {
    $p = json_decode((string) file_get_contents($file), true);
    if (!is_array($p)) { echo "$file: BAD JSON (" . json_last_error_msg() . ")\n"; $bad++; continue; }
    $issues = [];
    // _hub.json is the main page's text: no sections or sources of its own
    $required = str_starts_with(basename($file), '_') ? ['h1', 'meta_title', 'meta_description', 'intro']
        : ['slug', 'h1', 'meta_title', 'meta_description', 'card_title', 'card_blurb', 'intro', 'sections', 'sources'];
    foreach ($required as $k) if (empty($p[$k])) $issues[] = "missing $k";
    $mt = mb_strlen((string) ($p['meta_title'] ?? ''));
    $md = mb_strlen((string) ($p['meta_description'] ?? ''));
    if ($mt < 45 || $mt > 62) $issues[] = "meta_title $mt chars";
    if ($md < 115 || $md > 158) $issues[] = "meta_description $md chars";
    $texts = [];
    array_walk_recursive($p, function ($v, $k) use (&$texts) {
        if (is_string($v) && !in_array($k, ['url', 'photo', 'slug', 'style', 'kind'], true)) $texts[] = $v;
    });
    $all = implode("\n", $texts);
    if (preg_match('~[—–]~u', $all, $m)) $issues[] = 'em/en dash';
    if (preg_match('~\s--\s|\w--\w~', $all)) $issues[] = 'double hyphen';
    if (str_contains($all, '!')) $issues[] = 'exclamation point';
    if (preg_match('~₱|\bPHP\s?\d|\d[\d,]*\s*(pesos?|php)\b|\bP\d{2,}\b|US\$|\$\d~i', $all, $m)) $issues[] = 'price: ' . $m[0];
    foreach ($banned as $b) if (preg_match('~\b' . preg_quote($b, '~') . '~i', $all)) $issues[] = "banned: $b";
    $nSrc = count($p['sources'] ?? []);
    $items = 0;
    foreach ($p['sections'] ?? [] as $s) {
        foreach ($s['items'] ?? [] as $it) {
            $items++;
            $ns = (array) ($it['source'] ?? []);
            if (!$ns) $issues[] = 'no source on "' . ($it['name'] ?? '?') . '"';
            foreach ($ns as $n) if (!is_int($n) || $n < 1 || $n > $nSrc) $issues[] = 'bad source on "' . ($it['name'] ?? '?') . '"';
        }
    }
    foreach ($p['sources'] ?? [] as $i => $s) if (empty($s['url']) || !preg_match('~^https?://~', $s['url'])) $issues[] = 'source ' . ($i + 1) . ' has no URL';
    printf("%s: %d sections, %d items, %d sources, %d faq%s\n", basename($file), count($p['sections'] ?? []), $items, $nSrc, count($p['faq'] ?? []), $issues ? "\n  " . implode("\n  ", array_unique($issues)) : '');
    if ($issues) $bad++;
}
exit($bad ? 1 : 0);
