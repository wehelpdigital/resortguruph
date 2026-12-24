<?php

namespace App\Support;

/**
 * Small helpers for the public layout's <head> (page speed).
 */
class PageAssets
{
    /** The two font files every page paints with above the fold (body Inter, headings Plus Jakarta Sans). */
    public const PRELOAD_FONTS = [
        '/vendor/fonts/inter-latin-56724408.woff2',
        '/vendor/fonts/plus-jakarta-sans-latin-fdb05bf0.woff2',
    ];

    private static ?string $fontCss = null;

    /**
     * <link rel="preload"> for the page's LCP photo: the first <img fetchpriority="high"> in the page
     * body (App\Support\Img marks the hero photo that way), with its srcset / sizes. Empty when the view
     * already pushed its own image preload (home showcase) or has no such image.
     */
    public static function lcpPreload(string $bodyHtml, string $headStack): string
    {
        if ($bodyHtml === '' || str_contains($headStack, 'as="image"')
            || !preg_match('~<img\b[^>]*\bfetchpriority=["\']high["\'][^>]*>~i', $bodyHtml, $m)) {
            return '';
        }
        $tag = $m[0];
        $attr = function (string $name) use ($tag): string {
            return preg_match('~\s' . $name . '\s*=\s*"([^"]*)"~i', $tag, $a) ? $a[1] : '';
        };
        $src = $attr('src');
        if ($src === '' || str_starts_with($src, 'data:')) {
            return '';
        }
        $out = '<link rel="preload" as="image" href="' . $src . '"';
        if (($srcset = $attr('srcset')) !== '') {
            $out .= ' imagesrcset="' . $srcset . '"';
            if (($sizes = $attr('sizes')) !== '') {
                $out .= ' imagesizes="' . $sizes . '"';
            }
        }
        return $out . ' fetchpriority="high">';
    }

    /**
     * public/css/rg-tailwind.css for a <style> in the page, so the first paint does not wait for a second
     * file. Used on the keyword guides, where most visits start; '' when it cannot be read (the layout
     * then links the file as on the other pages).
     */
    public static function tailwindCss(): string
    {
        $css = @file_get_contents(public_path('css/rg-tailwind.css'));
        return is_string($css) && stripos($css, '</style') === false ? trim($css) : '';
    }

    /**
     * public/vendor/fonts/fonts.css, inlined (one render-blocking request less): comments and
     * whitespace dropped, font URLs made root-relative.
     */
    public static function fontFaceCss(): string
    {
        if (self::$fontCss !== null) {
            return self::$fontCss;
        }
        $css = @file_get_contents(public_path('vendor/fonts/fonts.css'));
        if (!is_string($css) || $css === '') {
            return self::$fontCss = '';
        }
        $css = preg_replace('~/\*.*?\*/~s', '', $css);
        $css = preg_replace('~url\((["\']?)(?![a-z]+:|/)~i', 'url($1/vendor/fonts/', $css);
        $css = preg_replace('~\s*([{};:,])\s*~', '$1', $css);
        $css = preg_replace('~\s+~', ' ', $css);
        return self::$fontCss = trim(str_replace(';}', '}', $css));
    }
}
