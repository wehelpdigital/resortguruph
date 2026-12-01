<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** /admin pages: a signed-in, active admin account (guard "admin"). Editors cannot manage settings. */
class EnsureActiveAdmin
{
    public function handle(Request $request, Closure $next, ?string $role = null): Response
    {
        $admin = Auth::guard('admin')->user();
        if (!$admin || !$admin->is_active) {
            Auth::guard('admin')->logout();
            return redirect()->route('admin.login');
        }
        if ($role === 'admin' && $admin->role !== 'admin') abort(403);
        // admin pages are never indexed or cached by shared caches
        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Cache-Control', 'no-store, private');
        return $response;
    }
}
