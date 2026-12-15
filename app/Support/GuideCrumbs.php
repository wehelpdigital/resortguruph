<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The breadcrumb trail of a keyword guide (/{slug}), built once for both the visible trail in the
 * page hero and the BreadcrumbList JSON-LD, so the two always agree.
 *
 *   Home > Destinations > {region} > [{province guide}] > {page}
 *   Home > Food Trip > {page}                                   (food guides)
 *
 * Researched town guides ("Tourist Spots in Lazi, Siquijor") put their province guide in the trail
 * and end with the town name. Other pages end with their title up to its first colon, with its
 * stored casing ("Top Hotels in Cebu"), a bare lower-case title being title-cased.
 */
class GuideCrumbs
{
    /** @return array<int, array{0: string, 1: string}> [name, absolute url] pairs, the page itself last */
    public static function forPage($page, $keyword, ?array $cluster): array
    {
        $crumbs = [['Home', url('/')]];
        if (($keyword->category ?? '') === 'food') {
            $crumbs[] = ['Food Trip', url('/food-trip')];
        } else {
            $crumbs[] = ['Destinations', route('destinations.index')];
            if ($cluster) $crumbs[] = [$cluster['name'], route('destinations.cluster', $keyword->cluster_tag)];
        }
        $stored = (string) ($page->h1 ?: $page->title);
        $h1 = str_contains($stored, ' ~~ ') ? explode(' ~~ ', $stored, 2)[1] : $stored;
        $name = null;
        if (($keyword->notes ?? '') === 'town-research' && preg_match('~^Tourist Spots in (.+), (.+)$~', $h1, $m)) {
            $provSlug = Str::slug('tourist spots in ' . $m[2]);
            if ($provSlug !== $page->slug && DB::table('rg_seo_pages')->where('slug', $provSlug)->where('is_published', 1)->exists()) {
                // the region page and the province guide can share a name ("Batangas > Batangas"): keep the province guide
                if (count($crumbs) > 2 && mb_strtolower(end($crumbs)[0]) === mb_strtolower($m[2])) array_pop($crumbs);
                $crumbs[] = [$m[2], url($provSlug)];
            }
            $name = $m[1];
        }
        if ($name === null) {
            $name = trim(preg_split('~:\s~', (string) $page->title, 2)[0]) ?: (string) $page->title;
            if ($name === mb_strtolower($name)) $name = ucwords($name);
        }
        $crumbs[] = [$name, url($page->canonical_url ?: $page->slug)];
        return $crumbs;
    }

    /** The trail for the page hero: the page itself has no link. */
    public static function visible(array $crumbs): array
    {
        if ($crumbs) $crumbs[count($crumbs) - 1][1] = null;
        return $crumbs;
    }

    /** The trail for SchemaGenerator::breadcrumb(). */
    public static function schema(array $crumbs): array
    {
        return array_map(fn ($c) => ['name' => $c[0], 'url' => $c[1]], $crumbs);
    }
}
