<?php

namespace App\Services;

use App\Models\RgAxisEvent;
use App\Models\RgBusiness;
use App\Models\RgOwner;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Account and business events for the btc-check admin (DS AXIS): account.created, account.business_enabled,
 * business.created, business.published, business.hidden. Each event is stored in rg_axis_events and sent
 * right away (after the response on web requests); `php artisan rg:forward-events` (every 10 minutes) retries
 * the ones btc-check has not confirmed, up to MAX_ATTEMPTS times.
 *
 * POST JSON to config rg.mother_events_url (empty = rg.mother_inquiry_url with /inquiries replaced by /events),
 * header X-RG-Inquiry-Key = rg.mother_inquiry_key. Sent when btc-check answers 2xx with {"ok":true}.
 * Body: {uuid, type, occurred_at, account: {id, name, email, kind, business_enabled, signed_up_with},
 * business: {id, name, type, town, province, url, status, products}} (business only for business.* events).
 */
class AxisEvents
{
    public const TYPES = ['account.created', 'account.business_enabled', 'business.created', 'business.published', 'business.hidden'];

    public const MAX_ATTEMPTS = 20;

    /** Store an event and try to send it. $payload holds 'account' and, for business events, 'business'. */
    public static function send(string $type, array $payload): ?RgAxisEvent
    {
        try {
            $event = RgAxisEvent::create([
                'uuid' => (string) Str::uuid(),
                'type' => $type,
                'owner_id' => $payload['account']['id'] ?? null,
                'business_id' => $payload['business']['id'] ?? null,
                'payload' => $payload,
                'occurred_at' => now(),
                'attempts' => 0,
            ]);
        } catch (\Throwable $e) {
            // table not migrated yet: an event must never break a sign-up or a save
            Log::warning('AxisEvents store failed: ' . $e->getMessage());
            return null;
        }
        if (app()->runningInConsole()) {
            self::forward($event);
        } else {
            \Illuminate\Support\defer(fn () => self::forward($event->fresh() ?? $event));
        }
        return $event;
    }

    public static function forAccount(string $type, RgOwner $owner): ?RgAxisEvent
    {
        return self::send($type, ['account' => self::account($owner)]);
    }

    public static function forBusiness(string $type, RgBusiness $business): ?RgAxisEvent
    {
        $owner = $business->owner ?? RgOwner::find($business->owner_id);
        return self::send($type, [
            'account' => $owner ? self::account($owner) : ['id' => $business->owner_id],
            'business' => self::business($business),
        ]);
    }

    public static function account(RgOwner $o): array
    {
        $business = !$o->isTraveler();
        $kind = in_array($o->signup_kind, ['traveler', 'business'], true) ? $o->signup_kind : ($business ? 'business' : 'traveler');
        return [
            'id' => (int) $o->id,
            'name' => (string) $o->name,
            'email' => (string) $o->email,
            'kind' => $kind,
            'business_enabled' => $business,
            'signed_up_with' => $o->signup_method === 'google' ? 'google' : 'password',
        ];
    }

    public static function business(RgBusiness $b): array
    {
        return [
            'id' => (int) $b->id,
            'name' => (string) $b->name,
            'type' => (string) $b->type,
            'town' => $b->town,
            'province' => $b->province,
            'url' => $b->url(),
            'status' => (string) $b->status,
            'products' => (int) $b->products()->count(),
        ];
    }

    /** The JSON body btc-check receives. */
    public static function body(RgAxisEvent $e): array
    {
        return array_merge([
            'uuid' => $e->uuid,
            'type' => $e->type,
            'occurred_at' => optional($e->occurred_at ?? $e->created_at)->toIso8601String(),
        ], array_intersect_key((array) $e->payload, ['account' => 1, 'business' => 1]));
    }

    public static function url(): string
    {
        $url = trim((string) config('rg.mother_events_url'));
        if ($url !== '') {
            return $url;
        }
        $inquiry = rtrim(trim((string) config('rg.mother_inquiry_url')), '/');
        return preg_match('~/inquiries$~', $inquiry) ? (string) preg_replace('~/inquiries$~', '/events', $inquiry) : '';
    }

    public static function forward(RgAxisEvent $e): bool
    {
        if ($e->sent_at) {
            return true;
        }
        $url = self::url();
        $key = (string) config('rg.mother_inquiry_key');
        if ($url === '' || $key === '') {
            $e->forceFill(['last_error' => 'Not configured (RG_MOTHER_EVENTS_URL or RG_MOTHER_INQUIRY_URL, and RG_MOTHER_INQUIRY_KEY).'])->save();
            return false;
        }
        try {
            $res = Http::timeout(8)->acceptJson()->withHeaders(['X-RG-Inquiry-Key' => $key])->post($url, self::body($e));
            if ($res->successful() && $res->json('ok') === true) {
                $e->forceFill(['sent_at' => now(), 'last_error' => null, 'attempts' => $e->attempts + 1])->save();
                return true;
            }
            $error = 'HTTP ' . $res->status() . ($res->json('message') ? ': ' . $res->json('message') : '');
        } catch (\Throwable $ex) {
            $error = class_basename($ex) . ': ' . $ex->getMessage();
        }
        $e->forceFill(['last_error' => Str::limit($error, 250, ''), 'attempts' => $e->attempts + 1])->save();
        return false;
    }
}
