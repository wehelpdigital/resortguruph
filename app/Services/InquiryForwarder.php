<?php

namespace App\Services;

use App\Models\RgBusinessInquiry;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Sends a business inquiry to the btc-check admin's intake endpoint (config rg.mother_inquiry_url,
 * shared key rg.mother_inquiry_key in the X-RG-Inquiry-Key header). The admin answers {"ok":true}
 * once it holds the inquiry; until then forwarded_at stays empty and `php artisan rg:forward-inquiries`
 * (scheduled) tries again.
 */
class InquiryForwarder
{
    public static function forward(RgBusinessInquiry $q): bool
    {
        $url = (string) config('rg.mother_inquiry_url');
        $key = (string) config('rg.mother_inquiry_key');
        if ($url === '' || $key === '') {
            $q->forceFill(['forward_error' => 'Forwarding is not configured (RG_MOTHER_INQUIRY_URL / RG_MOTHER_INQUIRY_KEY).'])->save();
            return false;
        }
        try {
            $res = Http::timeout(8)->acceptJson()->withHeaders(['X-RG-Inquiry-Key' => $key])->post($url, self::payload($q));
            if ($res->successful() && $res->json('ok') === true) {
                $q->forceFill(['forwarded_at' => now(), 'forward_error' => null, 'forward_attempts' => $q->forward_attempts + 1])->save();
                return true;
            }
            $error = 'HTTP ' . $res->status() . ($res->json('message') ? ': ' . $res->json('message') : '');
        } catch (\Throwable $e) {
            $error = class_basename($e) . ': ' . $e->getMessage();
        }
        $q->forceFill(['forward_error' => Str::limit($error, 250, ''), 'forward_attempts' => $q->forward_attempts + 1])->save();
        return false;
    }

    /** What the admin receives: the form fields, where it came from and when. */
    public static function payload(RgBusinessInquiry $q): array
    {
        return [
            'uuid' => $q->uuid,
            'business_name' => $q->business_name,
            'business_type' => $q->business_type,
            'town' => $q->town,
            'province' => $q->province,
            'contact_name' => $q->contact_name,
            'email' => $q->email,
            'phone' => $q->phone,
            'website' => $q->website,
            'message' => $q->message,
            'source_url' => $q->source_url,
            'consent' => (bool) $q->consent,
            'origin' => $q->origin,
            'submitted_at' => optional($q->created_at)->toIso8601String(),
        ];
    }
}
