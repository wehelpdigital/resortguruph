<?php

namespace App\Http\Middleware;

use App\Support\Phase;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * While self-serve listings are switched off (App\Support\Phase::listingsOpen()), the "List your business
 * / property / restaurant" buttons stored in page content (CTA blocks, hero and partner blocks edited in
 * the btc-check builder) still point at /register or /become-a-partner. On public HTML pages those links
 * go to the business inquiry form instead. Traveler sign-up links (/register?for=trips), free business
 * account links (/register?for=business, while Phase::businessesOpen()) and the sign-in, sign-up and member
 * pages are left alone.
 */
class PhaseLinks
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if (Phase::listingsOpen() || $request->is(...Phase::PRIVATE_PATHS) || $request->query('_lt')) {
            return $response;
        }
        $type = (string) $response->headers->get('Content-Type', '');
        if (!$response->isSuccessful() || !str_contains($type, 'html') || !method_exists($response, 'getContent')) {
            return $response;
        }
        $content = $response->getContent();
        if (!is_string($content) || (!str_contains($content, '/register') && !str_contains($content, '/become-a-partner'))) {
            return $response;
        }
        $form = route('business.inquiry', [], false);
        $keep = Phase::businessesOpen() ? 'trips|business' : 'trips';
        $rewritten = preg_replace(
            '~(href=["\'])(?:https?://[^/"\']+)?/(?:register(?![?&][^"\']*for=(?:' . $keep . ')\b)|become-a-partner)(?:\?[^"\']*)?(["\'])~i',
            '$1' . $form . '$2',
            $content
        );
        if (is_string($rewritten) && $rewritten !== $content) {
            $response->setContent($rewritten);
        }
        return $response;
    }
}
