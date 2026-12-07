<?php

namespace App\Http\Middleware;

use App\Support\ContentSnapshot;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Safety net for content written with absolute dev-machine URLs
 * (http://resortguruph.test/...). Those resolve locally but are broken on
 * the live site, so HTML/JSON/XML responses get them rewritten to
 * root-relative paths. The snapshot and cloud sync already clean the
 * data; this catches anything added later through the admin.
 */
class RewriteLocalUrls
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $type = (string) $response->headers->get('Content-Type', '');
        if ($response->isSuccessful() && !$response->headers->has('Content-Disposition')
            && (str_contains($type, 'html') || str_contains($type, 'json') || str_contains($type, 'xml'))
            && method_exists($response, 'getContent')) {
            $content = $response->getContent();
            if (is_string($content) && $content !== '') {
                $rewritten = ContentSnapshot::rewriteLocalUrls($content);
                // sitemap.xml / JSON-LD need absolute URLs: point them at this host.
                if ($rewritten !== $content && (str_contains($type, 'xml'))) {
                    $rewritten = str_replace(['<loc>/', '<image:loc>/'], ['<loc>' . $request->getSchemeAndHttpHost() . '/', '<image:loc>' . $request->getSchemeAndHttpHost() . '/'], $rewritten);
                }
                if (str_contains($type, 'html')) {
                    $rewritten = self::absolutizeMeta($rewritten, $request->getSchemeAndHttpHost());
                }
                if ($rewritten !== $content) {
                    $response->setContent($rewritten);
                }
            }
        }

        return $response;
    }

    /**
     * Canonical, Open Graph / Twitter image and URL tags and JSON-LD must carry absolute URLs: a
     * root-relative one (written that way, or left by the rewrite above) gets this host in front.
     */
    public static function absolutizeMeta(string $html, string $host): string
    {
        $headEnd = stripos($html, '</head>');
        if ($headEnd !== false) {
            $head = substr($html, 0, $headEnd);
            $fixed = preg_replace_callback(
                '~(<link\b[^>]*\brel="canonical"[^>]*\bhref="|<meta\b[^>]*\b(?:property|name)="(?:og:url|og:image|og:image:secure_url|twitter:image|twitter:url)"[^>]*\bcontent=")(/(?!/)[^"]*)"~i',
                fn ($m) => $m[1] . $host . $m[2] . '"',
                $head
            );
            if (is_string($fixed) && $fixed !== $head) {
                $html = $fixed . substr($html, $headEnd);
            }
        }
        if (stripos($html, 'application/ld+json') !== false) {
            $jsonHost = str_replace('/', '\/', $host);
            $fixed = preg_replace_callback('~(<script\b[^>]*application/ld\+json[^>]*>)(.*?)(</script>)~is', function ($m) use ($host, $jsonHost) {
                $json = preg_replace_callback('~(?<!\\\\)"(\\\\?/)(?![/\\\\])~', fn ($s) => '"' . ($s[1] === '/' ? $host : $jsonHost) . $s[1], $m[2]);
                return $m[1] . $json . $m[3];
            }, $html);
            if (is_string($fixed)) {
                $html = $fixed;
            }
        }
        return $html;
    }
}
