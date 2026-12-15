<?php

namespace App\Console\Commands;

use App\Support\ContentDates as Dates;
use Illuminate\Console\Command;

/**
 * Write database/data/content_dates.json: when each JSON-written page (trivia list, history trail,
 * hub item page, historical marker write-up) was first published and last changed. Run it before
 * committing content changes and commit the file with them (App\Support\ContentDates explains why
 * file times are not used).
 *
 *   php artisan rg:content-dates
 *
 * Published is the first commit that has the page. Modified is kept while the page's own content
 * (its hash, without its `order` on the hub) is unchanged; a page that changed since the last run
 * gets now. A page the file does not list yet is dated from git: the commit that brought in its
 * current version (now, when that version is not committed yet).
 */
class ContentDates extends Command
{
    protected $signature = 'rg:content-dates';

    protected $description = 'Record publish and change dates of the trivia, history, heroes, hub item and historical marker pages';

    public function handle(): int
    {
        $out = database_path(Dates::FILE);
        $old = is_file($out) ? (json_decode((string) file_get_contents($out), true) ?: []) : [];
        $new = [];
        $files = array_merge(glob(database_path('data/trivia/*.json')) ?: [], glob(database_path('data/history/*.json')) ?: [], glob(database_path('data/heroes/*.json')) ?: [], glob(database_path('data/markers/written/*.json')) ?: []);
        foreach ($files as $file) {
            $this->record($new, $old, $file, null, $this->page((string) file_get_contents($file)), fn ($c) => $this->page($c));
        }
        foreach (glob(database_path('data/hub_items/*.json')) ?: [] as $file) {
            $items = json_decode((string) file_get_contents($file), true) ?: [];
            foreach ($items as $slug => $item) {
                if (!is_array($item) || str_starts_with((string) $slug, '_')) continue;
                $this->record($new, $old, $file, (string) $slug, $this->enc($item), function ($c) use ($slug) {
                    $all = json_decode($c, true) ?: [];
                    return isset($all[$slug]) ? $this->enc($all[$slug]) : '';
                });
            }
        }
        ksort($new);
        file_put_contents($out, json_encode($new, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
        $changed = count(array_filter($new, fn ($r, $k) => ($old[$k]['hash'] ?? null) !== $r['hash'], ARRAY_FILTER_USE_BOTH));
        $this->info(count($new) . ' pages, ' . $changed . ' new or changed: ' . Dates::FILE);
        return self::SUCCESS;
    }

    /** The page's content for the hash: its position on the hub (`order`) is not a change to the page. */
    private function page(string $json): string
    {
        $p = json_decode($json, true);
        if (!is_array($p)) return $json;
        unset($p['order']);
        return $this->enc($p);
    }

    private function enc($v): string
    {
        return (string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param callable $extract turns a committed version of the file into the same content string
     *                          ('' when the page is not in it), to date a page from the file's history
     */
    private function record(array &$new, array $old, string $file, ?string $item, string $content, callable $extract): void
    {
        $key = Dates::key($file, $item);
        $hash = substr(sha1($content), 0, 16);
        $prev = $old[$key] ?? null;
        if ($prev && ($prev['hash'] ?? '') === $hash && !empty($prev['modified'])) {
            $new[$key] = $prev;
            return;
        }
        $rel = $this->rel($file);
        $history = $this->history($rel); // [[time, text]], newest first
        if ($prev) {
            $modified = time(); // changed since the last run
        } else {
            // first run: the commit that brought in the current version of this page (now, when the
            // version on disk is not committed yet)
            $modified = null;
            foreach ($history as [$t, $text]) {
                if (substr(sha1($extract($text)), 0, 16) !== $hash) break;
                $modified = $t;
            }
            $modified ??= time();
        }
        $published = $prev['published'] ?? null;
        if (!$published) {
            foreach (array_reverse($history) as [$t, $text]) if ($extract($text) !== '') { $published = $t; break; }
        }
        $published ??= time();
        $new[$key] = ['published' => (int) $published, 'modified' => max((int) $published, (int) $modified), 'hash' => $hash];
    }

    private function rel(string $file): string
    {
        $root = str_replace('\\', '/', base_path());
        return ltrim(str_replace($root, '', str_replace('\\', '/', $file)), '/');
    }

    /** Every committed version of a file, newest first: [[commit time, text]]. */
    private function history(string $rel): array
    {
        static $cache = [];
        if (isset($cache[$rel])) return $cache[$rel];
        $git = 'git -C ' . escapeshellarg(base_path()) . ' ';
        $null = ' 2>' . (PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null');
        $log = [];
        exec($git . 'log --format=%H:%ct -- ' . escapeshellarg($rel) . $null, $log);
        $out = [];
        foreach ($log as $line) {
            [$sha, $t] = explode(':', $line, 2);
            $text = shell_exec($git . 'show ' . escapeshellarg($sha . ':' . $rel) . $null);
            if (is_string($text)) $out[] = [(int) $t, $text];
        }
        return $cache[$rel] = $out;
    }
}
