<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * One URL per page for search engines, in a single 301:
 *  - the *.laravel.cloud address and the www / bare twin of config('rg.canonical_host') (RG_CANONICAL_HOST)
 *    go to https://{canonical host}; off while unset;
 *  - a trailing slash is dropped (Apache does this in public/.htaccess, Laravel Cloud's nginx does not);
 *  - /index.php/... goes to the path after it.
 * Only GET and HEAD; the health check (/up) is left alone so the platform can probe any host.
 */
class CanonicalUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->isMethod('GET') && !$request->isMethod('HEAD')) return $next($request);

        $path = $request->getPathInfo();
        if ($path === '/up') return $next($request);

        $uri = $request->getRequestUri();
        $qs = $request->getQueryString();
        $host = strtolower((string) config('rg.canonical_host'));
        $host = preg_replace('~^https?://~', '', rtrim($host, '/'));

        $newPath = $path;
        if (str_starts_with($uri, '/index.php')) $newPath = $path === '' ? '/' : $path;
        if ($newPath !== '/' && str_ends_with($newPath, '/')) $newPath = rtrim($newPath, '/') ?: '/';

        // only public names of this site: the *.laravel.cloud address and the www / bare twin of the
        // canonical host (never an internal host or IP the platform may use)
        $reqHost = strtolower($request->getHost());
        $wrongHost = $host !== '' && $reqHost !== $host
            && (str_ends_with($reqHost, '.laravel.cloud') || preg_replace('~^www\.~', '', $reqHost) === preg_replace('~^www\.~', '', $host));
        $pathChanged = $newPath !== $path || str_starts_with($uri, '/index.php');
        if (!$wrongHost && !$pathChanged) return $next($request);

        $base = $wrongHost ? 'https://' . $host : $request->getSchemeAndHttpHost();
        // the path as the client sent it (still URL-encoded), minus the parts dropped above
        $rawPath = strtok($uri, '?');
        if (str_starts_with($rawPath, '/index.php')) $rawPath = substr($rawPath, strlen('/index.php')) ?: '/';
        if ($rawPath !== '/' && str_ends_with($rawPath, '/')) $rawPath = rtrim($rawPath, '/') ?: '/';

        return redirect()->to($base . $rawPath . ($qs !== null && $qs !== '' ? '?' . $qs : ''), 301);
    }
}
