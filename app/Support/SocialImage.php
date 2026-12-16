<?php

namespace App\Support;

/**
 * Share cards: the picture Facebook, Messenger, WhatsApp, X, LinkedIn and Viber show when a page is shared.
 *
 * Every page's og:image is a 1200 x 630 JPEG (the 1.91:1 frame those apps crop to) made from the page's own
 * photo by /og/{path} (SocialImageController): a landscape photo is cropped to the frame, a portrait, square or
 * small one is shown whole over a blurred, darkened copy of itself (so a marker or a tall church is not cut in
 * half), a logo with transparency sits on a sand background. The cards are small enough for WhatsApp's preview
 * (about 100 to 250 KB) and the layout prints og:image:width / height, so Facebook shows the picture on the
 * first share instead of waiting for its own fetch.
 *
 * The page photo is the view's @section('og_image'), else the page's hero (the first <img fetchpriority="high">),
 * else its first large photo or background photo above the first h2 (pagePhoto()), else DEFAULT, the branded
 * card (El Nido with the logo). Pages without a photo of their own say so with that card rather than borrow
 * another place's photo; the map page has its own (MAP). Cards are
 * made on the first request and kept in storage/app/og-cache; bump VERSION after changing how they are drawn
 * (it is in the URL, so the apps fetch the new card).
 */
final class SocialImage
{
    public const W = 1200;
    public const H = 630;
    public const VERSION = 1;
    /** the branded card for pages without a photo of their own, and the map page's card (public/images/og) */
    public const DEFAULT = 'images/og/tourist-guide-ph.jpg';
    public const MAP = 'images/og/philippines-map.jpg';
    /** sources the route may read: under storage/app/public (served as /storage/...) or public/images */
    private const EXT = '~\.(jpe?g|png|webp|gif)$~i';

    /**
     * The card for a page photo: ['url', 'w', 'h', 'type'], or null when $src is not a local raster file
     * (an outside URL is then used as it is).
     */
    public static function card(string $src): ?array
    {
        $rel = self::rel($src);
        if ($rel === null) return null;
        $abs = self::file($rel);
        if ($abs === null) return null;
        $v = base_convert((string) (int) @filesize($abs), 10, 36);
        // the cards in public/images/og are drawn at 1200 x 630 already
        if (str_starts_with($rel, 'images/og/') && preg_match('~\.jpe?g$~i', $rel)) {
            return ['url' => asset($rel) . '?v=' . $v, 'w' => self::W, 'h' => self::H, 'type' => 'image/jpeg'];
        }
        $path = implode('/', array_map('rawurlencode', explode('/', $rel)));
        $url = url('/og/' . $path . (preg_match('~\.jpe?g$~i', $rel) ? '' : '.jpg'))
            . '?v=' . self::VERSION . '.' . $v;
        return ['url' => $url, 'w' => self::W, 'h' => self::H, 'type' => 'image/jpeg'];
    }

    /** The alt text of the two branded cards, else null. */
    public static function alt(string $src): ?string
    {
        $rel = self::rel($src);
        return [
            self::DEFAULT => 'Tourist Guide PH logo over El Nido, Palawan: 7,641 islands. One guide.',
            self::MAP => 'Map of the Philippines with the Tourist Guide PH logo: the Philippines, province by province.',
        ][$rel ?? ''] ?? null;
    }

    /** The public path of a local photo (storage/rg-media/x.jpg, images/og-default.jpg), else null. */
    public static function rel(string $src): ?string
    {
        $f = Img::localFile($src);
        if (!$f || !preg_match(self::EXT, $f['abs'])) return null;
        if ($f['rel'] !== null) return 'storage/' . ltrim(str_replace('\\', '/', $f['rel']), '/');
        $abs = str_replace('\\', '/', $f['abs']);
        $pub = rtrim(str_replace('\\', '/', public_path()), '/') . '/';
        if (!str_starts_with($abs, $pub)) return null;
        $rel = substr($abs, strlen($pub));
        return str_starts_with($rel, 'images/') ? $rel : null;
    }

    /** The file behind a card path, checked to stay inside the two allowed folders. */
    public static function file(string $rel): ?string
    {
        $rel = ltrim(str_replace('\\', '/', $rel), '/');
        if ($rel === '' || str_contains($rel, '..') || str_contains($rel, "\0") || !preg_match(self::EXT, $rel)) return null;
        if (str_starts_with($rel, 'storage/')) {
            $root = storage_path('app/public');
            $abs = $root . '/' . substr($rel, 8);
        } elseif (str_starts_with($rel, 'images/')) {
            $root = public_path('images');
            $abs = public_path($rel);
        } else {
            return null;
        }
        $real = realpath($abs);
        $rootReal = realpath($root);
        if ($real === false || $rootReal === false || !is_file($real)) return null;
        $norm = fn ($p) => rtrim(str_replace('\\', '/', $p), '/');
        return str_starts_with($norm($real), $norm($rootReal) . '/') ? $real : null;
    }

    /**
     * The photo a page is about, from its rendered body: the hero (first <img fetchpriority="high">), else the
     * first local photo or background photo at least 600 x 300 that is not a logo or icon, above the page's
     * first <h2> (the hero and intro: further down a photo usually belongs to another place, a related story
     * or the next festival). $anywhere: the whole body (listing pages, whose cards are what they are about).
     * '' when none.
     */
    public static function pagePhoto(string $html, bool $anywhere = false): string
    {
        if ($html === '') return '';
        if (preg_match('~<img\b[^>]*\bfetchpriority=["\']high["\'][^>]*>~i', $html, $m)) {
            foreach (['src', 'data-src'] as $a) {
                if (preg_match('~\s' . $a . '\s*=\s*"([^"]+)"~i', $m[0], $s) && self::photo(html_entity_decode($s[1], ENT_QUOTES))) {
                    return html_entity_decode($s[1], ENT_QUOTES);
                }
            }
        }
        if (!$anywhere && ($cut = stripos($html, '<h2')) !== false) $html = substr($html, 0, $cut);
        preg_match_all('~<img\b[^>]*?\s(?:data-src|src)\s*=\s*"([^"]+)"|background-image\s*:\s*url\(\s*(?:&quot;|["\'])?([^"\')&]+)~i', $html, $all, PREG_SET_ORDER);
        $seen = 0;
        foreach ($all as $x) {
            $src = html_entity_decode(($x[1] ?? '') !== '' ? $x[1] : ($x[2] ?? ''), ENT_QUOTES);
            if ($src === '' || str_starts_with($src, 'data:')) continue;
            if (++$seen > 40) break;
            if (self::photo($src)) return $src;
        }
        return '';
    }

    /** A local raster photo big enough for a card (logos, icons, seals and map sprites are not). */
    public static function photo(string $src): bool
    {
        if (preg_match('~\.svg(\?|$)|/images/(brand|icons?)/|verified-seal|/vendor/|placeholder|avatar~i', $src)) return false;
        if (self::rel($src) === null) return false;
        $i = Img::info($src);
        return $i && $i['w'] >= 600 && $i['h'] >= 300;
    }

    // ------------------------------------------------------------------ drawing

    /** The cached card file for a source path, drawn when missing. Null when the source cannot be read. */
    public static function cached(string $rel): ?string
    {
        $abs = self::file($rel);
        if ($abs === null) return null;
        $dir = storage_path('app/og-cache/v' . self::VERSION);
        $out = $dir . '/' . md5($rel . '|' . (int) @filesize($abs)) . '.jpg';
        if (is_file($out) && filesize($out) > 0) return $out;
        $jpeg = self::draw($abs);
        if ($jpeg === null) return null;
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $tmp = $out . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, $jpeg) !== false && @rename($tmp, $out)) return $out;
        @unlink($tmp);
        // a read-only disk: hand back the bytes through a temp file
        $t = tempnam(sys_get_temp_dir(), 'og');
        return $t !== false && file_put_contents($t, $jpeg) !== false ? $t : null;
    }

    /** The 1200 x 630 JPEG for one source file. */
    public static function draw(string $abs): ?string
    {
        if (!function_exists('imagecreatetruecolor')) return null;
        @ini_set('memory_limit', '512M');
        $src = self::load($abs);
        if (!$src) return null;
        [$im, $alpha] = $src;
        $w = imagesx($im);
        $h = imagesy($im);
        $W = self::W;
        $H = self::H;
        $card = imagecreatetruecolor($W, $H);
        $ratio = $w / max(1, $h);

        if ($alpha) {
            // a logo or cut-out: whole, on sand
            imagefill($card, 0, 0, imagecolorallocate($card, 247, 243, 234));
            $s = min(($H * 0.72) / $h, ($W * 0.8) / $w, 3.0);
            $dw = (int) round($w * $s);
            $dh = (int) round($h * $s);
            imagealphablending($card, true);
            imagecopyresampled($card, $im, intdiv($W - $dw, 2), intdiv($H - $dh, 2), 0, 0, $dw, $dh, $w, $h);
        } elseif ($ratio >= 1.3 && $w >= 900) {
            // landscape: fill the frame, cropping the sides or a little top and bottom
            $target = $W / $H;
            if ($ratio > $target) {
                $cw = (int) round($h * $target);
                imagecopyresampled($card, $im, 0, 0, intdiv($w - $cw, 2), 0, $W, $H, $cw, $h);
            } else {
                $ch = (int) round($w / $target);
                // keep a bit more of the top half (skies are cut before faces and roofs)
                $cy = (int) round(($h - $ch) * 0.42);
                imagecopyresampled($card, $im, 0, 0, 0, $cy, $W, $H, $w, $ch);
            }
        } else {
            // portrait, square or small: the whole photo over a blurred, darker copy of itself
            $tw = 48;
            $th = (int) round($tw * $H / $W);
            $tiny = imagecreatetruecolor($tw, $th);
            $target = $W / $H;
            if ($ratio > $target) {
                $cw = (int) round($h * $target);
                imagecopyresampled($tiny, $im, 0, 0, intdiv($w - $cw, 2), 0, $tw, $th, $cw, $h);
            } else {
                $ch = (int) round($w / $target);
                imagecopyresampled($tiny, $im, 0, 0, 0, intdiv($h - $ch, 2), $tw, $th, $w, $ch);
            }
            // grow it back in doubling steps, blurring at each one: smooth, with no blocks
            imagefilter($tiny, IMG_FILTER_GAUSSIAN_BLUR);
            while ($tw < $W / 2) {
                $nw = min($tw * 2, $W);
                $nh = (int) round($nw * $H / $W);
                $next = imagecreatetruecolor($nw, $nh);
                imagecopyresampled($next, $tiny, 0, 0, 0, 0, $nw, $nh, $tw, $th);
                imagedestroy($tiny);
                for ($i = 0; $i < 3; $i++) imagefilter($next, IMG_FILTER_GAUSSIAN_BLUR);
                [$tiny, $tw, $th] = [$next, $nw, $nh];
            }
            imagecopyresampled($card, $tiny, 0, 0, 0, 0, $W, $H, $tw, $th);
            imagedestroy($tiny);
            for ($i = 0; $i < 2; $i++) imagefilter($card, IMG_FILTER_GAUSSIAN_BLUR);
            imagefilter($card, IMG_FILTER_BRIGHTNESS, -38);
            $s = min(($H - 40) / $h, ($W - 80) / $w, 2.0);
            $dw = (int) round($w * $s);
            $dh = (int) round($h * $s);
            $x = intdiv($W - $dw, 2);
            $y = intdiv($H - $dh, 2);
            // a soft shadow under the photo
            imagealphablending($card, true);
            for ($i = 10; $i >= 1; $i--) {
                $c = imagecolorallocatealpha($card, 0, 0, 0, 127 - (int) round(4 * (11 - $i) / 1.6));
                imagefilledrectangle($card, $x - $i, $y - $i + 4, $x + $dw + $i, $y + $dh + $i + 4, $c);
            }
            imagecopyresampled($card, $im, $x, $y, 0, 0, $dw, $dh, $w, $h);
        }
        imagedestroy($im);
        imageinterlace($card, true);
        // WhatsApp leaves out previews of heavy pictures: busy photos are saved a little softer
        foreach ([80, 70, 60] as $q) {
            ob_start();
            imagejpeg($card, null, $q);
            $jpeg = (string) ob_get_clean();
            if (strlen($jpeg) <= 280 * 1024) break;
        }
        imagedestroy($card);
        return $jpeg !== '' ? $jpeg : null;
    }

    /**
     * [GD image, has transparency]. Large photos are read from their 1280 px WebP copy when there is one
     * (faster, less memory); JPEGs are turned upright from their EXIF orientation.
     */
    private static function load(string $abs): ?array
    {
        $read = $abs;
        $pubRoot = str_replace('\\', '/', storage_path('app/public')) . '/';
        $norm = str_replace('\\', '/', $abs);
        if (str_starts_with($norm, $pubRoot)) {
            $rel = substr($norm, strlen($pubRoot));
            $m = Img::manifest()[$rel] ?? null;
            if ($m && (int) $m[0] > 1600 && in_array(1280, (array) $m[3], true) && (int) $m[2] === (int) @filesize($abs)) {
                $v = storage_path('app/public/' . Img::variantRel($rel, 1280));
                if (is_file($v)) $read = $v;
            }
        }
        $data = @file_get_contents($read);
        $im = $data !== false && $data !== '' ? @imagecreatefromstring($data) : false;
        if (!$im && $read !== $abs) {
            $read = $abs;
            $data = @file_get_contents($abs);
            $im = $data !== false && $data !== '' ? @imagecreatefromstring($data) : false;
        }
        if (!$im) return null;

        $alpha = false;
        if (str_starts_with((string) $data, "\x89PNG") && strlen($data) > 25) {
            $alpha = (ord($data[25]) & 4) === 4 || imagecolortransparent($im) >= 0;
        }
        if (!imageistruecolor($im)) imagepalettetotruecolor($im);
        if ($alpha) {
            imagealphablending($im, false);
            imagesavealpha($im, true);
        }
        if ($read === $abs && str_starts_with((string) $data, "\xFF\xD8") && function_exists('exif_read_data')) {
            $o = (int) (@exif_read_data($abs, 'IFD0')['Orientation'] ?? 1);
            $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
            if ($rot) {
                $r = imagerotate($im, $rot, 0);
                if ($r) {
                    imagedestroy($im);
                    $im = $r;
                }
            }
        }
        return [$im, $alpha];
    }
}
