<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * One YouTube video per place, picked by hand: database/data/location_videos/part-*.json.
 *
 * Each file is a JSON array of entries:
 *   {key, location, pages: [page slugs], video_id (or null), title, channel, published (Y-m-d or null), reason}
 * An entry with no video_id means "looked, nothing suitable" and shows nothing.
 *
 *   LocationVideos::forPage('tourist-spots-in-batangas')   keyword guides (town, province and older keyword pages)
 *   LocationVideos::forRegion('batangas')                  region pages (/tourist-spots-destinations-philippines/{cluster})
 *
 * Rendered by resources/views/partials/location-video.blade.php as a lite facade: a local thumbnail
 * (storage/app/public/rg-media/video-thumbs/{id}.jpg, fetched by `php artisan rg:video-thumbs`) and a
 * play button; YouTube (youtube-nocookie.com) is only contacted after the visitor presses play.
 *
 * The index is cached under a key made from the files' names, sizes and times, so an edited file is
 * picked up on the next request. A file that does not parse (still being written) is read entry by
 * entry and its complete entries are used.
 *
 * details.json (same folder, written by `php artisan rg:video-details` from the YouTube watch pages) adds each
 * video's length ('duration', ISO 8601) and exact upload time ('uploaded', with its time zone) for the
 * VideoObject JSON-LD; a video YouTube no longer plays there is left out.
 */
final class LocationVideos
{
    private const DIR = 'database/data/location_videos';

    public const THUMB_DIR = 'rg-media/video-thumbs';

    private static ?array $index = null;

    /** The video for a keyword page slug, or null. */
    public static function forPage(?string $slug): ?array
    {
        $slug = self::norm($slug);
        return $slug === '' ? null : (self::index()['pages'][$slug] ?? null);
    }

    /** The video for a region (destination cluster) page: listed for that page, else the entry keyed by the cluster slug. */
    public static function forRegion(?string $cluster): ?array
    {
        $cluster = self::norm($cluster);
        if ($cluster === '') return null;
        $i = self::index();
        return $i['pages']['tourist-spots-destinations-philippines/' . $cluster]
            ?? $i['pages']['destinations/' . $cluster]
            ?? $i['keys'][$cluster]
            ?? null;
    }

    /** Every usable entry (one per video id), for the thumbnail and details commands; $withGone adds the ones YouTube no longer plays. */
    public static function all(bool $withGone = false): array
    {
        $i = self::index();
        return array_values($withGone ? $i['videos'] + $i['gone'] : $i['videos']);
    }

    /** database/data/location_videos/details.json: length and upload time per video id (rg:video-details). */
    public static function detailsPath(): string
    {
        return base_path(self::DIR . '/details.json');
    }

    /** Absolute path of the local thumbnail. */
    public static function thumbPath(string $id): string
    {
        return storage_path('app/public/' . self::THUMB_DIR . '/' . $id . '.jpg');
    }

    /** Root-relative URL of the local thumbnail, else YouTube's own image. */
    public static function thumbUrl(string $id): string
    {
        return is_file(self::thumbPath($id))
            ? '/storage/' . self::THUMB_DIR . '/' . $id . '.jpg'
            : 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg';
    }

    public static function watchUrl(string $id): string
    {
        return 'https://www.youtube.com/watch?v=' . $id;
    }

    public static function embedUrl(string $id): string
    {
        return 'https://www.youtube-nocookie.com/embed/' . $id . '?autoplay=1&rel=0';
    }

    /** @return array{pages: array<string,array>, keys: array<string,array>, videos: array<string,array>} */
    public static function index(): array
    {
        if (self::$index !== null) return self::$index;

        $files = glob(base_path(self::DIR . '/part-*.json')) ?: [];
        sort($files, SORT_NATURAL);
        $sig = md5(implode('|', array_map(fn ($f) => basename($f) . ':' . @filesize($f) . ':' . @filemtime($f), array_merge($files, [self::detailsPath()]))));

        try {
            return self::$index = Cache::remember('rg.location_videos.v4.' . $sig, 86400, fn () => self::build($files));
        } catch (\Throwable $e) {
            // no cache store (fresh install, console before migrations): read the files directly
            return self::$index = self::build($files);
        }
    }

    private static function build(array $files): array
    {
        $details = is_file(self::detailsPath()) ? json_decode((string) @file_get_contents(self::detailsPath()), true) : null;
        $details = is_array($details) ? $details : [];
        $out = ['pages' => [], 'keys' => [], 'videos' => [], 'gone' => []];
        foreach ($files as $file) {
            $raw = @file_get_contents($file);
            if (!is_string($raw) || trim($raw) === '') continue;
            foreach (self::decode($raw) as $e) {
                $v = self::clean($e);
                if (!$v) continue;
                $d = $details[$v['video_id']] ?? [];
                if (is_string($d['duration'] ?? null) && preg_match('~^PT(?=\d)(\d+H)?(\d+M)?(\d+S)?$~', $d['duration'])) $v['duration'] = $d['duration'];
                if (is_string($d['uploaded'] ?? null) && preg_match('~^\d{4}-\d\d-\d\dT\d\d:\d\d(:\d\d)?([+-]\d\d:\d\d|Z)$~', $d['uploaded'])) {
                    $v['uploaded'] = $d['uploaded'];
                    $v['published'] ??= substr($d['uploaded'], 0, 10);
                }
                // removed, private or no longer embeddable on YouTube: not shown
                if (($d['status'] ?? 'OK') !== 'OK' || ($d['embed'] ?? true) === false) { $out['gone'][$v['video_id']] ??= $v; continue; }
                // the first file that lists a page or key wins
                foreach ($v['pages'] as $p) $out['pages'][$p] ??= $v;
                if ($v['key'] !== '') $out['keys'][$v['key']] ??= $v;
                $out['videos'][$v['video_id']] ??= $v;
            }
        }
        return $out;
    }

    /** The entries of a file: the whole array, or (half-written file) every complete {...} entry in it. */
    private static function decode(string $raw): array
    {
        $raw = preg_replace('~^\xEF\xBB\xBF~', '', $raw);
        $all = json_decode($raw, true);
        if (is_array($all)) return array_is_list($all) ? $all : [$all];

        $items = [];
        $depth = 0;
        $start = null;
        $inStr = false;
        $esc = false;
        $len = strlen($raw);
        for ($i = 0; $i < $len; $i++) {
            $c = $raw[$i];
            if ($inStr) {
                if ($esc) $esc = false;
                elseif ($c === '\\') $esc = true;
                elseif ($c === '"') $inStr = false;
                continue;
            }
            if ($c === '"') { $inStr = true; continue; }
            if ($c === '{') {
                if ($depth === 0) $start = $i;
                $depth++;
            } elseif ($c === '}' && $depth > 0) {
                $depth--;
                if ($depth === 0 && $start !== null) {
                    $one = json_decode(substr($raw, $start, $i - $start + 1), true);
                    if (is_array($one)) $items[] = $one;
                    $start = null;
                }
            }
        }
        return $items;
    }

    private static function clean($e): ?array
    {
        if (!is_array($e)) return null;
        $id = trim((string) ($e['video_id'] ?? ''));
        if (!preg_match('~^[A-Za-z0-9_-]{11}$~', $id)) return null;
        $title = self::text($e['title'] ?? '');
        $channel = self::text($e['channel'] ?? '');
        if ($title === '' || $channel === '') return null;

        $published = null;
        if (preg_match('~^(\d{4})-(\d{2})-(\d{2})~', trim((string) ($e['published'] ?? '')), $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $published = "{$m[1]}-{$m[2]}-{$m[3]}";
        }

        $pages = [];
        foreach ((array) ($e['pages'] ?? []) as $p) {
            $p = self::norm(is_string($p) ? $p : '');
            if ($p !== '') $pages[] = $p;
        }

        return [
            'key' => self::norm((string) ($e['key'] ?? '')),
            'location' => self::text($e['location'] ?? ''),
            'pages' => array_values(array_unique($pages)),
            'video_id' => $id,
            'title' => $title,
            'channel' => $channel,
            'published' => $published,
        ];
    }

    private static function text($v): string
    {
        $v = html_entity_decode(trim((string) (is_scalar($v) ? $v : '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // "𝘿𝙖𝙧𝙖𝙜𝙝𝙪𝙮𝙖𝙣" style titles (maths letters, full-width text) read as plain letters to screen readers and search engines
        if (class_exists(\Normalizer::class)) $v = (string) (\Normalizer::normalize($v, \Normalizer::FORM_KC) ?: $v);
        // house style has no long dashes: "Bacolod – Talisay" reads "Bacolod - Talisay"
        $v = str_replace(["\u{2013}", "\u{2014}"], '-', $v);
        return trim((string) preg_replace('~\s+~u', ' ', $v));
    }

    private static function norm(?string $slug): string
    {
        return trim(mb_strtolower(trim((string) $slug)), '/');
    }
}
