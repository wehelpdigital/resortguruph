<?php

namespace App\Http\Middleware;

use App\Support\Redirects;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 301s merged pages to the page that replaced them (database/data/redirects.php). Runs before
 * routing, so an unpublished old page or post redirects instead of answering 404.
 */
class ContentRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            if ($to = Redirects::target($request->path())) {
                $qs = $request->getQueryString();
                return redirect()->to(url($to) . ($qs ? '?' . $qs : ''), 301);
            }
        }
        return $next($request);
    }
}
