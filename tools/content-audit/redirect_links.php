<?php
/**
 * Stored links that point at an old URL which now 301-redirects (/fiestas, /destinations,
 * /destinations/{region}, /about, and the merged pages in database/data/redirects.php) are rewritten to the final URL, so crawlers and visitors
 * skip the extra hop. Root-relative and dev-host links only; nothing else in the row changes.
 *
 *   php tools/content-audit/redirect_links.php            dry run
 *   php tools/content-audit/redirect_links.php --apply    write (old rows saved to storage/app/content-backups)
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$apply = in_array('--apply', $argv, true);

// merged pages and posts (database/data/redirects.php, answered by the ContentRedirects middleware)
$merged = \App\Support\Redirects::map();
$mergedRe = implode('|', array_map(fn ($k) => preg_quote($k, '~'), array_keys($merged)));

// old path => final path (keep in step with the Route::redirect / redirect()->route lines in routes/web.php)
$map = function (string $path) use ($merged): string {
    if (isset($merged[$path])) return $merged[$path];
    if ($path === 'fiestas') return '/philippine-fiestas-festivals-guide';
    if ($path === 'about') return '/about-tourist-guide-ph';
    if ($path === 'destinations') return '/tourist-spots-destinations-philippines';
    return '/tourist-spots-destinations-philippines/' . substr($path, strlen('destinations/'));
};
// a link value or href: start of string, or after a quote, = or space; ends at a quote, #, ?, space, < or the end
$re = '~(?<=["\'=\s]|^)(?:https?://(?:resortguruph\.test|localhost(?::\d+)?|127\.0\.0\.1(?::\d+)?))?/(fiestas|about|destinations(?:/[a-z0-9-]+)?' . ($mergedRe !== '' ? '|' . $mergedRe : '') . ')/?(?=["\'#?\s<]|$)~';
$seen = [];
$fix = function (string $s) use ($re, $map, &$seen): string {
    return (string) preg_replace_callback($re, function ($m) use ($map, &$seen) {
        $to = $map($m[1]);
        $seen[$m[0] . ' -> ' . $to] = ($seen[$m[0] . ' -> ' . $to] ?? 0) + 1;
        return $to;
    }, $s);
};

$backup = [];
$updates = [];
$n = 0;
$like = function ($q, $col) use ($merged) {
    $q->where($col, 'like', '%/fiestas%')->orWhere($col, 'like', '%/destinations%')->orWhere($col, 'like', '%/about%')
        ->orWhere($col, 'like', '%\\\\/fiestas%')->orWhere($col, 'like', '%\\\\/destinations%')->orWhere($col, 'like', '%\\\\/about%');
    // a merged path's last segment (JSON may escape the slashes before it)
    foreach (array_keys($merged) as $k) $q->orWhere($col, 'like', '%' . basename($k) . '%');
};

// HTML and plain text columns
foreach (['rg_blog_posts' => ['content_html'], 'rg_static_pages' => ['content_html'], 'rg_seo_pages' => ['hero_html', 'intro_html', 'body_html', 'fallback_listing_html']] as $table => $cols) {
    if (!Schema::hasTable($table)) continue;
    foreach ($cols as $col) {
        if (!Schema::hasColumn($table, $col)) continue;
        foreach (DB::table($table)->where(fn ($q) => $like($q, $col))->get(['id', $col]) as $r) {
            $new = $fix((string) $r->$col);
            if ($new === (string) $r->$col) continue;
            $backup[] = ['table' => $table, 'id' => $r->id, $col => $r->$col];
            $n++;
            echo "$table #{$r->id} $col\n";
            $updates[] = [$table, $r->id, [$col => $new]];
        }
    }
}

// JSON columns: decode, fix every string, re-encode only rows that changed
$jsonCols = ['rg_content_blocks' => ['payload_json'], 'rg_blog_posts' => ['wwww_json'], 'rg_seo_pages' => ['wwww_json', 'faq_json']];
foreach ($jsonCols as $table => $cols) {
    if (!Schema::hasTable($table)) continue;
    foreach ($cols as $col) {
        $select = $table === 'rg_content_blocks' ? ['*'] : ['id', $col];
        foreach (DB::table($table)->where(fn ($q) => $like($q, $col))->get($select) as $r) {
            $d = json_decode((string) $r->$col, true);
            if (!is_array($d)) continue;
            $changed = false;
            array_walk_recursive($d, function (&$v) use ($fix, &$changed) {
                if (!is_string($v)) return;
                $nv = $fix($v);
                if ($nv !== $v) { $v = $nv; $changed = true; }
            });
            if (!$changed) continue;
            $backup[] = $table === 'rg_content_blocks' ? ['table' => $table] + (array) $r : ['table' => $table, 'id' => $r->id, $col => $r->$col];
            $n++;
            echo "$table #{$r->id} $col" . (isset($r->block_type) ? " ({$r->block_type})" : '') . "\n";
            $upd = [$col => json_encode($d, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION)];
            if ($table === 'rg_content_blocks') $upd['updated_at'] = now();
            $updates[] = [$table, $r->id, $upd];
        }
    }
}

foreach ($seen as $k => $c) echo "  $c x $k\n";
echo "$n rows with links to redirecting URLs" . ($apply ? '' : ' (dry run, add --apply to write)') . "\n";
if ($apply && $backup) {
    // the backup is written before any row changes
    @mkdir(storage_path('app/content-backups'), 0775, true);
    $f = storage_path('app/content-backups/redirect-links-' . date('Ymd-His') . '.json');
    file_put_contents($f, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    echo "backup: $f\n";
    foreach ($updates as [$table, $id, $upd]) DB::table($table)->where('id', $id)->update($upd);
    echo count($updates) . " rows updated\n";
}
