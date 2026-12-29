<?php

namespace App\Http\Controllers;

use App\Services\BehaviorReports;
use App\Services\StoreTraffic;
use App\Support\Behavior;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

/**
 * GET /bh/api/{report}: visitor behavior reports for the btc-check admin (TouristGuidePh > Visitor
 * Behavior). The admin sends the shared key in X-RG-Insights-Key (RG_INSIGHTS_KEY, else the
 * inquiry key both apps already share). Reports carry no personal data: no IPs, no account ids,
 * visitor ids cut to six characters. stores and store are the store owners' business pages
 * (App\Services\StoreTraffic, for TouristGuidePh > Store traffic).
 */
class BehaviorApiController extends Controller
{
    private const REPORTS = ['status', 'overview', 'pages', 'paths', 'page', 'heatmap', 'sessions', 'session', 'events', 'flows', 'live', 'stores', 'store'];

    public function __invoke(Request $request, string $report)
    {
        $key = Behavior::apiKey();
        $sent = (string) ($request->header('X-RG-Insights-Key') ?: $request->header('X-RG-Inquiry-Key'));
        if ($key === '' || !hash_equals($key, $sent)) {
            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }
        if (!in_array($report, self::REPORTS, true)) {
            return response()->json(['ok' => false, 'message' => 'Unknown report'], 404);
        }
        if ($report === 'status') {
            return $this->json(BehaviorReports::status());
        }
        foreach (Behavior::TABLES as $t) {
            if (!Schema::hasTable($t)) return response()->json(['ok' => false, 'message' => 'The behavior tables are not migrated yet.'], 503);
        }

        $r = new BehaviorReports($request->query('from'), $request->query('to'));
        $q = fn (string $k) => is_string($v = $request->query($k)) ? mb_substr(trim($v), 0, 255) : null;
        $data = match ($report) {
            'overview' => $r->overview(),
            'pages' => $r->pages(['sort' => $q('sort'), 'dir' => $q('dir'), 'type' => $q('type'), 'q' => $q('q'), 'page' => $q('page'), 'per' => $q('per'), 'min' => $q('min')]),
            'paths' => $r->paths($q('q')),
            'page' => $r->page((string) ($q('path') ?? '/')),
            'heatmap' => $r->heatmap((string) ($q('path') ?? '/'), (string) ($q('device') ?? 'desktop')),
            'sessions' => $r->sessionList(['page' => $q('page'), 'source' => $q('source'), 'device' => $q('device'), 'country' => $q('country'), 'path' => $q('path'), 'event' => $q('event'), 'returning' => $q('returning'), 'min_views' => $q('min_views')]),
            'session' => $r->session((int) $q('id')),
            'events' => $r->events(),
            'flows' => $r->flows(),
            'live' => $r->live(),
            'stores' => (new StoreTraffic($q('from'), $q('to')))->stores(['q' => $q('q'), 'owner' => $q('owner'), 'status' => $q('status'), 'sort' => $q('sort'), 'dir' => $q('dir'), 'page' => $q('page'), 'per' => $q('per')]),
            'store' => (new StoreTraffic($q('from'), $q('to')))->store((int) $q('id')),
        };
        return $this->json($data);
    }

    private function json(array $data)
    {
        return response()->json(['ok' => true] + $data, 200, ['Cache-Control' => 'no-store'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
