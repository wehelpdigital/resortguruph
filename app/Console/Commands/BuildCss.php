<?php

namespace App\Console\Commands;

use App\Support\TailwindCss;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Process\Process;

/**
 * Rebuild public/css/rg-tailwind.css, the precompiled Tailwind 3.4.17 stylesheet of the public pages.
 *
 *  1. Writes the markup stored in the database (content blocks, SEO pages, blog posts, static pages,
 *     settings, listings...) to storage/app/tailwind-content/ (not committed), because admins put
 *     Tailwind classes in that HTML too.
 *  2. Runs tools/css/build.cjs (Tailwind CLI libraries, same config as the play runtime) over the
 *     views, app/, config/, database/data and that dump.
 *  3. Writes resources/tailwind/manifest.php (version + class names in the CSS + custom class names
 *     seen in the markup) and resources/tailwind/classlist.php (every static Tailwind class name),
 *     read by App\Http\Middleware\TailwindFallback.
 *
 * Commit public/css/rg-tailwind.css and resources/tailwind/*.php afterwards. Markup added later
 * through the admin that uses a class the build has not seen still works: the middleware then adds
 * the play runtime to that page (deferred) and logs the classes, so run this command again.
 */
class BuildCss extends Command
{
    protected $signature = 'rg:build-css {--skip-dump : Reuse the last database dump in storage/app/tailwind-content}';

    protected $description = 'Precompile the public Tailwind CSS (scans views, app code and the HTML stored in the database)';

    /** table => columns holding markup or JSON with markup (only those that exist are read). */
    private const SOURCES = [
        'rg_content_blocks' => ['payload_json'],
        'rg_seo_pages' => ['hero_html', 'intro_html', 'body_html', 'fallback_listing_html', 'faq_json', 'wwww_json', 'tldr', 'title', 'h1'],
        'rg_blog_posts' => ['content_html', 'tldr', 'wwww_json', 'excerpt', 'subtitle'],
        'rg_static_pages' => ['content_html'],
        'rg_settings' => ['value'],
        'rg_fiestas' => ['summary', 'meta_description'],
        'rg_tourist_spots' => ['description'],
        'rg_resorts' => ['description_html', 'amenities_json'],
        'rg_restaurants' => ['description_html'],
        'rg_adventures' => ['description_html'],
        'rg_partners' => ['description'],
        'rg_authors' => ['bio'],
    ];

    /** @var array<string,true> whitespace-separated pieces of every stored string */
    private array $chunks = [];

    /** @var array<string,true> class attribute tokens (entity-decoded) */
    private array $classTokens = [];

    public function handle(): int
    {
        $dir = storage_path('app/tailwind-content');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        if (!$this->option('skip-dump')) {
            $this->info('Dumping stored markup from the database...');
            $this->dumpDatabase();
            file_put_contents($dir . '/db-content.txt', implode("\n", array_keys($this->chunks)));
            $this->line(sprintf('  %s distinct pieces, %s class names', number_format(count($this->chunks)), number_format(count($this->classTokens))));
        } elseif (is_file($dir . '/db-class-tokens.json')) {
            $this->classTokens = array_fill_keys(json_decode((string) file_get_contents($dir . '/db-class-tokens.json'), true) ?: [], true);
        }
        // decoded class attribute values as their own lines, so "[&>li]:mb-2" stored as "[&amp;>li]:mb-2" is seen
        file_put_contents($dir . '/db-classes.txt', implode("\n", array_keys($this->classTokens)));
        file_put_contents($dir . '/db-class-tokens.json', json_encode(array_keys($this->classTokens)));

        $tools = base_path('tools/css');
        if (!is_dir($tools . '/node_modules')) {
            $this->info('Installing the build tools (npm ci in tools/css)...');
            if (!$this->runProcess(['npm', 'ci', '--no-audit', '--no-fund'], $tools)) {
                return self::FAILURE;
            }
        }

        $this->info('Building public/css/rg-tailwind.css...');
        if (!$this->runProcess(['node', 'build.cjs'], $tools)) {
            return self::FAILURE;
        }

        $meta = json_decode((string) file_get_contents($dir . '/build-meta.json'), true);
        $css = (string) file_get_contents(public_path('css/rg-tailwind.css'));
        $classes = array_fill_keys($meta['classes'], 1);

        // Custom (non-Tailwind) class names already in the markup: the middleware skips them quickly.
        $known = $this->classTokens + $this->sourceClassTokens();
        $known = array_diff_key($known, $classes);
        $known = array_filter(array_map(fn () => 1, $known), fn ($v, $k) => $k !== '' && strlen($k) < 80, ARRAY_FILTER_USE_BOTH);
        ksort($known);

        $roots = [];
        foreach ($meta['classList'] as $c) {
            $roots[TailwindCss::root($c)] = 1;
        }
        ksort($roots);

        $out = base_path('resources/tailwind');
        if (!is_dir($out)) {
            mkdir($out, 0775, true);
        }
        $header = "<?php\n\n// Generated by `php artisan rg:build-css`: do not edit.\n\nreturn ";
        file_put_contents($out . '/manifest.php', $header . var_export([
            'version' => substr(md5($css), 0, 10),
            'classes' => $classes,
            'known' => $known,
            'roots' => $roots,
        ], true) . ";\n");
        file_put_contents($out . '/classlist.php', $header . var_export(array_fill_keys($meta['classList'], 1), true) . ";\n");

        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($out . '/manifest.php', true);
            @opcache_invalidate($out . '/classlist.php', true);
        }
        $this->info(sprintf('Done: %.1f KB CSS, version %s. Commit public/css/rg-tailwind.css and resources/tailwind/.', strlen($css) / 1024, substr(md5($css), 0, 10)));
        return self::SUCCESS;
    }

    private function dumpDatabase(): void
    {
        foreach (self::SOURCES as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            $columns = array_values(array_filter($columns, fn ($c) => Schema::hasColumn($table, $c)));
            if (!$columns) {
                continue;
            }
            $n = 0;
            DB::table($table)->select(array_merge(['id'], $columns))->orderBy('id')->chunkById(500, function ($rows) use ($columns, &$n) {
                foreach ($rows as $row) {
                    foreach ($columns as $col) {
                        $v = $row->$col;
                        if (!is_string($v) || $v === '') {
                            continue;
                        }
                        $first = ltrim($v)[0] ?? '';
                        if ($first === '{' || $first === '[') {
                            $decoded = json_decode($v, true);
                            if (is_array($decoded)) {
                                array_walk_recursive($decoded, function ($s) {
                                    if (is_string($s)) {
                                        $this->addString($s);
                                    }
                                });
                                continue;
                            }
                        }
                        $this->addString($v);
                    }
                    $n++;
                }
            });
            $this->line("  {$table}: {$n} rows");
        }
    }

    private function addString(string $s): void
    {
        foreach (preg_split('~\s+~', $s, -1, PREG_SPLIT_NO_EMPTY) as $piece) {
            if (strlen($piece) < 200) {
                $this->chunks[$piece] = true;
            }
        }
        if (stripos($s, 'class') !== false && preg_match_all('~\bclass\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i', $s, $m, PREG_SET_ORDER)) {
            foreach ($m as $hit) {
                $val = html_entity_decode($hit[1] !== '' ? $hit[1] : ($hit[2] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                foreach (preg_split('~\s+~', $val, -1, PREG_SPLIT_NO_EMPTY) as $t) {
                    $this->classTokens[$t] = true;
                }
            }
        }
    }

    /**
     * Class names written in the views and PHP code (static parts of class="..." and classList calls).
     *
     * @return array<string,true>
     */
    private function sourceClassTokens(): array
    {
        $tokens = [];
        $finder = (new Finder())->files()->in([resource_path('views'), app_path()])->name('*.php');
        foreach ($finder as $file) {
            $src = $file->getContents();
            // drop Blade echoes and directives inside attribute values
            $src = preg_replace('~\{\{.*?\}\}|\{!!.*?!!\}~s', ' ', $src);
            if (preg_match_all('~\bclass\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i', $src, $m, PREG_SET_ORDER)) {
                foreach ($m as $hit) {
                    $val = $hit[1] !== '' ? $hit[1] : ($hit[2] ?? '');
                    foreach (preg_split('~\s+~', $val, -1, PREG_SPLIT_NO_EMPTY) as $t) {
                        if (!preg_match('~[{}$()@\'"\\\\,;]~', $t)) {
                            $tokens[$t] = true;
                        }
                    }
                }
            }
            if (preg_match_all('~classList\.(?:add|remove|toggle|contains|replace)\(([^)]*)\)~', $src, $m)) {
                foreach ($m[1] as $args) {
                    if (preg_match_all('~[\'"]([\w:/\[\]().%-]+)[\'"]~', $args, $q)) {
                        foreach ($q[1] as $t) {
                            $tokens[$t] = true;
                        }
                    }
                }
            }
        }
        return $tokens;
    }

    private function runProcess(array $cmd, string $cwd): bool
    {
        // npm is npm.cmd on Windows
        if (PHP_OS_FAMILY === 'Windows' && $cmd[0] === 'npm') {
            $cmd[0] = 'npm.cmd';
        }
        $process = new Process($cmd, $cwd, null, null, 600);
        $process->run(function ($type, $buffer) {
            $this->output->write($buffer);
        });
        if (!$process->isSuccessful()) {
            $this->error('Failed: ' . implode(' ', $cmd));
            return false;
        }
        return true;
    }
}
