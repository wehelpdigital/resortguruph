<?php

namespace App\Console\Commands;

use App\Support\LocationVideos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Download the thumbnail of every location video (database/data/location_videos/part-*.json) to
 * storage/app/public/rg-media/video-thumbs/{id}.jpg, so the video facade shows a local image and the
 * page makes no request to YouTube before the visitor presses play. Rerunnable: files already there
 * are kept (use --force to fetch them again). Commit the new files with the media library.
 *
 *   php artisan rg:video-thumbs
 *   php artisan rg:video-thumbs --dry-run
 *   php artisan rg:video-thumbs --force
 */
class VideoThumbs extends Command
{
    protected $signature = 'rg:video-thumbs
        {--force : Download again even when the file exists}
        {--dry-run : Only list what would be downloaded}';

    protected $description = 'Download the YouTube thumbnails of the location videos to the media library';

    public function handle(): int
    {
        $videos = LocationVideos::all();
        $dir = dirname(LocationVideos::thumbPath('x'));
        if (!$this->option('dry-run') && !is_dir($dir)) mkdir($dir, 0775, true);

        $got = $kept = $failed = 0;
        foreach ($videos as $v) {
            $id = $v['video_id'];
            $path = LocationVideos::thumbPath($id);
            if (is_file($path) && filesize($path) > 0 && !$this->option('force')) { $kept++; continue; }
            if ($this->option('dry-run')) { $this->line("would fetch {$id}  ({$v['location']})"); $got++; continue; }

            try {
                $res = Http::timeout(20)
                    ->withHeaders(['User-Agent' => 'image-audit-script/1.0 (generic client)'])
                    ->get("https://i.ytimg.com/vi/{$id}/hqdefault.jpg");
            } catch (\Throwable $e) {
                $this->warn("{$id}: " . $e->getMessage());
                $failed++;
                continue;
            }
            $body = $res->body();
            // a JPEG of real size (a removed video answers 404 with a small grey placeholder)
            if (!$res->successful() || strlen($body) < 2000 || !str_starts_with($body, "\xFF\xD8")) {
                $this->warn("{$id}: HTTP {$res->status()}, " . strlen($body) . ' bytes, skipped');
                $failed++;
                continue;
            }
            file_put_contents($path, $body);
            $got++;
            usleep(150000);
        }

        $this->info(($this->option('dry-run') ? 'To fetch' : 'Fetched') . ": {$got}, already there: {$kept}, failed: {$failed} (of " . count($videos) . ' videos).');
        return self::SUCCESS;
    }
}
