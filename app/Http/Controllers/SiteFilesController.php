<?php

namespace App\Http\Controllers;

use App\Support\SiteTags;

/**
 * /ads.txt and the verification files set in the btc-check admin (Resort Guru > Settings), see
 * App\Support\SiteTags. Both answer 404 when nothing is configured.
 */
class SiteFilesController extends Controller
{
    public function adsTxt()
    {
        $body = SiteTags::adsTxt();
        abort_if($body === '', 404);
        return response($body, 200)->header('Content-Type', 'text/plain; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    public function verificationFile(string $file)
    {
        $found = SiteTags::verificationFile($file);
        abort_if($found === null, 404);
        [$content, $type] = $found;
        return response($content, 200)->header('Content-Type', $type)
            ->header('X-Robots-Tag', 'noindex')
            ->header('Cache-Control', 'public, max-age=600');
    }
}
