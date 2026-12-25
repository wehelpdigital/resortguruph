<?php

namespace App\Http\Middleware;

use App\Http\Controllers\KeywordPageController;
use App\Models\RgSeoPage;
use App\Models\RgSetting;
use App\Support\TailwindCss;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the finished HTML of a keyword guide (/{slug}) for six hours, so the next visitor does not wait
 * for its blocks to be rendered again. Production only, and only for signed-out visitors on the plain
 * address (no query string: live editor, heatmap and paginated requests are always rendered).
 *
 * The visitor's form token is taken out before the page is stored and each visitor gets their own back.
 * An edit of the page or its blocks, a published review, a change of the recommended businesses or of the
 * settings renders the page again (signature()); other changes (menus, links to other guides) show within six
 * hours. A page with recommended businesses is kept ten minutes, so they still take turns (BusinessRecs::rotate).
 * One entry per page, in the file store, which a deploy empties.
 */
class GuidePageCache
{
    private const SECONDS = 21600;
    private const SECONDS_WITH_RECS = 600;
    private const TOKEN = '%%rg-guide-form-token%%';

    public function handle(Request $request, Closure $next): Response
    {
        $page = $request->route('page');
        if (!$page instanceof RgSeoPage || !$page->is_published || !$this->cacheable($request)) return $next($request);

        $token = (string) csrf_token();
        if ($token === '') return $next($request);

        $key = 'rg_guide_page_' . $page->id;
        $sign = null;
        try {
            $sign = $this->signature($page);
            $hit = Cache::store('file')->get($key);
            if (is_array($hit) && ($hit['sign'] ?? '') === $sign) {
                $html = gzuncompress((string) $hit['html']);
                if (is_string($html) && $html !== '') {
                    KeywordPageController::countView($request, $page);
                    return response(str_replace(self::TOKEN, $token, $html), 200, ['Content-Type' => 'text/html; charset=UTF-8']);
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        $response = $next($request);

        if ($sign !== null && $response->getStatusCode() === 200
            && str_contains((string) $response->headers->get('Content-Type', ''), 'html')) {
            try {
                $html = $response->getContent();
                if (is_string($html) && $html !== '') {
                    $seconds = str_contains($html, 'id="bz-recs-h"') ? self::SECONDS_WITH_RECS : self::SECONDS;
                    Cache::store('file')->put($key, ['sign' => $sign, 'html' => gzcompress(str_replace($token, self::TOKEN, $html))], $seconds);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }
        return $response;
    }

    private function cacheable(Request $request): bool
    {
        if (!app()->environment('production') || !$request->isMethod('GET') || $request->getQueryString() !== null) return false;
        if (!$request->hasSession() || $request->session()->has('review_status') || $request->session()->has('errors')) return false;
        foreach (['web', 'owner', 'admin'] as $guard) {
            if (Auth::guard($guard)->check()) return false;
        }
        return true;
    }

    /** Changes with the site address, the code, the stylesheet, the page row, its blocks, reviews, businesses and settings. */
    private function signature(RgSeoPage $page): string
    {
        $reviews = DB::table('rg_destination_reviews')->where('status', 'published')
            ->selectRaw('count(*) as n, max(updated_at) as last_edit')->first();
        // the settings as the page reads them (RgSetting keeps them five minutes), not as the table has them now
        RgSetting::get('site_name');
        $settings = Cache::get('rg_settings_all');
        $blocks = DB::table('rg_content_blocks')->where('owner_type', 'seo_page')->where('owner_id', $page->id)
            ->selectRaw('count(*) as n, max(id) as last_id, max(updated_at) as last_edit')->first();
        return md5(implode('|', [
            url('/'),
            (int) @filemtime(resource_path('views/keyword-guide.blade.php')),
            TailwindCss::stylesheetUrl(),
            $page->slug,
            (string) $page->getRawOriginal('updated_at'),
            (int) ($blocks->n ?? 0),
            (int) ($blocks->last_id ?? 0),
            (string) ($blocks->last_edit ?? ''),
            (int) ($reviews->n ?? 0),
            (string) ($reviews->last_edit ?? ''),
            (string) Cache::get('biz_recs_ver', '0'), // App\Services\BusinessRecs::flush()
            $settings ? $settings->map(fn ($s) => (string) $s->value)->toJson() : '',
        ]));
    }
}
