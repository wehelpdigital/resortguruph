<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\RgAdmin;
use App\Models\RgAuditLog;
use App\Models\RgOwner;
use App\Services\AxisEvents;
use App\Services\GoogleOAuth;
use App\Support\Phase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * "Continue with Google" on /login, /register (members) and /admin/login (the admin).
 * GET /auth/google?area=owner|admin&for=trips|business sends the browser to Google; Google sends it back to
 * GET /auth/google/callback (the one redirect URI for both areas: the area travels in the session with the
 * state). Members: the account with this Google id, else the account with this email (the Google id is linked
 * to it), else a new account (traveler or business, as picked on the sign-up page), email verified.
 * Admin: only an existing active rg_admins account with this email; never creates admins.
 */
class GoogleController extends Controller
{
    public function redirect(Request $request, GoogleOAuth $google)
    {
        $area = $request->query('area') === 'admin' ? 'admin' : 'owner';
        if (!GoogleOAuth::enabled() || ($area === 'owner' && !Phase::accountsOpen())) {
            abort(404);
        }
        $for = in_array($request->query('for'), ['trips', 'business'], true) ? $request->query('for') : null;
        $state = Str::random(40);
        $request->session()->put('google_oauth', ['state' => $state, 'area' => $area, 'for' => $for, 'at' => time()]);
        return redirect()->away($google->authUrl($state));
    }

    public function callback(Request $request, GoogleOAuth $google)
    {
        $s = (array) $request->session()->pull('google_oauth', []);
        $area = ($s['area'] ?? 'owner') === 'admin' ? 'admin' : 'owner';
        $back = $area === 'admin' ? 'admin.login' : 'login';
        if (!GoogleOAuth::enabled()) {
            abort(404);
        }
        $state = (string) $request->query('state', '');
        if (empty($s['state']) || $state === '' || !hash_equals((string) $s['state'], $state) || time() - (int) ($s['at'] ?? 0) > 900) {
            return redirect()->route($back)->withErrors(['email' => 'That Google sign-in took too long or came from another window. Please try again.']);
        }
        if ($request->filled('error') || !$request->filled('code')) {
            return redirect()->route($back)->withErrors(['email' => 'Google sign-in was cancelled.']);
        }
        try {
            $g = $google->user((string) $request->query('code'));
        } catch (\Throwable $e) {
            Log::warning('Google sign-in failed: ' . $e->getMessage());
            return redirect()->route($back)->withErrors(['email' => 'Google sign-in did not go through. Please try again, or use your email and password.']);
        }
        if (!$g['email_verified']) {
            return redirect()->route($back)->withErrors(['email' => 'Google has not verified the email of that account, so it cannot be used to sign in here.']);
        }
        return $area === 'admin' ? $this->admin($request, $g) : $this->owner($request, $g, $s['for'] ?? null);
    }

    private function admin(Request $request, array $g)
    {
        $admin = RgAdmin::where('email', $g['email'])->where('is_active', true)->first();
        if (!$admin) {
            return redirect()->route('admin.login')->withErrors(['email' => 'No active admin account uses ' . $g['email'] . '.']);
        }
        Auth::guard('admin')->login($admin);
        $request->session()->regenerate();
        $admin->forceFill(['last_login_at' => now()])->save();
        RgAuditLog::record('admin_login', ['target_type' => 'admin', 'target_id' => $admin->id, 'meta' => ['with' => 'google']]);
        $to = (string) $request->session()->pull('url.intended', '');
        $path = (string) parse_url($to, PHP_URL_PATH);
        return redirect($path === '/admin' || str_starts_with($path, '/admin/') ? $to : route('admin.dashboard'));
    }

    private function owner(Request $request, array $g, ?string $for)
    {
        $owner = RgOwner::where('google_id', $g['sub'])->first();
        $created = false;
        if (!$owner) {
            $owner = RgOwner::whereRaw('LOWER(email) = ?', [$g['email']])->first();
            if ($owner) {
                if ($owner->google_id && $owner->google_id !== $g['sub']) {
                    return redirect()->route('login')->withErrors(['email' => 'This email is linked to another Google account. Sign in with your password instead.']);
                }
                $owner->forceFill(['google_id' => $g['sub'], 'email_verified_at' => $owner->email_verified_at ?? now()])->save();
            }
        }
        if (!$owner) {
            $business = $for === 'business' && (Phase::businessesOpen() || Phase::listingsOpen());
            $owner = RgOwner::create([
                'name' => Str::limit($g['name'], 120, ''),
                'email' => $g['email'],
                'password' => Hash::make(Str::random(64)),
                'status' => 'active',
                'account_type' => $business ? 'business' : 'traveler',
                'email_verified_at' => now(),
                'google_id' => $g['sub'],
                'signup_method' => 'google',
                'signup_kind' => $business ? 'business' : 'traveler',
                'business_enabled_at' => $business ? now() : null,
            ]);
            $created = true;
        }
        if ($owner->status === 'suspended') {
            return redirect()->route('login')->withErrors(['email' => 'This account is suspended. Contact us if you think this is a mistake.']);
        }
        Auth::guard('web')->login($owner);
        $request->session()->regenerate();
        $owner->forceFill(['last_login_at' => now()])->save();
        if ($created) {
            RgAuditLog::record('owner_registered', ['target_type' => 'owner', 'target_id' => $owner->id, 'meta' => ['with' => 'google']]);
            AxisEvents::forAccount('account.created', $owner);
            // the next page (layouts/partials/sign-up-event) sends sign_up to GA4, once
            $request->session()->flash('signed_up', 'google');
            if (!$owner->isTraveler() && Phase::businessesOpen()) {
                return redirect()->route('dashboard.businesses.create')->with('flash', 'Welcome. Add your business: it goes live once the details are complete.');
            }
            if ($owner->isTraveler()) {
                return redirect()->intended(route('dashboard.trips.index'))->with('flash', 'Welcome. Start a trip, or save places from any town guide with Save to trip.');
            }
            return redirect()->route('dashboard.resorts.create')->with('flash', 'Welcome to Tourist Guide Ph. Add your first resort to get listed.');
        }
        RgAuditLog::record('owner_login', ['meta' => ['with' => 'google']]);
        return redirect()->intended(route('dashboard.index'));
    }
}
