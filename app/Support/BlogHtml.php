<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;

/**
 * Re-lays out seeded blog post bodies (content_html) in the page design:
 * "Day N: ..." sections become an itinerary timeline, the tinted callouts
 * become cards, icon headings get an icon chip and the appended "Where to
 * stay near ..." grid becomes guide cards. Every heading, paragraph, list,
 * figure and link of the original is kept in the same order; only the
 * wrappers change. Posts without the seeded pattern are returned as is.
 * Styles: blog/show.blade.php (.bx-*).
 */
class BlogHtml
{
    private static DOMDocument $doc;
    /** photo ids already on the page (the cover, earlier figures): each photo shows once */
    private static array $shown = [];
    /** photo ids used further down the page (the related story cards): stay cards pick others */
    private static array $reserved = [];

    public static function transform(?string $html, string $cover = '', array $reserved = [], string $title = ''): string
    {
        // every photo of the body gets width/height, srcset, lazy loading and a library alt, else the post's title (App\Support\Img)
        return Img::html(self::layout($html, $cover, $reserved), ['sizes' => 'content', 'fill' => true, 'alt' => $title]);
    }

    private static function layout(?string $html, string $cover, array $reserved): string
    {
        $html = (string) $html;
        self::$shown = $cover !== '' ? [GuideHtml::photoId($cover) => true] : [];
        self::$reserved = [];
        foreach ($reserved as $src) if (trim((string) $src) !== '') self::$reserved[GuideHtml::photoId((string) $src)] = true;
        if (!str_contains($html, 'rg-h2-iconized')) return $html;

        $doc = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $ok = $doc->loadHTML('<?xml encoding="utf-8"?><div id="bx-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $root = $ok ? $doc->getElementById('bx-root') : null;
        if (!$root) return $html;
        self::$doc = $doc;

        // photos found to show something else (or missing on disk) are left out wherever they sit
        foreach (iterator_to_array($doc->getElementsByTagName('img')) as $img) {
            if (GuideHtml::usable((string) $img->getAttribute('src'))) continue;
            $fig = $img->parentNode;
            while ($fig instanceof DOMElement && strtolower($fig->tagName) !== 'figure' && $fig !== $root) $fig = $fig->parentNode;
            $node = $fig instanceof DOMElement && strtolower($fig->tagName) === 'figure' ? $fig : $img;
            if ($node->parentNode) $node->parentNode->removeChild($node);
        }
        // a heading left with nothing under it (its text was removed): the heading, or its whole callout box, goes
        foreach (iterator_to_array($doc->getElementsByTagName('h2')) as $h) {
            if ($h->parentNode === null) continue;
            $after = '';
            $media = false;
            for ($n = $h->nextSibling; $n !== null; $n = $n->nextSibling) {
                if ($n instanceof DOMElement && strtolower($n->tagName) === 'h2') break;
                $after .= $n->textContent;
                if ($n instanceof DOMElement && ($n->getElementsByTagName('img')->length || in_array(strtolower($n->tagName), ['img', 'table', 'iframe'], true))) $media = true;
            }
            if (trim($after) !== '' || $media) continue;
            $box = $h->parentNode;
            while ($box instanceof DOMElement && $box !== $root && trim($box->textContent) === trim($h->textContent) && $box->parentNode instanceof DOMElement && $box->parentNode !== $root && trim($box->parentNode->textContent) === trim($h->textContent)) $box = $box->parentNode;
            $node = ($box instanceof DOMElement && $box !== $root && trim($box->textContent) === trim($h->textContent)) ? $box : $h;
            if ($node->parentNode) $node->parentNode->removeChild($node);
        }
        // a photo already shown (the cover, an earlier figure) is not repeated further down
        foreach (iterator_to_array($doc->getElementsByTagName('img')) as $img) {
            if ($img->parentNode === null) continue;
            $inStays = false;
            for ($p = $img->parentNode; $p instanceof DOMElement && $p !== $root; $p = $p->parentNode) if (strtolower($p->tagName) === 'a') { $inStays = true; break; }
            if ($inStays) continue; // guide cards pick their own photo in stays()
            $id = GuideHtml::photoId((string) $img->getAttribute('src'));
            if (!isset(self::$shown[$id])) { self::$shown[$id] = true; continue; }
            $fig = $img->parentNode;
            while ($fig instanceof DOMElement && strtolower($fig->tagName) !== 'figure' && $fig !== $root) $fig = $fig->parentNode;
            $node = $fig instanceof DOMElement && strtolower($fig->tagName) === 'figure' ? $fig : $img;
            if ($node->parentNode) $node->parentNode->removeChild($node);
        }

        try {
            $items = [];
            self::walk($root, 0, $items);
            return self::render($items);
        } catch (\Throwable $e) {
            return $html;
        }
    }

    /**
     * The questions of a post's "Frequently asked questions" section (<h2 id="faq">, then each question as an h3
     * with its answer below it) as [['question' => ..., 'answer' => plain text], ...]; [] without that section.
     */
    public static function faqs(?string $html): array
    {
        $html = (string) $html;
        if (!preg_match('~<h2\b[^>]*\bid\s*=\s*["\']?faq\b~i', $html)) return [];

        $doc = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $ok = $doc->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok) return [];

        $xp = new DOMXPath($doc);
        $h2 = $xp->query('//h2[@id="faq"]')->item(0);
        if (!$h2) return [];

        // block ends become spaces, so list items and paragraphs do not run together
        $text = function (string $s): string {
            $s = preg_replace('~<br\b[^>]*>|</(?:p|li|ul|ol|div|tr|td|th|table|blockquote|h[4-6])>~i', '$0 ', $s) ?? $s;
            return trim((string) preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        };
        $out = [];
        foreach ($xp->query('following::h3', $h2) as $h3) {
            // the section ends at the next h2
            $section = $xp->query('preceding::h2[1]', $h3)->item(0);
            if (!$section || !$section->isSameNode($h2)) break;
            $answer = '';
            for ($n = $h3->nextSibling; $n !== null; $n = $n->nextSibling) {
                if ($n instanceof DOMElement) {
                    $tag = strtolower($n->tagName);
                    if (in_array($tag, ['h2', 'h3'], true) || $xp->query('.//h2|.//h3', $n)->length) break;
                    if (in_array($tag, ['figure', 'style', 'script'], true)) continue;
                } elseif (!$n instanceof DOMText) {
                    continue;
                }
                $answer .= $doc->saveHTML($n);
            }
            $q = $text((string) $doc->saveHTML($h3));
            $a = $text($answer);
            if ($q !== '' && $a !== '') $out[] = ['question' => $q, 'answer' => $a];
        }
        return $out;
    }

    // ------------------------------------------------------------------ flatten

    /** Flattens wrappers into a list of headings and content nodes (document order). */
    private static function walk(DOMNode $parent, int $tint, array &$items): void
    {
        foreach (iterator_to_array($parent->childNodes) as $n) {
            if ($n instanceof DOMText) {
                $t = trim($n->textContent);
                if ($t !== '') $items[] = ['kind' => 'node', 'html' => '<p>' . htmlspecialchars($t, ENT_QUOTES, 'UTF-8') . '</p>', 'tint' => $tint];
                continue;
            }
            if (!$n instanceof DOMElement) continue;
            $tag = strtolower($n->tagName);
            $cls = ' ' . $n->getAttribute('class') . ' ';
            if ($tag === 'hr' || $tag === 'style' || $tag === 'script') continue;
            if ($tag === 'aside' && str_contains($cls, ' rg-tinted-section ')) {
                $t = preg_match('~ rg-tinted-(\d+) ~', $cls, $m) ? (int) $m[1] : 1;
                self::walk($n, max(1, $t), $items);
                continue;
            }
            if ($tag === 'div' && (str_contains($cls, ' prose ') || str_contains($cls, ' rg-stay-block '))) {
                self::walk($n, $tint, $items);
                continue;
            }
            if ($tag === 'h2') {
                $icon = '';
                foreach ($n->childNodes as $c) {
                    if ($c instanceof DOMElement && $c->getElementsByTagName('svg')->length) {
                        $svg = $c->getElementsByTagName('svg')->item(0);
                        $svg->removeAttribute('class');
                        $icon = self::$doc->saveHTML($svg);
                        break;
                    }
                }
                $items[] = ['kind' => 'h2', 'text' => trim(preg_replace('/\s+/u', ' ', $n->textContent)), 'icon' => $icon, 'tint' => $tint];
                continue;
            }
            if ($tag === 'div' && str_contains($cls, ' grid ') && $n->getElementsByTagName('a')->length) {
                $items[] = ['kind' => 'stays', 'node' => $n, 'tint' => $tint];
                continue;
            }
            if ($tag === 'div' && trim($n->textContent) === '' && !$n->getElementsByTagName('img')->length) continue;
            // a figure whose photo was found to show something else is left out
            if ($tag === 'figure' && ($fi = $n->getElementsByTagName('img')->item(0)) && !GuideHtml::usable((string) $fi->getAttribute('src'))) continue;
            $items[] = ['kind' => 'node', 'html' => self::$doc->saveHTML($n), 'tint' => $tint];
        }
    }

    // ------------------------------------------------------------------ render

    private static function render(array $items): string
    {
        $intro = [];
        $sections = [];
        $cur = null;
        foreach ($items as $it) {
            if ($it['kind'] === 'h2') {
                if ($cur) $sections[] = $cur;
                $cur = ['h2' => $it, 'body' => []];
            } elseif ($cur) {
                $cur['body'][] = $it;
            } else {
                $intro[] = $it;
            }
        }
        if ($cur) $sections[] = $cur;

        $out = '';
        if ($intro) $out .= '<div class="bx-intro">' . self::body($intro) . '</div>';

        $dayRe = '~^(Days?\s+\d+(?:\s*(?:-|–|to|and|&)\s*\d+)?)\s*[:.–-]\s*(.+)$~iu';
        $count = count($sections);
        for ($i = 0; $i < $count; $i++) {
            $s = $sections[$i];
            // a run of two or more "Day N: ..." sections becomes one timeline
            $run = [];
            for ($j = $i; $j < $count && preg_match($dayRe, $sections[$j]['h2']['text']); $j++) $run[] = $sections[$j];
            if (count($run) >= 2) {
                $out .= '<div class="bx-days">';
                foreach ($run as $d) {
                    preg_match($dayRe, $d['h2']['text'], $m);
                    $num = trim(preg_replace('~^Days?\s+~i', '', $m[1]));
                    $out .= '<section class="bx-day' . ($d['h2']['tint'] ? ' bx-day--hi' : '') . '">'
                        . '<div class="bx-day__node" aria-hidden="true"><span>Day</span><strong>' . self::e($num) . '</strong></div>'
                        . '<div class="bx-day__body"><h2 class="bx-day__title"><span class="bx-day__tag">' . self::e($m[1]) . '<span class="bx-colon">:</span></span> ' . self::e(trim($m[2])) . '</h2>'
                        . self::body($d['body']) . '</div></section>';
                }
                $out .= '</div>';
                $i = $j - 1;
                continue;
            }
            $hasStays = (bool) array_filter($s['body'], fn ($b) => $b['kind'] === 'stays');
            $tint = $s['h2']['tint'];
            $cls = 'bx-sec' . ($hasStays ? ' bx-sec--stays' : ($tint ? ' bx-sec--card bx-sec--t' . ($tint % 4) : ''));
            $out .= '<section class="' . $cls . '"><h2 class="bx-sec__title">'
                . ($s['h2']['icon'] !== '' ? '<span class="bx-ico" aria-hidden="true">' . $s['h2']['icon'] . '</span>' : '')
                . '<span>' . self::e($s['h2']['text']) . '</span></h2>' . self::body($s['body']) . '</section>';
        }
        return $out;
    }

    private static function body(array $nodes): string
    {
        $h = '';
        foreach ($nodes as $b) {
            $h .= $b['kind'] === 'stays' ? self::stays($b['node']) : self::localUrls($b['html']);
        }
        return $h;
    }

    /** The appended "Where to stay near ..." links as guide cards. */
    private static function stays(DOMElement $grid): string
    {
        $out = '<div class="bx-stays not-prose">';
        $seen = self::$shown + self::$reserved;
        $n = 0;
        $hrefs = [];
        foreach ($grid->getElementsByTagName('a') as $a) {
            $href = self::localUrls($a->getAttribute('href'));
            // a merged page links its replacement; one card per guide (two old pages can share a target)
            $href = \App\Support\Redirects::target((string) parse_url($href, PHP_URL_PATH)) ?? $href;
            if (isset($hrefs[$href])) continue;
            $hrefs[$href] = true;
            $img = $a->getElementsByTagName('img')->item(0);
            $src = $img ? self::localUrls($img->getAttribute('src')) : '';
            $title = '';
            $kicker = '';
            foreach ($a->getElementsByTagName('div') as $d) {
                $c = ' ' . $d->getAttribute('class') . ' ';
                if (str_contains($c, ' font-bold ')) $title = trim($d->textContent);
                if (str_contains($c, ' uppercase ')) $kicker = trim($d->textContent);
            }
            if ($title === '') $title = $img ? $img->getAttribute('alt') : trim($a->textContent);
            // each card shows its own photo: the link's photo, else another photo of that guide; no photo, no card
            $photoSrc = '';
            foreach (array_merge([$src], self::guidePhotos($href)) as $cand) {
                $k = $cand !== '' ? GuideHtml::photoId($cand) : '';
                if ($cand !== '' && !isset($seen[$k]) && GuideHtml::usable($cand) && !preg_match('~/rg-media/food-locations/generic~', $cand)) { $photoSrc = $cand; $seen[$k] = true; break; }
            }
            if ($photoSrc === '') continue;
            $photo = '<span class="bx-stay__img">' . Img::tag($photoSrc, $title, ['sizes' => '(min-width: 640px) 240px, 50vw']) . '</span>';
            $out .= '<a class="bx-stay" href="' . self::e($href) . '">' . $photo
                . '<span class="bx-stay__body"><span class="bx-stay__kicker">' . self::e($kicker ?: 'Curated picks') . '</span>'
                . '<span class="bx-stay__title">' . self::e($title) . '</span>'
                . '<span class="bx-stay__go">See the guide <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg></span></span></a>';
            $n++;
        }
        return $n ? $out . '</div>' : '';
    }

    /** Hero photos of the guide page a link points to (/{slug}). */
    private static function guidePhotos(string $href): array
    {
        if (!preg_match('~^/([a-z0-9-]+)/?$~', $href, $m)) return [];
        try {
            $pid = \Illuminate\Support\Facades\DB::table('rg_seo_pages')->where('slug', $m[1])->value('id');
            if (!$pid) return [];
            $b = \Illuminate\Support\Facades\DB::table('rg_content_blocks')->where('owner_type', 'seo_page')->where('owner_id', $pid)->where('block_type', 'hero_slider')->value('payload_json');
        } catch (\Throwable $e) {
            return [];
        }
        $out = [];
        foreach ((json_decode((string) $b, true)['images'] ?? []) as $im) {
            $src = (string) preg_replace('~^https?://[^/]+(?=/storage/)~i', '', trim((string) ($im['src'] ?? '')));
            if ($src !== '') $out[] = $src;
        }
        return $out;
    }

    /** Seeded links kept the dev host (http://resortguruph.test/...): make them root-relative. */
    private static function localUrls(string $s): string
    {
        return preg_replace('~https?://(?:resortguruph\.test|localhost(?::\d+)?|127\.0\.0\.1(?::\d+)?)(?=/)~i', '', $s) ?? $s;
    }

    private static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
