<?php

namespace App\Http\Controllers;

use App\Support\SocialImage;

/**
 * GET /og/{path}: the 1200 x 630 share card of a photo under /storage/... or /images/... (App\Support\SocialImage).
 * A path whose photo is not a .jpg carries an extra ".jpg" (/og/images/hero.webp.jpg). Outside the web
 * middleware group: no session cookie, so shared caches can keep the card.
 */
class SocialImageController extends Controller
{
    public function __invoke(string $path)
    {
        $path = ltrim(str_replace('\\', '/', rawurldecode($path)), '/');
        $rel = preg_match('~^(.+\.(?:jpe?g|png|webp|gif))\.jpg$~i', $path, $m) ? $m[1] : $path;
        $file = SocialImage::cached($rel);
        if ($file === null) abort(404);

        $response = response()->file($file, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=2592000, stale-while-revalidate=86400',
            'X-Robots-Tag' => 'noindex',
        ]);
        $response->setAutoEtag();
        $response->isNotModified(request());
        return $response;
    }
}
