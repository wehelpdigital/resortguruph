<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm()
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        // without a real mailer (MAIL_MAILER unset in Laravel Cloud) the link would only reach the log
        if (app()->isProduction() && in_array(config('mail.default'), ['log', 'array'], true)) {
            Log::warning('Password reset asked for, but MAIL_MAILER is "' . config('mail.default') . '": set the MAIL_* variables to send it.');
            return back()->withInput()->withErrors(['email' => 'We cannot send email from the site yet, so reset links are not working. Please contact us and we will help you get back in.']);
        }

        try {
            Password::broker('owners')->sendResetLink($request->only('email'));
        } catch (\Throwable $e) {
            // usually the mailer: no MAIL_* settings, or the provider refused the message
            Log::error('Password reset email failed: ' . $e->getMessage());
            return back()->withInput()->withErrors(['email' => 'We could not send the email just now. Please try again in a few minutes.']);
        }

        // the same answer whether or not the address has an account (and while a link was sent a minute ago)
        return back()->withInput()->with('flash', 'If that email has an account, a reset link is on its way. It can take a few minutes, and check your spam folder too.');
    }
}
