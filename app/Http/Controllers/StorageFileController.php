<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

/**
 * Fallback for /storage/{path}.
 *
 * Normally public/storage is a symlink to storage/app/public (created by
 * `php artisan storage:link` locally, and by composer's post-install hook on
 * Laravel Cloud), so the web server serves media files directly and this
 * controller never runs. It only kicks in when:
 *
 *  - the symlink is missing: the file is streamed from storage/app/public;
 *  - the file isn't on local disk at all: it was uploaded on Cloud (owner
 *    dashboard) or by the btc-check admin into this site's bucket
 *    (App\Support\MediaFiles), so we redirect there. On Cloud the bucket is
 *    the media disk (Cloud names it "public"); elsewhere the cloud_bucket disk
 *    (LARAVEL_CLOUD_DISK_CONFIG or CLOUD_BUCKET_* in .env).
 */
class StorageFileController extends Controller
{
    public function __invoke(string $path)
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0")) {
            abort(404);
        }

        $local = storage_path('app/public/' . $path);
        if (is_file($local)) {
            // 30 days in browsers and shared caches (Cloudflare), revalidated with Last-Modified / ETag
            $response = response()->file($local, [
                'Cache-Control' => 'public, max-age=2592000, stale-while-revalidate=86400',
            ]);
            $response->setAutoEtag();
            $response->isNotModified(request());
            return $response;
        }

        foreach ([(string) config('filesystems.media_disk', 'public'), 'cloud_bucket'] as $disk) {
            $cfg = config("filesystems.disks.{$disk}");
            if (is_array($cfg) && ($cfg['driver'] ?? '') === 's3' && !empty($cfg['bucket']) && !empty($cfg['url'])) {
                return redirect()->away(Storage::disk($disk)->url($path), 302)
                    ->header('Cache-Control', 'public, max-age=86400');
            }
        }

        abort(404);
    }
}
