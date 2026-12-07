<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * The public pages load the precompiled public/css/rg-tailwind.css (built by `php artisan rg:build-css`)
 * instead of building their CSS in the browser with the Tailwind play runtime.
 *
 * The play runtime is still used:
 *  - by the block-builder live editor (?_lt=), which injects new markup while editing;
 *  - with ?_tw=play outside production, to compare a page against the old way;
 *  - as a safety net: App\Http\Middleware\TailwindFallback replaces MARKER with the runtime (deferred)
 *    when the rendered page uses a Tailwind class the build has not seen (new admin markup).
 */
class TailwindCss
{
    public const MARKER = '<!--rg:tw-fallback-->';

    public const RUNTIME = '/vendor/tailwind/tailwind-3.4.17-forms-typography.js';

    public const CONFIG = '/vendor/tailwind/rg-tailwind-config.js';

    private static ?array $manifest = null;

    private static ?array $classList = null;

    public static function manifest(): array
    {
        if (self::$manifest === null) {
            $file = base_path('resources/tailwind/manifest.php');
            self::$manifest = is_file($file) ? (require $file) : [];
        }
        return self::$manifest;
    }

    /** True when the page should use the play runtime instead of the built stylesheet. */
    public static function usePlayRuntime(?Request $request = null): bool
    {
        $request ??= request();
        if ($request->query('_lt')) {
            return true;
        }
        if (empty(self::manifest()['version']) || !is_file(public_path('css/rg-tailwind.css'))) {
            return true;
        }
        return $request->query('_tw') === 'play' && !app()->environment('production');
    }

    public static function stylesheetUrl(): string
    {
        return '/css/rg-tailwind.css?v=' . (self::manifest()['version'] ?? '0');
    }

    /** The runtime + config scripts, deferred (safety net) or blocking (live editor, ?_tw=play). */
    public static function runtimeTags(bool $defer): string
    {
        $d = $defer ? ' defer' : '';
        return '<script' . $d . ' src="' . self::RUNTIME . '"></script><script' . $d . ' src="' . self::CONFIG . '"></script>';
    }

    /**
     * Tailwind class names used in $html's class attributes that the built stylesheet does not have.
     *
     * @return list<string>
     */
    public static function missingClasses(string $html): array
    {
        $m = self::manifest();
        if (empty($m['classes'])) {
            return [];
        }
        if (!preg_match_all('~\sclass\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i', $html, $hits, PREG_SET_ORDER)) {
            return [];
        }
        $seen = [];
        foreach ($hits as $hit) {
            $val = $hit[1] !== '' ? $hit[1] : ($hit[2] ?? '');
            if ($val === '') {
                continue;
            }
            if (str_contains($val, '&')) {
                $val = html_entity_decode($val, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
            foreach (preg_split('~\s+~', $val, -1, PREG_SPLIT_NO_EMPTY) as $t) {
                $seen[$t] = true;
            }
        }
        $missing = [];
        foreach ($seen as $t => $_) {
            $t = (string) $t;
            if (isset($m['classes'][$t]) || isset($m['known'][$t])) {
                continue;
            }
            if (self::isUtility($t)) {
                $missing[] = $t;
            }
        }
        return $missing;
    }

    /** Could Tailwind generate CSS for this class name? (variants, "!" and "-" prefixes, opacity modifiers, arbitrary values) */
    public static function isUtility(string $token): bool
    {
        $base = self::baseOf($token);
        if ($base === '') {
            return false;
        }
        // arbitrary property: [mask-type:alpha]
        if ($base[0] === '[') {
            return str_contains($base, ':') && str_ends_with($base, ']');
        }
        $roots = self::manifest()['roots'] ?? [];
        if (!isset($roots[self::root($base)])) {
            return false; // rg-*, gh-*, page-*, splide__* ... never a utility
        }
        $bare = ltrim($base, '-');
        if (str_contains($bare, '[')) {
            return true; // w-[13px], bg-[#fff], grid-cols-[1fr_2fr]
        }
        self::$classList ??= (function () {
            $file = base_path('resources/tailwind/classlist.php');
            return is_file($file) ? (require $file) : [];
        })();
        if (isset(self::$classList[$bare]) || isset(self::$classList[$base])) {
            return true;
        }
        // opacity / line-height modifier: bg-black/50, text-sm/6
        $slash = strrpos($bare, '/');
        return $slash !== false && isset(self::$classList[substr($bare, 0, $slash)]);
    }

    /** First segment of a utility ("-mt-2" -> "mt", "grid-cols-3" -> "grid", "bg-[#fff]" -> "bg"). */
    public static function root(string $class): string
    {
        $class = ltrim($class, '-!');
        return substr($class, 0, strcspn($class, '-/['));
    }

    /** "md:hover:!-mt-2" -> "-mt-2" (the utility without its variants and important flag). */
    private static function baseOf(string $token): string
    {
        $depth = 0;
        $last = 0;
        $len = strlen($token);
        for ($i = 0; $i < $len; $i++) {
            $c = $token[$i];
            if ($c === '[' || $c === '(') {
                $depth++;
            } elseif ($c === ']' || $c === ')') {
                $depth--;
            } elseif ($c === ':' && $depth === 0) {
                $last = $i + 1;
            }
        }
        $base = substr($token, $last);
        if (str_starts_with($base, '!')) {
            $base = substr($base, 1);
        }
        return $base;
    }
}
