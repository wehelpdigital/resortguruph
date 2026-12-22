<?php

namespace App\Http\Controllers;

use App\Services\BusinessBeacon;
use App\Support\Behavior;
use App\Support\Phase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * POST /bz/b: impressions and clicks of the local business cards (public/js/rg-bz.js, sendBeacon with a
 * JSON body sent as text/plain). Like /bh/c it sits outside the web middleware group: no session, no CSRF,
 * no cookies; only our own pages (same host in Origin / Referer), robots skipped, always 204.
 */
class BusinessBeaconController extends Controller
{
    public function __invoke(Request $request, BusinessBeacon $beacon)
    {
        $none = response()->noContent()->header('Cache-Control', 'no-store');
        if (!Phase::businessesOpen() || Behavior::isBot($request->userAgent())) return $none;

        foreach (['Origin', 'Referer'] as $h) {
            $v = (string) $request->headers->get($h, '');
            if ($v === '' || $v === 'null') continue;
            if (strcasecmp((string) parse_url($v, PHP_URL_HOST), $request->getHost()) !== 0) return $none;
            break;
        }

        $raw = $request->getContent();
        if ($raw === '' || strlen($raw) > 8192) return $none;
        $data = json_decode($raw, true);
        if (!is_array($data)) return $none;

        try {
            $beacon->record($data);
        } catch (\Throwable $e) {
            Log::warning('Business beacon failed: ' . $e->getMessage());
        }
        return $none;
    }
}
