<?php

namespace App\Http\Middleware;

use App\Support\Phase;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sign in, sign up, member and admin pages answer with X-Robots-Tag: noindex, so a search engine that
 * reaches one anyway (robots.txt also disallows them) never lists it.
 */
class NoIndexPrivatePages
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $paths = Phase::hiddenPaths();
        if ($request->is(...$paths)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }
        return $response;
    }
}
