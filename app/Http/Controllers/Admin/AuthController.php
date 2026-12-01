<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RgAuditLog;
use App\Support\DemoLogins;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/** Sign-in for the in-site admin. Accounts are created with `php artisan rg:admin`. */
class AuthController extends Controller
{
    public function show()
    {
        if (Auth::guard('admin')->check()) return redirect()->route('admin.dashboard');
        return response()->view('admin.login')->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = 'admin-login:' . Str::lower($data['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['email' => 'Too many attempts. Try again in ' . RateLimiter::availableIn($key) . ' seconds.'])->onlyInput('email');
        }
        $demoBlocked = DemoLogins::isDemoEmail($data['email']) && !DemoLogins::enabled();
        if ($demoBlocked || !Auth::guard('admin')->attempt($data + ['is_active' => true], $request->boolean('remember'))) {
            RateLimiter::hit($key, 300);
            return back()->withErrors(['email' => 'Those details did not match an active admin account.'])->onlyInput('email');
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();
        $admin = Auth::guard('admin')->user();
        $admin->forceFill(['last_login_at' => now()])->save();
        RgAuditLog::record('admin_login', ['target_type' => 'admin', 'target_id' => $admin->id]);
        // a member-area return address (left by the member sign-in) is not where an admin should land
        $to = (string) $request->session()->pull('url.intended', '');
        $path = (string) parse_url($to, PHP_URL_PATH);
        return redirect($path === '/admin' || str_starts_with($path, '/admin/') ? $to : route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
}
