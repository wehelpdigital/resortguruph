<?php

namespace App\Support;

/**
 * <img> markup for the public site: intrinsic width/height (no layout shift),
 * resized WebP copies as srcset, lazy loading and alt text from the media
 * library.
 *
 *  - Img::tag($src, $alt, ['sizes' => 'card'])  a whole <img>
 *  - Img::attrs($src, [...])                    src + srcset/sizes + width/height + loading/decoding
 *  - Img::html($html, [...])                    the same for every <img> in stored HTML (blocks, blog bodies)
 *  - Img::altFor($src)                          "Place, Town" from rg_media (subject name + place, else caption)
 *  - Img::credit($src)                          creator / license / acquireLicensePage for ImageObject JSON-LD
 *
 * Variants are built by `php artisan rg:image-variants` into
 * storage/app/public/rg-variants/{640|1280}/{path}.webp and listed in
 * database/data/image_variants.php. An original whose byte size no longer
 * matches the manifest (the photo was replaced) gets no srcset until the
 * command runs again, so a variant never shows an old picture.
 */
class Img
{
    public const DIR = 'rg-variants';
    public const MANIFEST = 'data/image_variants.php';

    /** sizes presets (CSS width of the image at each breakpoint) */
    public const SIZES = [
        // a little under the real width on phones, so a 412 px phone takes the 640 WebP, not the 1280 original
        'hero' => '(max-width: 640px) 85vw, 100vw',
        'wide' => '(min-width: 1280px) 1216px, 100vw',
        'content' => '(min-width: 1024px) 760px, (min-width: 641px) 100vw, 85vw',
        'half' => '(min-width: 1024px) 50vw, (min-width: 641px) 100vw, 85vw',
        'card' => '(min-width: 1280px) 400px, (min-width: 640px) 50vw, 85vw',
        'third' => '(min-width: 1024px) 33vw, (min-width: 640px) 50vw, 85vw',
        'quarter' => '(min-width: 1024px) 25vw, 50vw',
        'thumb' => '(min-width: 640px) 240px, 45vw',
        'small' => '160px',
    ];

    private static ?array $manifest = null;
    private static array $memo = [];
    private static ?array $alts = null;
    private static array $credits = [];

    // ------------------------------------------------------------------ markup

    /** A whole <img>. $o: sizes (preset or CSS), lazy (default true), priority (LCP: eager + fetchpriority), class, attrs (raw). */
    public static function tag(string $src, string $alt, array $o = []): string
    {
        return '<img' . self::attrs($src, $o) . ' alt="' . self::e($alt) . '"'
            . (!empty($o['class']) ? ' class="' . self::e($o['class']) . '"' : '')
            . (!empty($o['attrs']) ? ' ' . trim($o['attrs']) : '') . '>';
    }

    /** src, srcset + sizes (when variants exist), width + height (when known), loading / decoding / fetchpriority. */
    public static function attrs(string $src, array $o = []): string
    {
        $src = trim($src);
        $a = ' src="' . self::e($src) . '"' . self::sizeAttrs($src, $o);
        // an image we cannot measure (data: URI, outside URL): the box size the caller gives ('w', 'h')
        if (!str_contains($a, ' width="') && !empty($o['w']) && !empty($o['h'])) $a .= ' width="' . (int) $o['w'] . '" height="' . (int) $o['h'] . '"';
        if (!empty($o['priority'])) return $a . ' fetchpriority="high"';
        return $a . (($o['lazy'] ?? true) ? ' loading="lazy"' : '') . ' decoding="async"';
    }

    /** srcset/sizes/width/height only (for tags that set src and loading themselves, e.g. data-src slides). */
    public static function sizeAttrs(string $src, array $o = []): string
    {
        $i = self::info($src);
        if (!$i) return '';
        $a = '';
        $set = self::srcset($src);
        if ($set !== '') $a .= ' srcset="' . self::e($set) . '" sizes="' . self::e(self::sizes($o['sizes'] ?? 'card')) . '"';
        if ($i['w'] && $i['h']) $a .= ' width="' . $i['w'] . '" height="' . $i['h'] . '"';
        return $a;
    }

    /** width="" height="" only ('' when unknown). */
    public static function dims(string $src): string
    {
        $i = self::info($src);
        return $i && $i['w'] && $i['h'] ? ' width="' . $i['w'] . '" height="' . $i['h'] . '"' : '';
    }

    public static function sizes(string $preset): string
    {
        return self::SIZES[$preset] ?? $preset;
    }

    /** "x-640.webp 640w, x.jpg 1280w" ('' when the photo has no smaller copy). */
    public static function srcset(string $src): string
    {
        $i = self::info($src);
        if (!$i || !$i['variants']) return '';
        $parts = [];
        foreach ($i['variants'] as $w => $url) if ($w < $i['w']) $parts[$w] = $url . ' ' . $w . 'w';
        // the original joins when it is not much bigger than the largest copy
        if (!isset($i['variants'][1280]) || $i['w'] <= 1600) $parts[$i['w']] = str_replace([' ', ','], ['%20', '%2C'], trim($src)) . ' ' . $i['w'] . 'w';
        ksort($parts);
        return count($parts) > 1 ? implode(', ', $parts) : '';
    }

    /**
     * The smallest of the photo and its WebP copies that is at least $want pixels wide
     * (else the widest): for data-src slides and CSS backgrounds, where srcset cannot help.
     */
    public static function best(string $src, int $want = 1280): string
    {
        $i = self::info($src);
        if (!$i || !$i['variants']) return $src;
        $cands = $i['variants'];
        if (!isset($cands[$i['w']])) $cands[$i['w']] = $src;
        ksort($cands);
        foreach ($cands as $w => $url) if ($w >= $want) return $url;
        return (string) end($cands);
    }

    /**
     * Every <img> in an HTML fragment (stored HTML, rendered blocks): width/height,
     * srcset/sizes, loading="lazy" and decoding="async" when missing, alt from the
     * media library when missing or a file name. Script, style and template
     * contents are left alone. $o: sizes, lazy (default true), priority (the first
     * photo is the LCP image), alt (fallback text), fill (an empty alt on a photo is
     * filled in too; small pictures such as icons keep it).
     */
    public static function html(?string $html, array $o = []): string
    {
        $html = (string) $html;
        if ($html === '' || stripos($html, '<img') === false) return $html;
        $first = !empty($o['priority']);
        $parts = preg_split('~(<(script|style|template|textarea)\b.*?</\2\s*>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) return $html;
        $out = '';
        for ($k = 0, $n = count($parts); $k < $n; $k++) {
            $chunk = $parts[$k];
            // delimiter capture: [full block, tag name] follow each split point
            if ($k % 3 === 1) { $out .= $chunk; $k++; continue; }
            $out .= preg_replace_callback('~<img\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>~i', function ($m) use (&$first, $o) {
                return self::fixTag($m[0], $o, $first);
            }, $chunk) ?? $chunk;
        }
        return $out;
    }

    private static function fixTag(string $tag, array $o, bool &$first): string
    {
        $at = self::parseAttrs($tag);
        $src = html_entity_decode($at['src'] ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($src === '' || preg_match('~[\'"<>{}]|^data:~', $src)) return $tag;
        $add = '';
        $alt = $at['alt'] ?? null;
        $fill = $alt !== null && trim($alt) === '' && !empty($o['fill']) && (int) (self::info($src)['w'] ?? 300) >= 300;
        if ($alt === null || $fill || ($alt !== '' && self::badAlt(html_entity_decode($alt, ENT_QUOTES | ENT_HTML5, 'UTF-8')))) {
            $new = self::altOrName($src);
            if ($new === '') $new = (string) ($o['alt'] ?? '');
            if ($alt === null) $add .= ' alt="' . self::e($new) . '"';
            else $tag = self::setAttr($tag, 'alt', $new);
        }
        $i = self::info($src);
        if ($i) {
            if (!isset($at['srcset']) && !isset($at['data-src'])) {
                $set = self::srcset($src);
                if ($set !== '') $add .= ' srcset="' . self::e($set) . '"' . (isset($at['sizes']) ? '' : ' sizes="' . self::e(self::sizes($o['sizes'] ?? 'content')) . '"');
            }
            if (!isset($at['width']) && !isset($at['height']) && $i['w'] && $i['h']) $add .= ' width="' . $i['w'] . '" height="' . $i['h'] . '"';
        }
        $isPhoto = $i !== null || preg_match('~^(https?:)?//~i', $src);
        if ($first && $isPhoto) {
            $first = false;
            if (strtolower($at['loading'] ?? '') === 'lazy') $tag = self::setAttr($tag, 'loading', 'eager');
            if (!isset($at['fetchpriority'])) $add .= ' fetchpriority="high"';
        } else {
            if (!isset($at['loading']) && ($o['lazy'] ?? true)) $add .= ' loading="lazy"';
            if (!isset($at['decoding'])) $add .= ' decoding="async"';
        }
        if ($add === '') return $tag;
        return preg_replace('~\s*/?>$~', $add . (str_ends_with(rtrim($tag), '/>') ? ' />' : '>'), $tag, 1) ?? $tag;
    }

    /** name => value (raw, still entity-encoded) of an HTML start tag. */
    private static function parseAttrs(string $tag): array
    {
        $out = [];
        $body = preg_replace('~^<img\b|/?>$~i', '', $tag);
        preg_match_all('~([^\s=/>"\']+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>"\']+)))?~', (string) $body, $m, PREG_SET_ORDER);
        foreach ($m as $x) {
            $name = strtolower($x[1]);
            if (!isset($out[$name])) $out[$name] = ($x[2] ?? '') !== '' ? $x[2] : (($x[3] ?? '') !== '' ? $x[3] : ($x[4] ?? ''));
        }
        return $out;
    }

    private static function setAttr(string $tag, string $name, string $value): string
    {
        $re = '~(\s' . preg_quote($name, '~') . ')\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>"\']+)~i';
        return preg_replace($re, '$1="' . self::e($value) . '"', $tag, 1) ?? $tag;
    }

    // ------------------------------------------------------------------ files

    /**
     * ['w', 'h', 'variants' => [640 => url, 1280 => url]] for a photo served from
     * this site (/storage/..., /images/..., a bare rg-media/... path or our own
     * absolute URL); null when it is not a local file.
     */
    public static function info(string $src): ?array
    {
        $src = trim($src);
        if ($src === '' || str_starts_with($src, 'data:')) return null;
        if (array_key_exists($src, self::$memo)) return self::$memo[$src];
        if (count(self::$memo) > 5000) self::$memo = [];
        return self::$memo[$src] = self::lookup($src);
    }

    /**
     * Where a photo of this site lives on disk: ['abs' => file path, 'rel' => path under storage/app/public
     * or null for other files under public/]. Null when $src is not one of our own local files.
     */
    public static function localFile(string $src): ?array
    {
        $src = trim($src);
        if ($src === '' || str_starts_with($src, 'data:')) return null;
        if (preg_match('~^(?:https?:)?//([^/]+)(/.*)?$~i', $src, $m)) {
            if (!self::ownHost($m[1])) return null;
            $src = $m[2] ?? '/';
        }
        $path = rawurldecode((string) strtok($src, '?#'));
        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0")) return null;
        if (preg_match('~^/?(rg-media|rg-blocks|rg-variants)/~', $path)) $path = '/storage/' . ltrim($path, '/');
        if (str_starts_with($path, '/storage/')) {
            $rel = substr($path, 9);
            $abs = storage_path('app/public/' . $rel);
        } elseif (str_starts_with($path, '/')) {
            $rel = null;
            $abs = public_path(ltrim($path, '/'));
        } else {
            return null;
        }
        return is_file($abs) ? ['abs' => $abs, 'rel' => $rel] : null;
    }

    private static function lookup(string $src): ?array
    {
        $f = self::localFile($src);
        if (!$f) return null;
        ['abs' => $abs, 'rel' => $rel] = $f;
        $m = $rel !== null ? (self::manifest()[$rel] ?? null) : null;
        if ($m && (int) $m[2] === (int) @filesize($abs)) {
            $variants = [];
            foreach ((array) $m[3] as $w) {
                $v = self::variantRel($rel, (int) $w);
                if (is_file(storage_path('app/public/' . $v))) $variants[(int) $w] = '/storage/' . implode('/', array_map('rawurlencode', explode('/', $v)));
            }
            return ['w' => (int) $m[0], 'h' => (int) $m[1], 'variants' => $variants];
        }
        [$w, $h] = self::measure($abs);
        return ['w' => $w, 'h' => $h, 'variants' => []];
    }

    /** [width, height] of a local file (0, 0 when unknown); SVG from its width/height or viewBox. */
    private static function measure(string $abs): array
    {
        if (preg_match('~\.svg$~i', $abs)) {
            $head = (string) @file_get_contents($abs, false, null, 0, 2048);
            if (preg_match('~<svg\b[^>]*>~is', $head, $s)) {
                $w = preg_match('~\swidth="([\d.]+)(px)?"~', $s[0], $a) ? (float) $a[1] : 0;
                $h = preg_match('~\sheight="([\d.]+)(px)?"~', $s[0], $b) ? (float) $b[1] : 0;
                if ((!$w || !$h) && preg_match('~viewBox="[\d.\-]+[ ,]+[\d.\-]+[ ,]+([\d.]+)[ ,]+([\d.]+)"~i', $s[0], $v)) { $w = (float) $v[1]; $h = (float) $v[2]; }
                return [(int) round($w), (int) round($h)];
            }
            return [0, 0];
        }
        $i = @getimagesize($abs);
        if (!$i) return [0, 0];
        if (($i[2] ?? 0) === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $o = (int) (@exif_read_data($abs, 'IFD0')['Orientation'] ?? 1);
            if (in_array($o, [5, 6, 7, 8], true)) return [(int) $i[1], (int) $i[0]];
        }
        return [(int) $i[0], (int) $i[1]];
    }

    /** rg-media/places/foo.jpg + 640 => rg-variants/640/rg-media/places/foo.webp */
    public static function variantRel(string $rel, int $width): string
    {
        return self::DIR . '/' . $width . '/' . preg_replace('~\.[A-Za-z0-9]+$~', '', ltrim($rel, '/')) . '.webp';
    }

    /** path under storage/app/public => [w, h, bytes, [variant widths]] */
    public static function manifest(): array
    {
        if (self::$manifest !== null) return self::$manifest;
        $file = database_path(self::MANIFEST);
        $m = is_file($file) ? (include $file) : [];
        return self::$manifest = is_array($m) ? $m : [];
    }

    private static function ownHost(string $host): bool
    {
        $host = strtolower(preg_replace('~:\d+$~', '', $host));
        static $own = null;
        if ($own === null) {
            $own = array_filter([strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)), 'resortguruph.test', 'localhost', '127.0.0.1']);
            try {
                if (app()->bound('request') && request()->getHost()) $own[] = strtolower(request()->getHost());
            } catch (\Throwable $e) {
            }
        }
        return in_array($host, $own, true);
    }

    // ------------------------------------------------------------------ text

    /** An alt that is a file name, a camera code or a placeholder word rather than words about the picture. */
    public static function badAlt(string $alt): bool
    {
        $a = trim($alt);
        if ($a === '') return false;
        return (bool) preg_match('~\.(jpe?g|png|webp|gif|svg)\b|^(image|photo|picture|img|thumbnail|placeholder|untitled|field notes photo)\s*\d*$|^file:|_|\b(DSC|IMG|DD|PXL|GOPR)[ -]?\d|[a-z]{2,}\d{3,}|\d{4}[ -]\d{2}[ -]\d{2}~i', $a);
    }

    /**
     * Alt text for a library photo: "Subject, Place" from the rg_media subject meta,
     * else its caption or alt when they read as words (not a Commons file name).
     */
    public static function altFor(string $src): string
    {
        $rel = self::relPath($src);
        if ($rel === '') return '';
        if (self::$alts === null) {
            try {
                self::$alts = \Illuminate\Support\Facades\Cache::remember('img_alt_map_v1', 600, function () {
                    $out = [];
                    foreach (\Illuminate\Support\Facades\DB::table('rg_media')->get(['path', 'alt', 'caption', 'meta_json']) as $r) {
                        $meta = $r->meta_json ? (json_decode((string) $r->meta_json, true) ?: []) : [];
                        $name = trim((string) ($meta['name'] ?? ''));
                        $place = trim((string) ($meta['place'] ?? ''));
                        $alt = '';
                        if ($name !== '') {
                            $alt = $name . ($place !== '' && stripos($name, $place) === false ? ', ' . $place : '');
                        } else {
                            foreach ([(string) $r->caption, (string) $r->alt] as $c) {
                                $c = trim(preg_replace('~\s+~', ' ', $c));
                                if ($c !== '' && !self::badAlt($c) && !GuideHtml::looksLikeFileName($c) && mb_strlen($c) <= 125) { $alt = $c; break; }
                            }
                        }
                        if ($alt !== '') $out[ltrim((string) $r->path, '/')] = $alt;
                    }
                    return $out;
                });
            } catch (\Throwable $e) {
                self::$alts = [];
            }
        }
        return self::$alts[$rel] ?? '';
    }

    /** Alt texts written after looking at the photo, for library photos without words of their own. */
    private const SEEN_ALTS = [
        'rg-media/food-locations/lipa.jpg' => 'View over the rooftops of Lipa City, Batangas, with mountains behind',
        'rg-media/food-locations/lipa-2.jpg' => 'San Sebastian Cathedral in Lipa City, Batangas, with its cream facade and bell tower',
        'rg-media/food-locations/lipa-3.jpg' => 'Lipa City Hall in Batangas, with a flagpole in front',
        'rg-media/food-locations/lipa-4.jpg' => 'Small cream and green church beside a main road in Lipa City, Batangas',
        'rg-media/food-locations/lipa-5.jpg' => 'Cream and green roadside church in Lipa City, Batangas',
    ];

    /**
     * altFor(), else a text written for the photo, else the words of a descriptive file name
     * ("santiago-apostol-church-plaridel.jpg"); '' when the name says nothing about the picture.
     */
    public static function altOrName(string $src): string
    {
        $alt = self::altFor($src);
        if ($alt !== '') return $alt;
        $rel = self::relPath($src);
        if (isset(self::SEEN_ALTS[$rel])) return self::SEEN_ALTS[$rel];
        if (!preg_match('~^rg-media/(?!food-locations/|video-thumbs/)~', $rel)) return '';
        $name = (string) preg_replace('~-\d{1,2}$~', '', strtolower(pathinfo($rel, PATHINFO_FILENAME)));
        if (!preg_match('~^[a-z]+(-[a-z]+){1,9}$~', $name) || !preg_match('~[a-z]{3,}-(.*-)?[a-z]{3,}~', $name)) return '';
        if (preg_match('~(^|-)(img|image|photo|picture|cover|hero|thumb|blog|post|pexels|unsplash|pixabay|flickr|file|untitled|screenshot)(-|$)~', $name)) return '';
        return (string) preg_replace_callback('~(?<= )(Of|And|In|At|The|On|With|Sa|Ng|Na|De|Del)(?= )~', fn ($m) => strtolower($m[0]), ucwords(str_replace('-', ' ', $name)));
    }

    /**
     * ImageObject fields for a library photo whose credit is known: creditText,
     * creator, license (a Creative Commons URL when the licence and version are
     * named) and acquireLicensePage (the Commons or Flickr page of the photo).
     */
    public static function credit(string $src): array
    {
        $rel = self::relPath($src);
        if ($rel === '') return [];
        if (array_key_exists($rel, self::$credits)) return self::$credits[$rel];
        try {
            $r = \Illuminate\Support\Facades\DB::table('rg_media')->where('path', $rel)->first(['credit', 'source_url', 'caption', 'alt', 'meta_json']);
        } catch (\Throwable $e) {
            $r = null;
        }
        if (!$r) return self::$credits[$rel] = [];
        $credit = trim((string) $r->credit);
        $out = [];
        $text = trim(preg_replace('~^Photo(?:\s*:|\s+via)\s*~i', '', $credit));
        if ($text !== '') $out['creditText'] = $text;
        if (preg_match('~^Photo:\s*(.+?),\s*(?:Wikimedia Commons|Flickr|Wikipedia)\b~i', $credit, $m)) {
            $who = trim(preg_replace('~^Original uploader was\s+|\s+at\s+[a-z]{2,3}\.wikipedia$~i', '', $m[1]));
            if ($who !== '' && !preg_match('~^unknown~i', $who)) $out['creator'] = ['@type' => 'Person', 'name' => $who];
        }
        if (preg_match('~\(([^()]+)\)\s*$~', $credit, $m) && ($lic = self::licenseUrl($m[1])) !== '') $out['license'] = $lic;
        $page = self::licensePage((string) $r->source_url);
        if ($page !== '') $out['acquireLicensePage'] = $page;
        return self::$credits[$rel] = $out;
    }

    /** "CC BY-SA 4.0" => https://creativecommons.org/licenses/by-sa/4.0/ ('' when the version is not named). */
    public static function licenseUrl(string $name): string
    {
        $n = strtolower(trim($name));
        if ($n === 'cc0') return 'https://creativecommons.org/publicdomain/zero/1.0/';
        if (str_starts_with($n, 'public domain')) return 'https://creativecommons.org/publicdomain/mark/1.0/';
        if (preg_match('~^cc[ -](by(?:-sa|-nd|-nc|-nc-sa|-nc-nd)?)[ -](\d\.\d)(?:[ -]([a-z]{2,3}))?$~', $n, $m)) {
            return 'https://creativecommons.org/licenses/' . $m[1] . '/' . $m[2] . '/' . (!empty($m[3]) ? $m[3] . '/' : '');
        }
        return '';
    }

    /** The human page of a Commons file or Flickr photo (Special:FilePath links become File: pages). */
    public static function licensePage(string $url): string
    {
        $url = trim($url);
        // one encoding for every Commons file page: spaces as underscores, the rest percent-encoded
        // ("File:Ayala Ave Car Free 8.jpg" is not a valid URL)
        $commons = fn (string $name) => 'https://commons.wikimedia.org/wiki/File:'
            . str_replace(['%2F', '%28', '%29', '%2C'], ['/', '(', ')', ','], rawurlencode(str_replace(' ', '_', rawurldecode($name))));
        if (preg_match('~^https?://commons\.wikimedia\.org/wiki/Special:FilePath/([^?#]+)~i', $url, $m)) return $commons($m[1]);
        if (preg_match('~^https?://commons\.wikimedia\.org/wiki/File:([^?#]+)~i', $url, $m)) return $commons($m[1]);
        if (preg_match('~^https?://(www\.)?flickr\.com/photos/~i', $url)) return str_replace(' ', '%20', $url);
        return '';
    }

    /** rg-media/... path of a /storage URL ('' for other images). */
    public static function relPath(string $src): string
    {
        $p = (string) strtok((string) preg_replace('~^(?:https?:)?//[^/]+~i', '', trim($src)), '?#');
        $p = rawurldecode($p);
        if (str_starts_with($p, '/storage/')) return substr($p, 9);
        return preg_match('~^/?(rg-media|rg-blocks)/~', $p) ? ltrim($p, '/') : '';
    }

    /** Absolute URL of a site path (for JSON-LD and sitemaps). */
    public static function absolute(string $src): string
    {
        $src = trim($src);
        if ($src === '' || preg_match('~^https?://~i', $src)) return $src;
        if (str_starts_with($src, '//')) return 'https:' . $src;
        return url(str_starts_with($src, '/') ? $src : '/storage/' . ltrim($src, '/'));
    }

    /**
     * ImageObject for a photo (absolute URL, size, caption, credit fields when known).
     * $caption: words about the picture (the place or dish), else the library alt.
     */
    public static function object(string $src, string $caption = ''): array
    {
        $i = self::info($src);
        $o = ['@type' => 'ImageObject', 'url' => self::absolute($src), 'contentUrl' => self::absolute($src)];
        if ($i && $i['w'] && $i['h']) { $o['width'] = $i['w']; $o['height'] = $i['h']; }
        $cap = trim($caption) !== '' ? trim($caption) : self::altFor($src);
        if ($cap !== '') $o['caption'] = $cap;
        return $o + self::credit($src);
    }

    private static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
