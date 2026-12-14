<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\RgAuditLog;
use App\Models\RgOwner;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/** The page the emailed reset link opens, and the new password it saves. */
class ResetPasswordController extends Controller
{
    public function showResetForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $status = Password::broker('owners')->reset($data, function (RgOwner $owner, string $password) {
            // the model's "hashed" cast hashes it
            $owner->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($owner));
            RgAuditLog::record('owner_password_reset', ['target_type' => 'owner', 'target_id' => $owner->id]);
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->withInput(['email' => $data['email']])
                ->with('flash', 'Your password is changed. Sign in with the new one.');
        }

        return back()->withInput($request->only('email'))->withErrors([
            'email' => $status === Password::RESET_THROTTLED
                ? 'Please wait a minute before trying again.'
                : 'This reset link is no longer valid. It may have expired or been used already. Ask for a new one below.',
        ]);
    }
}
