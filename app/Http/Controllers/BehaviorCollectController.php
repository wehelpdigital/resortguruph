<?php

namespace App\Http\Controllers;

use App\Services\BehaviorRecorder;
use App\Support\Behavior;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * POST /bh/c: page view measurements from public/js/rg-bh.js (sendBeacon or fetch, a JSON body sent
 * as text/plain). Outside the web middleware group: no session, no CSRF, no cookies set. Always
 * answers 204, so the page never waits on it or learns anything from it.
 */
class BehaviorCollectController extends Controller
{
    public function __invoke(Request $request, BehaviorRecorder $recorder)
    {
        $none = response()->noContent()->header('Cache-Control', 'no-store');
        if (!Behavior::collecting() || Behavior::isBot($request->userAgent())) return $none;

        // only from our own pages
        foreach (['Origin', 'Referer'] as $h) {
            $v = (string) $request->headers->get($h, '');
            if ($v === '' || $v === 'null') continue;
            if (strcasecmp((string) parse_url($v, PHP_URL_HOST), $request->getHost()) !== 0) return $none;
            break;
        }

        $raw = $request->getContent();
        if ($raw === '' || strlen($raw) > 65536) return $none;
        $data = json_decode($raw, true);
        if (!is_array($data)) return $none;

        try {
            $recorder->record($data, $request);
        } catch (\Throwable $e) {
            // tables not migrated yet, or a bad row: never an error page for a beacon
            Log::warning('Behavior collect failed: ' . $e->getMessage());
        }
        return $none;
    }
}
