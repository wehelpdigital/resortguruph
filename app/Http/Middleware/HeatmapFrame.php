<?php

namespace App\Http\Middleware;

use App\Support\Behavior;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A page opened with ?_hm=1 is the heatmap view the btc-check admin shows in a frame. The edge sends
 * X-Frame-Options: deny on every page; a CSP frame-ancestors directive takes precedence over it in
 * browsers, so these pages name the admin's origin (Behavior::adminOrigins()) and nobody else may
 * frame them. Other pages are left alone.
 */
class HeatmapFrame
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (!Behavior::heatmapMode($request)) return $response;
        $origins = implode(' ', Behavior::adminOrigins());
        $response->headers->set('Content-Security-Policy', trim("frame-ancestors 'self' " . $origins));
        $response->headers->remove('X-Frame-Options');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }
}
