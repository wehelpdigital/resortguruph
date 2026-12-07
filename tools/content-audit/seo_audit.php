<?php
/**
 * Read-only on-page SEO audit of every URL in the local sitemap. Fetches each page (cached, gzip,
 * so a rerun parses without refetching), then records title / meta description length, H1 count,
 * heading order, the page's primary keyword and where it appears (title, H1, first 100 words, an H2,
 * meta description), keyword density, word count, internal links in and out, orphan pages,
 * duplicate and near-duplicate titles / H1s / descriptions, canonical and robots tags, keyword
 * cannibalization groups and internal links that point outside the sitemap (broken or redirected).
 * Writes nothing to the DB.
 *
 *   php tools/content-audit/seo_audit.php --out=DIR [--base=http://resortguruph.test] [--conc=6]
 *        [--refetch] [--refetch-match=REGEX] [--limit=N] [--no-targets]
 *
 * Output in DIR: pages.json (every field), pages.csv (one row a page), report.md (counts and the
 * worst offenders), issues/*.csv (one file an issue), cache/ (fetched pages).
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

ini_set('memory_limit', '2048M');
$opt = [];
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('~^--([a-z-]+)(?:=(.*))?$~', $a, $m)) $opt[$m[1]] = $m[2] ?? true;
}
$out = rtrim((string) ($opt['out'] ?? storage_path('app/seo-audit')), '/\\');
$base = rtrim((string) ($opt['base'] ?? 'http://resortguruph.test'), '/');
$conc = max(1, (int) ($opt['conc'] ?? 6));
$host = parse_url($base, PHP_URL_HOST);
@mkdir("$out/cache", 0775, true);
@mkdir("$out/issues", 0775, true);
$brand = 'Tourist Guide Ph';

const STOP = ['in', 'the', 'a', 'an', 'of', 'at', 'to', 'for', 'and', 'on', 'near', 'with', 'from', 'by', 'is', 'are', 'or', 'ng', 'sa'];
// words that do not change what a search is about (cannibalization key)
const MODS = ['best', 'top', 'affordable', 'cheap', 'cheapest', 'good', 'famous', 'nice', 'list', 'popular', 'new', 'guide', 'philippines', 'me'];

// the search each fixed page is built for (the rest take it from rg_keywords or their title)
const SET_KW = [
    '/' => 'philippines travel guide',
    '/tourist-spots-destinations-philippines' => 'tourist spots in the philippines',
    '/philippine-tourist-activities-adventures-what-to-do' => 'things to do in the philippines',
    '/filipino-food-dishes-what-to-eat' => 'filipino food',
    '/philippine-souvenirs-pasalubong-what-to-buy' => 'philippine pasalubong',
    '/philippine-tribes-ethnic-groups-cultures-to-meet' => 'philippine ethnic groups',
    '/philippine-fiestas-festivals-guide' => 'philippine festivals',
    '/blog' => 'philippines travel blog',
    '/travel-essentials' => 'philippines travel essentials',
    '/about-tourist-guide-ph' => 'tourist guide ph',
];
// utility pages: no keyword or length-of-text checks
const UTILITY = ['/contact', '/terms', '/privacy'];

// ---------------------------------------------------------------- helpers
function normText(string $s): string
{
    $s = html_entity_decode($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = strtr($s, ['ñ' => 'n', 'Ñ' => 'n', 'é' => 'e', 'á' => 'a', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', '’' => "'", '‘' => "'"]);
    $s = mb_strtolower($s);
    $s = preg_replace("~'s\b~u", 's', $s);
    $s = preg_replace('~[^\p{L}\p{N}]+~u', ' ', $s);
    return trim(preg_replace('~\s+~', ' ', $s));
}
function stem(string $w): string
{
    if (mb_strlen($w) > 4 && str_ends_with($w, 'ies')) return mb_substr($w, 0, -3) . 'y';
    if (mb_strlen($w) > 4 && preg_match('~(ches|shes|sses|xes)$~', $w)) return mb_substr($w, 0, -2);
    if (mb_strlen($w) > 3 && str_ends_with($w, 's') && !str_ends_with($w, 'ss')) return mb_substr($w, 0, -1);
    return $w;
}
function tokens(string $s): array
{
    $n = normText($s);
    return $n === '' ? [] : explode(' ', $n);
}
function contentStems(string $s): array
{
    return array_values(array_unique(array_map('stem', array_diff(tokens($s), STOP))));
}
/** Regex that matches the phrase in normalized text, plural-insensitive per word. */
function phraseRx(string $phrase): ?string
{
    $t = tokens($phrase);
    if (!$t) return null;
    $parts = array_map(function ($w) {
        $s = stem($w);
        $q = preg_quote($s, '~');
        if (str_ends_with($s, 'y') && mb_strlen($s) > 3) return '(?:' . $q . '|' . preg_quote(mb_substr($s, 0, -1), '~') . 'ies)';
        return $q . '(?:s|es)?';
    }, $t);
    return '~\b' . implode(' ', $parts) . '\b~u';
}
function hasExact(string $text, ?string $rx): bool
{
    return $rx !== null && preg_match($rx, normText($text)) === 1;
}
/** Every content word of the keyword appears in the text (plural-insensitive). */
function hasLoose(string $text, array $kwStems): bool
{
    if (!$kwStems) return false;
    $have = array_flip(array_map('stem', tokens($text)));
    foreach ($kwStems as $s) if (!isset($have[$s])) return false;
    return true;
}
function normPath(string $href, string $pagePath, string $host): ?array
{
    $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($href === '' || $href[0] === '#' || preg_match('~^(mailto|tel|javascript|data|sms|whatsapp|viber|fb-messenger):~i', $href)) return null;
    $query = '';
    if (preg_match('~^(https?:)?//([^/]+)(.*)$~i', $href, $m)) {
        $h = strtolower(preg_replace('~:\d+$~', '', $m[2]));
        if ($h !== $host) return ['ext' => true];
        $href = $m[3] === '' ? '/' : $m[3];
    } elseif (preg_match('~^[a-z][a-z0-9+.-]*:~i', $href)) {
        return null;
    } elseif ($href[0] !== '/' && $href[0] !== '?') {
        $href = rtrim(dirname($pagePath), '/') . '/' . $href;
    } elseif ($href[0] === '?') {
        $href = $pagePath . $href;
    }
    $href = preg_replace('~#.*$~', '', $href);
    if (str_contains($href, '?')) { [$href, $query] = explode('?', $href, 2); }
    $path = rawurldecode($href);
    if ($path !== '/') $path = rtrim($path, '/');
    if ($path === '') $path = '/';
    if (preg_match('~\.(jpe?g|png|gif|webp|svg|avif|pdf|mp4|webm|ico|css|js|woff2?|zip|txt)$~i', $path)) return null;
    if (str_starts_with($path, '/storage/') || str_starts_with($path, '/vendor/') || str_starts_with($path, '/images/')) return null;
    parse_str($query, $q);
    return ['ext' => false, 'path' => $path, 'page' => isset($q['page']) ? (int) $q['page'] : 0];
}
function csvOut(string $file, array $header, array $rows): void
{
    $fh = fopen($file, 'w');
    fwrite($fh, "\xEF\xBB\xBF");
    fputcsv($fh, $header);
    foreach ($rows as $r) fputcsv($fh, array_map(fn ($v) => is_bool($v) ? ($v ? 'yes' : 'no') : (is_array($v) ? implode(' | ', $v) : $v), $r));
    fclose($fh);
}

// ---------------------------------------------------------------- fetch
function cacheFile(string $out, string $url): string { return "$out/cache/" . sha1($url) . '.gz'; }
function fetchAll(array $urls, string $out, int $conc, bool $force, ?string $forceRx): array
{
    $todo = [];
    foreach ($urls as $u) {
        $f = cacheFile($out, $u);
        $path = parse_url($u, PHP_URL_PATH) ?: '/';
        if ($force || ($forceRx && preg_match($forceRx, $path . (parse_url($u, PHP_URL_QUERY) ? '?' . parse_url($u, PHP_URL_QUERY) : ''))) || !is_file($f)) $todo[] = $u;
    }
    $n = count($todo); $done = 0; $t0 = microtime(true);
    if ($n) fwrite(STDERR, "fetching $n pages ($conc at a time)\n");
    $mh = curl_multi_init();
    $active = [];
    $queue = $todo;
    $add = function () use (&$queue, &$active, $mh) {
        $u = array_shift($queue);
        $ch = curl_init($u);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 120, CURLOPT_ENCODING => '', CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; rg-seo-audit/1.0)']);
        curl_multi_add_handle($mh, $ch);
        $active[(int) $ch] = [$ch, $u];
    };
    while ($queue && count($active) < $conc) $add();
    do {
        curl_multi_exec($mh, $running);
        curl_multi_select($mh, 1.0);
        while ($info = curl_multi_info_read($mh)) {
            $ch = $info['handle'];
            [, $u] = $active[(int) $ch];
            $raw = (string) curl_multi_getcontent($ch);
            $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $hdr = substr($raw, 0, $hs);
            $body = substr($raw, $hs);
            $headers = [];
            foreach (preg_split('~\r?\n~', $hdr) as $line) if (preg_match('~^([A-Za-z-]+):\s*(.*)$~', $line, $m)) $headers[strtolower($m[1])] = trim($m[2]);
            $rec = ['url' => $u, 'status' => $code, 'time' => curl_getinfo($ch, CURLINFO_TOTAL_TIME),
                'x_robots' => $headers['x-robots-tag'] ?? '', 'location' => $headers['location'] ?? '', 'html' => $body];
            file_put_contents(cacheFile($GLOBALS['out'], $u), gzencode(json_encode($rec, JSON_INVALID_UTF8_SUBSTITUTE), 6));
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
            unset($active[(int) $ch]);
            $done++;
            if ($done % 50 === 0) fwrite(STDERR, sprintf("  %d/%d (%.0fs)\n", $done, $n, microtime(true) - $t0));
            if ($queue) $add();
        }
    } while ($running || $active);
    curl_multi_close($mh);
    return $todo;
}
function loadRec(string $out, string $url): ?array
{
    $f = cacheFile($out, $url);
    if (!is_file($f)) return null;
    return json_decode(gzdecode(file_get_contents($f)), true);
}

// ---------------------------------------------------------------- parse
/** Text of an element with a space between child elements ("7,641 islands.<br>One guide" reads as two words). */
function innerText(DOMNode $n): string
{
    $parts = [];
    $rec = function (DOMNode $x) use (&$rec, &$parts) {
        foreach ($x->childNodes as $c) {
            if ($c instanceof DOMText) { $parts[] = $c->nodeValue; continue; }
            if (!($c instanceof DOMElement)) continue;
            $t = strtolower($c->tagName);
            if (in_array($t, ['script', 'style', 'svg', 'template', 'noscript'], true)) continue;
            $inline = in_array($t, ['em', 'strong', 'b', 'i', 'a', 'abbr', 'small', 'mark', 'sup', 'sub', 'u'], true);
            if (!$inline) $parts[] = ' ';
            $rec($c);
            if (!$inline) $parts[] = ' ';
        }
    };
    $rec($n);
    $s = trim(preg_replace('~\s+~u', ' ', implode('', $parts)));
    return preg_replace('~\s+([,.;:!?])~u', '$1', $s);
}
function hasClass(DOMElement $e, string $c): bool
{
    return in_array($c, preg_split('~\s+~', (string) $e->getAttribute('class')), true);
}
function parsePage(string $html, string $path, string $host): array
{
    $r = ['title' => '', 'titles' => 0, 'desc' => null, 'descs' => 0, 'canonical' => null, 'robots' => '', 'headings' => [],
        'links' => [], 'mainText' => '', 'afterH1' => '', 'imgNoAlt' => 0, 'imgEmptyAlt' => 0, 'imgs' => 0, 'ogTitle' => ''];
    if (trim($html) === '') return $r;
    // libxml's HTML4 parser ends a script at the first "</" inside it ('</div>' in a JS string), which
    // spills script text into the page: take scripts and styles out first
    $html = preg_replace(['~<script\b[^>]*>.*?</script\s*>~is', '~<style\b[^>]*>.*?</style\s*>~is'], '', $html);
    $doc = new DOMDocument();
    libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?>' . $html, LIBXML_NOWARNING | LIBXML_NOERROR | LIBXML_COMPACT | LIBXML_PARSEHUGE);
    libxml_clear_errors();
    $xp = new DOMXPath($doc);
    foreach ($xp->query('//head/title | //title') as $i => $t) { if ($i === 0) $r['title'] = trim(preg_replace('~\s+~u', ' ', $t->textContent)); $r['titles']++; }
    foreach ($xp->query('//meta[@name="description"]') as $i => $m) { if ($i === 0) $r['desc'] = trim(preg_replace('~\s+~u', ' ', $m->getAttribute('content'))); $r['descs']++; }
    foreach ($xp->query('//link[@rel="canonical"]') as $l) { $r['canonical'] = trim($l->getAttribute('href')); break; }
    foreach ($xp->query('//meta[@name="robots"]') as $m) { $r['robots'] = trim($m->getAttribute('content')); break; }
    foreach ($xp->query('//meta[@property="og:title"]') as $m) { $r['ogTitle'] = trim($m->getAttribute('content')); break; }
    $body = $xp->query('//body')->item(0);
    if (!$body) return $r;

    $main = []; $after = []; $seenH1 = false;
    $skipTags = ['script' => 1, 'style' => 1, 'noscript' => 1, 'template' => 1, 'svg' => 1, 'iframe' => 1, 'select' => 1, 'button' => 1, 'form' => 1, 'dialog' => 1];
    $blockTags = ['p' => 1, 'div' => 1, 'li' => 1, 'h1' => 1, 'h2' => 1, 'h3' => 1, 'h4' => 1, 'h5' => 1, 'h6' => 1, 'br' => 1, 'td' => 1, 'th' => 1,
        'section' => 1, 'article' => 1, 'figcaption' => 1, 'dd' => 1, 'dt' => 1, 'blockquote' => 1, 'tr' => 1, 'header' => 1, 'footer' => 1, 'a' => 1, 'span' => 0];
    $walk = function (DOMNode $n, array $ctx) use (&$walk, &$r, &$main, &$after, &$seenH1, $skipTags, $blockTags, $path, $host) {
        foreach ($n->childNodes as $c) {
            if ($c instanceof DOMText) {
                if ($ctx['main'] && !$ctx['skip'] && !$ctx['nav']) {
                    $main[] = $c->nodeValue;
                    if ($seenH1 && !$ctx['inH1']) $after[] = $c->nodeValue;
                }
                continue;
            }
            if (!($c instanceof DOMElement)) continue;
            $tag = strtolower($c->tagName);
            $cc = $ctx;
            if (isset($skipTags[$tag])) $cc['skip'] = true;
            if ($c->hasAttribute('hidden') || ($c->getAttribute('aria-hidden') === 'true' && $tag !== 'span' && $tag !== 'i')) $cc['skip'] = true;
            if ($tag === 'main') $cc['main'] = true;
            if ($tag === 'nav') { $cc['nav'] = true; if (stripos($c->getAttribute('aria-label'), 'breadcrumb') !== false || hasClass($c, 'pk-crumbs')) $cc['crumb'] = true; }
            if ($tag === 'aside' && hasClass($c, 'pk-aside')) $cc['nav'] = true;
            if (preg_match('~^h([1-6])$~', $tag, $m) && !$ctx['skip']) {
                $txt = innerText($c);
                if ($txt === '') foreach ($c->getElementsByTagName('img') as $im) $txt .= trim($im->getAttribute('alt'));
                $r['headings'][] = ['l' => (int) $m[1], 't' => $txt, 'main' => $ctx['main'] && !$ctx['nav']];
                if ($m[1] === '1' && $ctx['main']) { $cc['inH1'] = true; }
            }
            if ($tag === 'a' && $c->hasAttribute('href') && !$ctx['skip']) {
                $np = normPath($c->getAttribute('href'), $path, $host);
                if ($np && !$np['ext']) {
                    $region = $ctx['crumb'] ? 'crumb' : (($ctx['main'] && !$ctx['nav']) ? 'main' : ($ctx['main'] ? 'mainnav' : 'chrome'));
                    $r['links'][] = ['p' => $np['path'], 'pg' => $np['page'], 'r' => $region, 'a' => trim(preg_replace('~\s+~u', ' ', $c->textContent))];
                }
            }
            if ($tag === 'img' && $ctx['main'] && !$ctx['skip']) {
                $r['imgs']++;
                if (!$c->hasAttribute('alt')) $r['imgNoAlt']++;
                elseif (trim($c->getAttribute('alt')) === '' && $c->getAttribute('role') !== 'presentation' && $c->getAttribute('aria-hidden') !== 'true') $r['imgEmptyAlt']++;
            }
            $isBlock = !empty($blockTags[$tag]);
            if ($isBlock && $ctx['main']) { $main[] = ' '; if ($seenH1) $after[] = ' '; }
            $walk($c, $cc);
            if ($isBlock && $ctx['main']) { $main[] = ' '; if ($seenH1) $after[] = ' '; }
            if ($tag === 'h1' && $ctx['main']) $seenH1 = true;
        }
    };
    $walk($body, ['main' => false, 'skip' => false, 'nav' => false, 'crumb' => false, 'inH1' => false]);
    $r['mainText'] = trim(preg_replace('~\s+~u', ' ', implode('', $main)));
    $r['afterH1'] = trim(preg_replace('~\s+~u', ' ', implode('', $after)));
    if ($r['afterH1'] === '') $r['afterH1'] = $r['mainText'];
    return $r;
}

// ---------------------------------------------------------------- page types and keywords
$seo = DB::table('rg_seo_pages as p')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')
    ->where('p.is_published', 1)
    ->get(['p.id', 'p.slug', 'k.phrase', 'k.category', 'k.notes', 'k.cluster_tag', 'p.title as ptitle', 'p.h1', 'p.meta_title', 'p.meta_description'])
    ->keyBy(fn ($r) => '/' . $r->slug);
$blog = DB::table('rg_blog_posts')->where('status', 'published')->get(['id', 'slug', 'title', 'meta_title'])->keyBy(fn ($r) => '/blog/' . $r->slug);
$fiesta = DB::table('rg_fiestas')->where('is_published', 1)->get(['id', 'slug', 'name', 'city_or_town', 'province'])->keyBy(fn ($r) => '/fiestas/' . $r->slug);

/** The search a title targets: the part before the first colon / pipe / dash, without the brand. */
function titleKeyword(string $title, string $brand): string
{
    $t = preg_replace('~\s*[|·•–—]\s*' . preg_quote($brand, '~') . '\s*$~iu', '', $title);
    $t = preg_split('~\s*(?::|\||·|\s[-–—]\s|\?)\s*~u', $t)[0];
    $t = preg_replace('~\(.*?\)~', '', $t);
    $t = preg_replace('~^(the|a|an|our)\s+~i', '', trim($t));
    return mb_strtolower(trim($t));
}
function pageType(string $path, $seo, $blog, $fiesta): string
{
    if (isset($seo[$path])) {
        $k = $seo[$path];
        if (($k->notes ?? '') === 'town-research') return str_starts_with($path, '/tourist-spots-in-') ? 'town-or-province-guide' : 'research-guide';
        return $k->category === 'food' ? 'food-guide' : 'resort-guide';
    }
    if (isset($blog[$path])) return 'blog-post';
    if (isset($fiesta[$path])) return 'fiesta';
    if (str_starts_with($path, '/tourist-spots-destinations-philippines/')) return 'region';
    if (str_starts_with($path, '/travel-essentials')) return 'travel-essentials';
    if (str_starts_with($path, '/listing/')) return 'listing';
    if (in_array($path, ['/filipino-food-dishes-what-to-eat', '/philippine-souvenirs-pasalubong-what-to-buy', '/philippine-tourist-activities-adventures-what-to-do', '/philippine-tribes-ethnic-groups-cultures-to-meet'], true)) return 'hub';
    if (in_array($path, ['/about-tourist-guide-ph', '/contact', '/terms', '/privacy'], true)) return 'static';
    return 'index';
}

// ---------------------------------------------------------------- run
$sm = @file_get_contents("$base/sitemap.xml");
if (!$sm) { fwrite(STDERR, "cannot read $base/sitemap.xml\n"); exit(1); }
preg_match_all('~<loc>([^<]+)</loc>~', $sm, $m);
$urls = array_values(array_unique(array_map(fn ($u) => html_entity_decode($u), $m[1])));
// a sitemap index: read the child sitemaps
$child = array_filter($urls, fn ($u) => str_ends_with(parse_url($u, PHP_URL_PATH) ?? '', '.xml'));
foreach ($child as $c) {
    $x = @file_get_contents($c);
    if ($x && preg_match_all('~<loc>([^<]+)</loc>~', $x, $mm)) $urls = array_merge($urls, array_map('html_entity_decode', $mm[1]));
}
$urls = array_values(array_unique(array_filter($urls, fn ($u) => !str_ends_with(parse_url($u, PHP_URL_PATH) ?? '', '.xml'))));
// the sitemap may name the production host: audit the local copy of each path
$urls = array_map(fn ($u) => $base . (parse_url($u, PHP_URL_PATH) ?: '/'), $urls);
if (!empty($opt['limit'])) $urls = array_slice($urls, 0, (int) $opt['limit']);
fwrite(STDERR, count($urls) . " sitemap URLs\n");

$forceRx = !empty($opt['refetch-match']) ? '~' . str_replace('~', '\~', $opt['refetch-match']) . '~' : null;
fetchAll($urls, $out, $conc, !empty($opt['refetch']), $forceRx);

$pages = [];
$sitemapSet = [];
foreach ($urls as $u) $sitemapSet[parse_url($u, PHP_URL_PATH) ?: '/'] = true;
$extraSources = [];
$t0 = microtime(true);
foreach ($urls as $i => $u) {
    $path = parse_url($u, PHP_URL_PATH) ?: '/';
    $rec = loadRec($out, $u);
    if (!$rec) continue;
    $p = parsePage($rec['status'] == 200 ? $rec['html'] : '', $path, $host);
    $p['status'] = $rec['status'];
    $p['x_robots'] = $rec['x_robots'];
    $p['location'] = $rec['location'];
    $p['path'] = $path;
    $p['type'] = pageType($path, $seo, $blog, $fiesta);
    foreach ($p['links'] as $l) if ($l['pg'] > 1 && isset($sitemapSet[$l['p']])) $extraSources[$l['p'] . '?page=' . $l['pg']] = true;
    $pages[$path] = $p;
    if (($i + 1) % 200 === 0) fwrite(STDERR, sprintf("  parsed %d (%.0fs)\n", $i + 1, microtime(true) - $t0));
}
// pagination pages (blog page 2, 3...) are link sources too: fetch them, follow their own pager links
$extraParsed = [];
for ($round = 0; $round < 40 && $extraSources; $round++) {
    $batch = array_keys(array_diff_key($extraSources, $extraParsed));
    if (!$batch) break;
    $bu = array_map(fn ($s) => $base . $s, $batch);
    fetchAll($bu, $out, $conc, !empty($opt['refetch']), $forceRx ? '~.~' : null);
    foreach ($batch as $s) {
        $extraParsed[$s] = true;
        $rec = loadRec($out, $base . $s);
        if (!$rec || $rec['status'] != 200) continue;
        [$sp] = explode('?', $s);
        $pp = parsePage($rec['html'], $sp, $host);
        $pages[$s] = ['path' => $s, 'type' => 'pager', 'links' => $pp['links'], 'status' => 200, 'pager' => true];
        foreach ($pp['links'] as $l) if ($l['pg'] > 1 && isset($sitemapSet[$l['p']]) && !isset($extraSources[$l['p'] . '?page=' . $l['pg']])) $extraSources[$l['p'] . '?page=' . $l['pg']] = true;
    }
}

// keywords
foreach ($pages as $path => &$p) {
    if (!empty($p['pager'])) continue;
    if (isset($seo[$path])) { $p['kw'] = mb_strtolower(trim($seo[$path]->phrase)); $p['kwSource'] = 'rg_keywords'; }
    elseif (isset($fiesta[$path])) { $p['kw'] = mb_strtolower(trim(preg_replace('~\(.*?\)~', '', $fiesta[$path]->name))); $p['kwSource'] = 'fiesta name'; }
    elseif (isset($blog[$path])) { $p['kw'] = titleKeyword((string) $blog[$path]->title, $brand); $p['kwSource'] = 'blog title'; }
    elseif (isset(SET_KW[$path])) { $p['kw'] = SET_KW[$path]; $p['kwSource'] = 'set'; }
    else { $p['kw'] = titleKeyword($p['title'] ?: '', $brand); $p['kwSource'] = 'page title'; }
}
unset($p);

// link graph
$in = []; $inContent = []; $inCrumb = []; $broken = [];
foreach ($pages as $src => $p) {
    $srcBase = explode('?', $src)[0];
    $seenAll = []; $seenMain = [];
    foreach ($p['links'] as $l) {
        if ($l['p'] === $srcBase) continue;
        $t = $l['p'];
        if (!isset($sitemapSet[$t])) {
            $broken[$t]['n'] = ($broken[$t]['n'] ?? 0) + 1;
            if (count($broken[$t]['from'] ?? []) < 5) $broken[$t]['from'][$srcBase] = true;
            continue;
        }
        if (empty($seenAll[$t])) { $in[$t][$srcBase] = true; $seenAll[$t] = 1; }
        if ($l['r'] === 'main' && empty($seenMain[$t])) { $inContent[$t][$srcBase] = true; $seenMain[$t] = 1; }
        if ($l['r'] === 'crumb') $inCrumb[$t][$srcBase] = true;
    }
}

// per-page analysis
$rows = [];
foreach ($pages as $path => &$p) {
    if (!empty($p['pager'])) continue;
    $kw = $p['kw'] ?? '';
    $rx = phraseRx($kw);
    $ks = contentStems($kw);
    $titleNoBrand = preg_replace('~\s*[|·•–—-]\s*' . preg_quote($brand, '~') . '\s*$~iu', '', $p['title']);
    $h1s = array_values(array_filter($p['headings'], fn ($h) => $h['l'] === 1));
    $h1 = $h1s[0]['t'] ?? '';
    $h2s = array_values(array_filter($p['headings'], fn ($h) => $h['l'] === 2 && $h['main']));
    $words = $p['mainText'] === '' ? [] : preg_split('~\s+~u', normText($p['mainText']));
    $wc = count(array_filter($words, fn ($w) => $w !== ''));
    $first100 = implode(' ', array_slice(preg_split('~\s+~u', $p['afterH1']), 0, 100));
    $occ = $rx ? preg_match_all($rx, normText($p['mainText'])) : 0;
    $density = $wc ? round($occ * max(1, count(tokens($kw))) / $wc * 100, 2) : 0;

    // heading order in the main column, and on the whole page
    $issuesMain = []; $issuesAll = [];
    $prev = 0;
    foreach ($p['headings'] as $h) {
        if ($h['t'] === '') $issuesAll[] = "empty h{$h['l']}";
        if ($prev && $h['l'] > $prev + 1) $issuesAll[] = "h$prev>h{$h['l']}";
        $prev = $h['l'];
    }
    $prev = 0;
    foreach ($p['headings'] as $h) {
        if (!$h['main']) continue;
        if ($h['t'] === '') $issuesMain[] = "empty h{$h['l']} ";
        if ($prev === 0 && $h['l'] !== 1) $issuesMain[] = "starts h{$h['l']}";
        elseif ($prev && $h['l'] > $prev + 1) $issuesMain[] = "h$prev>h{$h['l']} \"" . mb_substr($h['t'], 0, 40) . '"';
        $prev = $h['l'];
    }
    $firstHeading = $p['headings'][0]['l'] ?? 0;

    $canon = $p['canonical'];
    $canonPath = $canon === null ? null : (parse_url($canon, PHP_URL_PATH) ?: '/');
    if ($canonPath !== null && $canonPath !== '/') $canonPath = rtrim($canonPath, '/');
    $outContent = array_unique(array_map(fn ($l) => $l['p'], array_filter($p['links'], fn ($l) => $l['r'] === 'main' && $l['p'] !== $path)));
    $outAll = array_unique(array_map(fn ($l) => $l['p'], array_filter($p['links'], fn ($l) => $l['p'] !== $path)));

    $p['a'] = [
        'title_len' => mb_strlen($p['title']), 'desc_len' => $p['desc'] === null ? -1 : mb_strlen($p['desc']),
        'h1_count' => count($h1s), 'h1' => $h1, 'h2_count' => count($h2s),
        'heading_main' => $issuesMain, 'heading_all' => array_values(array_unique($issuesAll)), 'first_heading' => $firstHeading,
        'kw_title_exact' => hasExact($titleNoBrand, $rx), 'kw_title' => hasLoose($titleNoBrand, $ks),
        'kw_h1_exact' => hasExact($h1, $rx), 'kw_h1' => hasLoose($h1, $ks),
        'kw_intro_exact' => hasExact($first100, $rx), 'kw_intro' => hasLoose($first100, $ks),
        'kw_h2_exact' => (bool) array_filter($h2s, fn ($h) => hasExact($h['t'], $rx)), 'kw_h2' => (bool) array_filter($h2s, fn ($h) => hasLoose($h['t'], $ks)),
        'kw_desc_exact' => hasExact((string) $p['desc'], $rx), 'kw_desc' => hasLoose((string) $p['desc'], $ks),
        'kw_occ' => $occ, 'density' => $density, 'words' => $wc,
        'in_all' => count($in[$path] ?? []), 'in_content' => count($inContent[$path] ?? []), 'in_crumb' => count($inCrumb[$path] ?? []),
        'out_content' => count($outContent), 'out_all' => count($outAll),
        'canonical' => $canon, 'canonical_ok' => $canonPath === $path, 'robots' => trim($p['robots'] . ' ' . $p['x_robots']),
        'noindex' => stripos($p['robots'] . ' ' . $p['x_robots'], 'noindex') !== false,
    ];
    unset($p['mainText'], $p['afterH1']);
    $p['first100'] = mb_substr($first100, 0, 700);
}
unset($p);

$real = array_filter($pages, fn ($p) => empty($p['pager']));
$ok = array_filter($real, fn ($p) => $p['status'] == 200);

// duplicates
function dupGroups(array $pages, callable $get): array
{
    $g = [];
    foreach ($pages as $path => $p) { $v = normText((string) $get($p)); if ($v !== '') $g[$v][] = $path; }
    return array_filter($g, fn ($x) => count($x) > 1);
}
function nearGroups(array $pages, callable $get, float $th, string $brand): array
{
    $sets = [];
    $bt = array_flip(tokens($brand));
    foreach ($pages as $path => $p) {
        $t = array_values(array_unique(array_map('stem', array_diff(tokens((string) $get($p)), STOP))));
        $t = array_values(array_filter($t, fn ($w) => !isset($bt[$w])));
        if (count($t) >= 2) $sets[$path] = $t;
    }
    $df = [];
    foreach ($sets as $t) foreach ($t as $w) $df[$w] = ($df[$w] ?? 0) + 1;
    $inv = [];
    foreach ($sets as $path => $t) foreach ($t as $w) if ($df[$w] <= 60) $inv[$w][] = $path;
    $parent = [];
    $find = function ($x) use (&$parent, &$find) { while (isset($parent[$x]) && $parent[$x] !== $x) $x = $parent[$x] = $parent[$parent[$x]] ?? $parent[$x]; return $x; };
    $pairs = 0;
    foreach ($sets as $a => $ta) {
        $cand = [];
        foreach ($ta as $w) foreach ($inv[$w] ?? [] as $b) if ($b > $a) $cand[$b] = true;
        $fa = array_flip($ta);
        foreach (array_keys($cand) as $b) {
            $tb = $sets[$b];
            $inter = count(array_intersect_key($fa, array_flip($tb)));
            $j = $inter / (count($ta) + count($tb) - $inter);
            if ($j >= $th) { $parent[$find($a)] = $find($b); $parent[$a] ??= $a; $parent[$b] ??= $b; $pairs++; }
        }
    }
    $groups = [];
    foreach (array_keys($parent) as $x) $groups[$find($x)][] = $x;
    return array_values(array_filter($groups, fn ($g) => count($g) > 1));
}
$dupTitle = dupGroups($ok, fn ($p) => $p['title']);
$dupH1 = dupGroups($ok, fn ($p) => $p['a']['h1']);
$dupDesc = dupGroups($ok, fn ($p) => $p['desc']);
$nearTitle = nearGroups($ok, fn ($p) => $p['title'], 0.8, $brand);
$nearH1 = nearGroups($ok, fn ($p) => $p['a']['h1'], 0.8, $brand);
$nearDesc = nearGroups($ok, fn ($p) => $p['desc'], 0.75, $brand);
// drop near groups that are only exact duplicates
$nearOnly = function (array $groups, array $exact) use ($ok) {
    $exactOf = [];
    foreach ($exact as $k => $paths) foreach ($paths as $x) $exactOf[$x] = $k;
    return array_values(array_filter($groups, function ($g) use ($exactOf) {
        $keys = array_unique(array_map(fn ($x) => $exactOf[$x] ?? $x, $g));
        return count($keys) > 1;
    }));
};
$nearTitle = $nearOnly($nearTitle, $dupTitle);
$nearH1 = $nearOnly($nearH1, $dupH1);
$nearDesc = $nearOnly($nearDesc, $dupDesc);

// template skeletons of descriptions (rare words replaced): how many pages share one wording pattern
$df = [];
foreach ($ok as $p) foreach (array_unique(tokens((string) $p['desc'])) as $w) $df[$w] = ($df[$w] ?? 0) + 1;
$skel = [];
foreach ($ok as $path => $p) {
    $t = tokens((string) $p['desc']);
    if (!$t) continue;
    $s = implode(' ', array_map(fn ($w) => $df[$w] <= 8 ? '*' : $w, $t));
    $s = preg_replace('~(\* )+\*~', '*', $s);
    $skel[$s][] = $path;
}
uasort($skel, fn ($a, $b) => count($b) <=> count($a));
$skel = array_filter($skel, fn ($g) => count($g) >= 5);

// cannibalization: pages whose keyword reduces to the same words
$cann = [];
foreach ($ok as $path => $p) {
    $k = array_values(array_unique(array_map('stem', array_diff(tokens($p['kw'] ?? ''), STOP, MODS))));
    // "where to eat X" / "restaurant in X" / "food in X" ask the same thing
    $k = array_map(fn ($w) => in_array($w, ['restaurant', 'eat', 'food', 'dining', 'where', 'what'], true) ? 'EAT' : (in_array($w, ['resort', 'hotel', 'stay', 'accommodation', 'airbnb'], true) ? $w : $w), $k);
    $k = array_values(array_unique($k));
    sort($k);
    if (count($k) >= 1) $cann[implode(' ', $k)][] = $path;
}
$cann = array_filter($cann, fn ($g) => count($g) > 1);
uasort($cann, fn ($a, $b) => count($b) <=> count($a));

// internal link targets outside the sitemap: check their status
$targets = [];
if (empty($opt['no-targets'])) {
    $bt = array_keys($broken);
    $bu = array_map(fn ($t) => $base . $t, $bt);
    fetchAll($bu, $out, $conc, !empty($opt['refetch']), $forceRx ? '~.~' : null);
    foreach ($bt as $t) {
        $rec = loadRec($out, $base . $t);
        $targets[$t] = ['status' => $rec['status'] ?? 0, 'location' => $rec['location'] ?? '', 'n' => $broken[$t]['n'], 'from' => array_keys($broken[$t]['from'] ?? [])];
    }
}

// ---------------------------------------------------------------- output
$ty = fn ($p) => $p['type'];
$csv = [];
foreach ($real as $path => $p) {
    $a = $p['a'] ?? [];
    $csv[] = [$path, $p['type'], $p['status'], $p['kw'] ?? '', $p['title'] ?? '', $a['title_len'] ?? '', $p['desc'] ?? '', $a['desc_len'] ?? '',
        $a['h1_count'] ?? '', $a['h1'] ?? '', $a['h2_count'] ?? '', implode('; ', $a['heading_main'] ?? []),
        $a['kw_title'] ?? '', $a['kw_h1'] ?? '', $a['kw_intro'] ?? '', $a['kw_h2'] ?? '', $a['kw_desc'] ?? '',
        $a['kw_title_exact'] ?? '', $a['kw_h1_exact'] ?? '', $a['kw_intro_exact'] ?? '', $a['kw_h2_exact'] ?? '', $a['kw_desc_exact'] ?? '',
        $a['kw_occ'] ?? '', $a['density'] ?? '', $a['words'] ?? '', $a['in_all'] ?? '', $a['in_content'] ?? '', $a['in_crumb'] ?? '', $a['out_content'] ?? '', $a['out_all'] ?? '',
        $a['canonical'] ?? '', $a['canonical_ok'] ?? '', $a['robots'] ?? '', $p['imgs'] ?? 0, $p['imgNoAlt'] ?? 0, $p['imgEmptyAlt'] ?? 0];
}
csvOut("$out/pages.csv", ['path', 'type', 'status', 'keyword', 'title', 'title_len', 'description', 'desc_len', 'h1_count', 'h1', 'h2_count', 'heading_issues_main',
    'kw_in_title', 'kw_in_h1', 'kw_in_first100', 'kw_in_h2', 'kw_in_desc', 'exact_title', 'exact_h1', 'exact_first100', 'exact_h2', 'exact_desc',
    'kw_occurrences', 'density_pct', 'words', 'links_in_all', 'links_in_content', 'links_in_breadcrumb', 'links_out_content', 'links_out_all',
    'canonical', 'canonical_self', 'robots', 'imgs_main', 'imgs_no_alt', 'imgs_empty_alt'], $csv);
file_put_contents("$out/pages.json", json_encode(['pages' => $real, 'dupTitle' => $dupTitle, 'dupH1' => $dupH1, 'dupDesc' => $dupDesc,
    'nearTitle' => $nearTitle, 'nearH1' => $nearH1, 'nearDesc' => $nearDesc, 'skeletons' => $skel, 'cannibal' => $cann, 'targets' => $targets],
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));

// issue lists
$issue = [];
foreach ($ok as $path => $p) {
    $a = $p['a'];
    $t = $p['type'];
    $add = function ($k, $detail = '') use (&$issue, $path, $t) { $issue[$k][] = [$path, $t, $detail]; };
    if ($a['title_len'] < 50) $add('title_short', $a['title_len'] . ' ' . $p['title']);
    if ($a['title_len'] > 60) $add('title_long', $a['title_len'] . ' ' . $p['title']);
    if ($a['desc_len'] < 0) $add('desc_missing');
    elseif ($a['desc_len'] < 120) $add('desc_short', $a['desc_len'] . ' ' . $p['desc']);
    elseif ($a['desc_len'] > 156) $add('desc_long', $a['desc_len'] . ' ' . $p['desc']);
    if ($a['h1_count'] !== 1) $add('h1_count', $a['h1_count']);
    if ($a['heading_main']) $add('heading_order_main', implode('; ', array_slice($a['heading_main'], 0, 4)));
    if (in_array($path, UTILITY, true)) {
        if ($a['canonical'] === null) $add('canonical_missing');
        continue;
    }
    if (!$a['kw_title']) $add('kw_missing_title', $p['kw'] . ' :: ' . $p['title']);
    if (!$a['kw_h1']) $add('kw_missing_h1', $p['kw'] . ' :: ' . $a['h1']);
    if (!$a['kw_intro']) $add('kw_missing_intro', $p['kw'] . ' :: ' . mb_substr($p['first100'], 0, 160));
    if (!$a['kw_h2']) $add('kw_missing_h2', $p['kw']);
    if (!$a['kw_desc']) $add('kw_missing_desc', $p['kw'] . ' :: ' . $p['desc']);
    if ($a['density'] < 0.5) $add('density_low', $a['density'] . '% (' . $a['kw_occ'] . 'x ' . $p['kw'] . ')');
    if ($a['density'] > 3) $add('density_high', $a['density'] . '% (' . $a['kw_occ'] . 'x ' . $p['kw'] . ')');
    if ($a['words'] < 300) $add('thin_under_300', $a['words']);
    elseif ($a['words'] < 600) $add('light_300_600', $a['words']);
    if ($a['in_all'] === 0) $add('orphan_no_inlinks');
    elseif ($a['in_content'] === 0) $add('no_contextual_inlinks', 'only nav/breadcrumb: ' . $a['in_all']);
    elseif ($a['in_content'] < 3) $add('few_contextual_inlinks', $a['in_content']);
    if ($a['out_content'] < 3) $add('few_contextual_outlinks', $a['out_content']);
    if ($a['canonical'] === null) $add('canonical_missing');
    elseif (!$a['canonical_ok']) $add('canonical_not_self', $a['canonical']);
    if ($a['noindex']) $add('noindex_in_sitemap', $a['robots']);
    if ($p['titles'] !== 1) $add('title_tag_count', $p['titles']);
    if ($p['descs'] > 1) $add('desc_tag_count', $p['descs']);
    if (($p['imgNoAlt'] ?? 0) + ($p['imgEmptyAlt'] ?? 0) > 0) $add('img_alt_missing_or_empty', ($p['imgNoAlt'] ?? 0) . ' no alt, ' . ($p['imgEmptyAlt'] ?? 0) . ' empty');
}
foreach (array_filter($real, fn ($p) => $p['status'] != 200) as $path => $p) $issue['status_not_200'][] = [$path, $p['type'], $p['status'] . ' ' . ($p['location'] ?? '')];
foreach ($issue as $k => $list) csvOut("$out/issues/$k.csv", ['path', 'type', 'detail'], $list);
$dg = function ($groups) { $r = []; foreach ($groups as $k => $paths) $r[] = [count($paths), is_string($k) ? $k : '', implode(' ', $paths)]; usort($r, fn ($a, $b) => $b[0] <=> $a[0]); return $r; };
csvOut("$out/issues/dup_titles.csv", ['n', 'text', 'paths'], $dg($dupTitle));
csvOut("$out/issues/dup_h1.csv", ['n', 'text', 'paths'], $dg($dupH1));
csvOut("$out/issues/dup_desc.csv", ['n', 'text', 'paths'], $dg($dupDesc));
$ng = function ($groups, $get) use ($ok) { $r = []; foreach ($groups as $g) $r[] = [count($g), implode(' || ', array_map(fn ($x) => $get($ok[$x]), array_slice($g, 0, 4))), implode(' ', $g)]; usort($r, fn ($a, $b) => $b[0] <=> $a[0]); return $r; };
csvOut("$out/issues/near_titles.csv", ['n', 'sample', 'paths'], $ng($nearTitle, fn ($p) => $p['title']));
csvOut("$out/issues/near_h1.csv", ['n', 'sample', 'paths'], $ng($nearH1, fn ($p) => $p['a']['h1']));
csvOut("$out/issues/near_desc.csv", ['n', 'sample', 'paths'], $ng($nearDesc, fn ($p) => $p['desc']));
$sk = []; foreach ($skel as $s => $g) $sk[] = [count($g), $s, implode(' ', array_slice($g, 0, 8))];
csvOut("$out/issues/desc_templates.csv", ['n', 'skeleton', 'sample_paths'], $sk);
$cn = []; foreach ($cann as $k => $g) $cn[] = [count($g), $k, implode(' || ', array_map(fn ($x) => $ok[$x]['kw'], $g)), implode(' ', $g)];
csvOut("$out/issues/cannibalization.csv", ['n', 'key', 'keywords', 'paths'], $cn);
$tg = []; foreach ($targets as $t => $x) if ($x['status'] != 200) $tg[] = [$t, $x['status'], $x['location'], $x['n'], implode(' ', $x['from'])];
usort($tg, fn ($a, $b) => $b[3] <=> $a[3]);
csvOut("$out/issues/internal_links_broken_or_redirect.csv", ['target', 'status', 'location', 'links', 'sample_sources'], $tg);
$tn = []; foreach ($targets as $t => $x) if ($x['status'] == 200) $tn[] = [$t, $x['n'], implode(' ', $x['from'])];
csvOut("$out/issues/internal_links_200_not_in_sitemap.csv", ['target', 'links', 'sample_sources'], $tn);

// report
$types = array_count_values(array_map($ty, $real));
arsort($types);
$count = fn ($k) => count($issue[$k] ?? []);
$byType = function ($k) use ($issue) { $c = []; foreach ($issue[$k] ?? [] as $r) $c[$r[1]] = ($c[$r[1]] ?? 0) + 1; arsort($c); return implode(', ', array_map(fn ($t, $n) => "$t $n", array_keys($c), $c)); };
$md = "# On-page SEO audit\n\nRun " . date('Y-m-d H:i') . " against $base, " . count($real) . " sitemap URLs (" . count($ok) . " answered 200).\n\n";
$md .= "Page types: " . implode(', ', array_map(fn ($t, $n) => "$t $n", array_keys($types), $types)) . "\n\n";
$md .= "| Check | Pages | By type |\n|---|---:|---|\n";
$labels = ['status_not_200' => 'Not HTTP 200', 'title_short' => 'Title under 50 chars', 'title_long' => 'Title over 60 chars', 'desc_missing' => 'Meta description missing',
    'desc_short' => 'Description under 120', 'desc_long' => 'Description over 156', 'h1_count' => 'Not exactly one H1', 'heading_order_main' => 'Heading order (main column)',
    'kw_missing_title' => 'Keyword not in title', 'kw_missing_h1' => 'Keyword not in H1', 'kw_missing_intro' => 'Keyword not in first 100 words',
    'kw_missing_h2' => 'Keyword not in any H2', 'kw_missing_desc' => 'Keyword not in description', 'density_low' => 'Density under 0.5%', 'density_high' => 'Density over 3%',
    'thin_under_300' => 'Thin (under 300 words)', 'light_300_600' => 'Light (300 to 600 words)', 'orphan_no_inlinks' => 'Orphan (no internal links in)',
    'no_contextual_inlinks' => 'Only nav/breadcrumb links in', 'few_contextual_inlinks' => '1 or 2 contextual links in', 'few_contextual_outlinks' => 'Under 3 contextual links out',
    'canonical_missing' => 'Canonical missing', 'canonical_not_self' => 'Canonical not self', 'noindex_in_sitemap' => 'noindex but in sitemap',
    'title_tag_count' => 'Not one <title>', 'desc_tag_count' => 'Several descriptions', 'img_alt_missing_or_empty' => 'Images without alt (main column)'];
foreach ($labels as $k => $l) $md .= "| $l | " . $count($k) . " | " . $byType($k) . " |\n";
$sumG = fn ($g) => array_sum(array_map('count', $g));
$md .= "| Duplicate titles | " . $sumG($dupTitle) . " pages in " . count($dupTitle) . " groups | |\n";
$md .= "| Duplicate H1s | " . $sumG($dupH1) . " pages in " . count($dupH1) . " groups | |\n";
$md .= "| Duplicate descriptions | " . $sumG($dupDesc) . " pages in " . count($dupDesc) . " groups | |\n";
$md .= "| Near-duplicate titles (Jaccard >= .8) | " . $sumG($nearTitle) . " pages in " . count($nearTitle) . " groups | |\n";
$md .= "| Near-duplicate H1s | " . $sumG($nearH1) . " pages in " . count($nearH1) . " groups | |\n";
$md .= "| Near-duplicate descriptions (>= .75) | " . $sumG($nearDesc) . " pages in " . count($nearDesc) . " groups | |\n";
$md .= "| Keyword cannibalization groups | " . $sumG($cann) . " pages in " . count($cann) . " groups | |\n";
$md .= "| Internal link targets outside the sitemap, not 200 | " . count($tg) . " targets | |\n";
$md .= "| Internal link targets outside the sitemap, 200 | " . count($tn) . " targets | |\n";
$wcs = array_map(fn ($p) => $p['a']['words'], $ok); sort($wcs);
$md .= "\nWord count (main column): median " . ($wcs[intdiv(count($wcs), 2)] ?? 0) . ", min " . ($wcs[0] ?? 0) . ", max " . (end($wcs) ?: 0) . ".\n";
$allHead = []; foreach ($ok as $p) foreach ($p['a']['heading_all'] as $h) $allHead[$h] = ($allHead[$h] ?? 0) + 1; arsort($allHead);
$md .= "\nWhole-page heading issues (header, footer and main together), pages affected: " . implode(', ', array_map(fn ($k, $n) => "$k $n", array_slice(array_keys($allHead), 0, 10), array_slice($allHead, 0, 10))) . "\n";
$md .= "\nFirst heading in the document is not the H1 on " . count(array_filter($ok, fn ($p) => $p['a']['first_heading'] !== 1)) . " pages.\n";
$md .= "\nDetails: issues/*.csv, pages.csv, pages.json.\n";
file_put_contents("$out/report.md", $md);
echo $md;
