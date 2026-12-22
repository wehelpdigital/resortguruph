<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * "Continue with Google" (OpenID Connect, authorization code flow) for members and the admin, written on
 * Laravel's HTTP client: the browser goes to Google's consent page, comes back to /auth/google/callback with a
 * code, and the code is exchanged for the person's Google id ("sub"), email, whether Google verified it, and
 * name. Config services.google (GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_REDIRECT_URI).
 * See App\Http\Controllers\Auth\GoogleController for what happens with the result.
 */
class GoogleOAuth
{
    public const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    public const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public static function enabled(): bool
    {
        return trim((string) config('services.google.client_id')) !== '' && trim((string) config('services.google.client_secret')) !== '';
    }

    /** The redirect URI registered with Google: GOOGLE_REDIRECT_URI, else https://<this host>/auth/google/callback. */
    public static function redirectUri(): string
    {
        $uri = trim((string) config('services.google.redirect'));
        return $uri !== '' ? $uri : url('/auth/google/callback');
    }

    public function authUrl(string $state): string
    {
        return self::AUTH_URL . '?' . http_build_query([
            'client_id' => (string) config('services.google.client_id'),
            'redirect_uri' => self::redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
            'access_type' => 'online',
        ]);
    }

    /**
     * Exchange the code for the signed-in Google account.
     *
     * @return array{sub: string, email: string, email_verified: bool, name: string}
     * @throws \RuntimeException when Google does not answer with an account
     */
    public function user(string $code): array
    {
        $token = Http::asForm()->acceptJson()->timeout(10)->post(self::TOKEN_URL, [
            'code' => $code,
            'client_id' => (string) config('services.google.client_id'),
            'client_secret' => (string) config('services.google.client_secret'),
            'redirect_uri' => self::redirectUri(),
            'grant_type' => 'authorization_code',
        ]);
        $access = (string) $token->json('access_token', '');
        if (!$token->successful() || $access === '') {
            throw new \RuntimeException('Google token exchange failed (HTTP ' . $token->status() . ': ' . (string) $token->json('error', 'no token') . ')');
        }
        $info = Http::withToken($access)->acceptJson()->timeout(10)->get(self::USERINFO_URL);
        $sub = (string) $info->json('sub', '');
        $email = strtolower(trim((string) $info->json('email', '')));
        if (!$info->successful() || $sub === '' || $email === '') {
            throw new \RuntimeException('Google did not return the account (HTTP ' . $info->status() . ')');
        }
        $verified = $info->json('email_verified');
        return [
            'sub' => $sub,
            'email' => $email,
            'email_verified' => $verified === true || $verified === 'true',
            'name' => trim((string) $info->json('name', '')) ?: (string) strstr($email, '@', true),
        ];
    }
}
