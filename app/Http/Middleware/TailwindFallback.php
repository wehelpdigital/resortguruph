<?php

namespace App\Http\Middleware;

use App\Support\TailwindCss;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Safety net for the precompiled Tailwind stylesheet. The public layout prints TailwindCss::MARKER at
 * the end of <head>; if the page uses a Tailwind class that public/css/rg-tailwind.css does not have
 * (markup added through the admin after the last `php artisan rg:build-css`), the marker becomes the
 * play runtime, deferred, so the page still looks right. Otherwise the marker is removed.
 * The classes are logged once a day so the CSS can be rebuilt.
 */
class TailwindFallback
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!str_contains((string) $response->headers->get('Content-Type', ''), 'html') || !method_exists($response, 'getContent')) {
            return $response;
        }
        $html = $response->getContent();
        if (!is_string($html) || ($pos = strpos($html, TailwindCss::MARKER)) === false) {
            return $response;
        }

        $tags = '';
        try {
            $missing = TailwindCss::missingClasses(substr($html, $pos));
            if ($missing) {
                $tags = TailwindCss::runtimeTags(true);
                sort($missing);
                if (Cache::add('rg_tw_missing_' . md5(implode(' ', $missing)), 1, 86400)) {
                    Log::info('Tailwind classes missing from public/css/rg-tailwind.css (run php artisan rg:build-css): ' . implode(' ', array_slice($missing, 0, 40)), ['url' => $request->path()]);
                }
            }
        } catch (\Throwable $e) {
            report($e);
            $tags = TailwindCss::runtimeTags(true);
        }

        $response->setContent(substr_replace($html, $tags, $pos, strlen(TailwindCss::MARKER)));
        return $response;
    }
}
