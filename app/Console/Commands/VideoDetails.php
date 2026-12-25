<?php

namespace App\Console\Commands;

use App\Support\LocationVideos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Read the length and the exact upload time of every location video (database/data/location_videos/part-*.json)
 * from its public YouTube watch page and keep them in database/data/location_videos/details.json:
 *
 *   {"gpePINptPPM": {"duration": "PT12M29S", "uploaded": "2014-04-02T03:57:39-07:00", "status": "OK", "embed": true, "checked": "2026-12-25"}}
 *
 * The VideoObject JSON-LD of partials/location-video takes its duration and uploadDate (with the time zone Google
 * asks for) from there. A video YouTube no longer plays ("status" other than OK, or "embed" false) is listed at the
 * end and is no longer shown. Rerunnable: videos already read are kept (--force reads them again, --only=ID,ID
 * reads those). Commit details.json afterwards.
 *
 *   php artisan rg:video-details
 *   php artisan rg:video-details --dry-run
 */
class VideoDetails extends Command
{
    protected $signature = 'rg:video-details
        {--force : Read every video again}
        {--only= : Only these video ids, comma separated}
        {--gap=1000 : Milliseconds between two requests}
        {--dry-run : Only list the videos that would be read}';

    protected $description = 'Read the length and upload time of the location videos from YouTube';

    public function handle(): int
    {
        $file = LocationVideos::detailsPath();
        $details = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
        $only = array_filter(array_map('trim', explode(',', (string) $this->option('only'))));

        $todo = [];
        foreach (LocationVideos::all(true) as $v) {
            $id = $v['video_id'];
            if ($only && !in_array($id, $only, true)) continue;
            if (!$only && !$this->option('force') && !empty($details[$id]['checked'])) continue;
            $todo[] = $v;
        }
        $this->info(count($todo) . ' video(s) to read.');
        if ($this->option('dry-run')) {
            foreach ($todo as $v) $this->line("{$v['video_id']}  {$v['location']}");
            return self::SUCCESS;
        }

        $got = $failed = $streak = 0;
        foreach ($todo as $i => $v) {
            $id = $v['video_id'];
            $row = $this->read($id);
            if ($row === null) {
                $failed++;
                // a consent or bot-check page answers every request the same way: stop instead of hammering
                if (++$streak >= 5) { $this->error('Five failures in a row: stopped. Rerun later.'); break; }
            } else {
                $streak = 0;
                $details[$id] = $row + ['checked' => now()->toDateString()];
                $got++;
            }
            // save as it goes, so a stopped run keeps what it read
            if ($got && ($got % 25 === 0)) $this->save($file, $details);
            if ($i < count($todo) - 1) usleep(max(0, (int) $this->option('gap')) * 1000);
        }
        $this->save($file, $details);

        $gone = array_filter($details, fn ($d) => ($d['status'] ?? 'OK') !== 'OK' || ($d['embed'] ?? true) === false);
        $this->info("Read: {$got}, failed: {$failed}, known: " . count($details) . ', not playable: ' . count($gone) . '.');
        foreach ($gone as $id => $d) $this->line("  {$id}  status " . ($d['status'] ?? '?') . (($d['embed'] ?? true) ? '' : ', embedding off') . (!empty($d['reason']) ? '  (' . $d['reason'] . ')' : ''));
        return self::SUCCESS;
    }

    /** ['duration', 'uploaded', 'status', 'embed', 'reason'] from the watch page, or null when it could not be read. */
    private function read(string $id): ?array
    {
        try {
            $res = Http::timeout(30)->withHeaders([
                // a generic browser: the watch page carries the player data only for one
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36',
                'Accept-Language' => 'en-US,en;q=0.9',
            ])->get('https://www.youtube.com/watch', ['v' => $id, 'hl' => 'en']);
        } catch (\Throwable $e) {
            $this->warn("{$id}: " . $e->getMessage());
            return null;
        }
        $h = $res->body();
        if (!$res->successful() || !str_contains($h, '"playabilityStatus"')) {
            $this->warn("{$id}: HTTP {$res->status()}, no player data");
            return null;
        }

        preg_match('~"playabilityStatus":\{"status":"([A-Z_]+)"(?:,"reason":"((?:[^"\\\\]|\\\\.)*)")?~', $h, $ps);
        $status = $ps[1] ?? '';
        if ($status === '') {
            $this->warn("{$id}: no playability status");
            return null;
        }
        $out = ['status' => $status];
        if (!empty($ps[2])) $out['reason'] = mb_substr((string) json_decode('"' . $ps[2] . '"'), 0, 120);

        if (preg_match('~<meta itemprop="duration" content="(PT[0-9HMS]+)"~', $h, $m)) {
            $out['duration'] = $this->tidy($m[1]);
        } elseif (preg_match('~"lengthSeconds":"(\d+)"~', $h, $m) && (int) $m[1] > 0) {
            $out['duration'] = $this->iso((int) $m[1]);
        }
        if (preg_match('~"uploadDate":"(\d{4}-\d\d-\d\dT[0-9:]+(?:[+-]\d\d:\d\d|Z))"~', $h, $m)
            || preg_match('~<meta itemprop="(?:uploadDate|datePublished)" content="(\d{4}-\d\d-\d\dT[0-9:]+(?:[+-]\d\d:\d\d|Z))"~', $h, $m)) {
            $out['uploaded'] = $m[1];
        }
        if (preg_match('~"playableInEmbed":(true|false)~', $h, $m)) $out['embed'] = $m[1] === 'true';
        // the watch page sometimes says "unavailable" to a script for a video that plays fine: YouTube's oEmbed
        // answers 404 for a removed or private video and 401 when embedding is off, so it has the last word
        if ($status !== 'OK' || ($out['embed'] ?? true) === false) {
            $code = $this->oembed($id);
            if ($code === 200) {
                $out['status'] = 'OK';
                $out['embed'] = true;
                unset($out['reason']);
            } elseif ($code === 401 || $code === 403) {
                $out['status'] = 'OK';
                $out['embed'] = false;
            } elseif ($code === null) {
                $this->warn("{$id}: says {$status}, oEmbed could not confirm: left for the next run");
                return null;
            }
        }
        // a live stream that never ended has no length: say so rather than guess
        if (empty($out['duration']) && $status === 'OK') $this->warn("{$id}: no length on the page");
        return $out;
    }

    /** HTTP status of YouTube's oEmbed answer for the video (null on a network error). */
    private function oembed(string $id): ?int
    {
        try {
            return Http::timeout(20)->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; generic client)'])
                ->get('https://www.youtube.com/oembed', ['url' => 'https://www.youtube.com/watch?v=' . $id, 'format' => 'json'])->status();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** "PT0M45S" => "PT45S", "PT1H0M5S" => "PT1H5S" (ISO 8601 without the zero parts). */
    private function tidy(string $d): string
    {
        $t = (string) preg_replace('~(?<=[TMH])0+[HMS]~', '', $d);
        return $t === 'PT' ? 'PT0S' : $t;
    }

    private function iso(int $s): string
    {
        $h = intdiv($s, 3600);
        $m = intdiv($s % 3600, 60);
        $sec = $s % 60;
        return 'PT' . ($h ? $h . 'H' : '') . ($m ? $m . 'M' : '') . ($sec || (!$h && !$m) ? $sec . 'S' : '');
    }

    private function save(string $file, array $details): void
    {
        ksort($details);
        file_put_contents($file, json_encode($details, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
    }
}
