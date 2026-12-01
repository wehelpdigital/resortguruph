<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\RgAuditLog;
use App\Support\DemoLogins;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);
        // sample accounts (known passwords) only work where DEMO_LOGINS is on
        if (DemoLogins::isDemoEmail($credentials['email']) && !DemoLogins::enabled()) {
            return back()->withErrors(['email' => 'Those credentials did not match our records.'])->onlyInput('email');
        }
        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $user = Auth::user();
            if ($user->status === 'suspended') {
                Auth::logout();
                return back()->withErrors(['email' => 'This account is suspended. Contact us if you think this is a mistake.'])->onlyInput('email');
            }
            $request->session()->regenerate();
            $user->forceFill(['last_login_at' => now()])->save();
            RgAuditLog::record('owner_login');
            return redirect()->intended(route('dashboard.index'));
        }
        return back()->withErrors(['email' => 'Those credentials did not match our records.'])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        RgAuditLog::record('owner_logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }
}
