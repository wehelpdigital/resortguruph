<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Copy every rg_* table from the default DB connection (the shared
 * onmartph_axis database the btc-check admin edits) into the Laravel Cloud
 * database (the "cloud" connection, configured from CLOUD_DB_* in .env).
 *
 * Run it from a local machine:
 *
 *   php artisan rg:cloud-sync-db                  # everything
 *   php artisan rg:cloud-sync-db --tables=rg_seo_pages,rg_content_blocks
 *
 * Target tables are emptied and refilled, so the Cloud copy ends up as an
 * exact mirror of the source. Re-run it any time to publish admin edits.
 * Member accounts, trips and the sign-in log stay as they are on the target.
 *
 * The live btc-check admin writes straight into the Cloud database, so before a
 * table is refilled, what changed on the live site since the last sync is first
 * brought back into the source (see bringBack()): rows edited or added there
 * (settings, pages, reviews and comments members posted) and rows deleted there.
 * A row changed on both sides keeps the live version; the local one is saved in
 * storage/app/content-backups. Page view counters keep their live values, and
 * per-site settings (PER_SITE_SETTINGS) keep each side's own value.
 *
 *   php artisan rg:cloud-sync-db --dry-run        # only show what would come back
 */
class CloudSyncDb extends Command
{
    protected $signature = 'rg:cloud-sync-db
        {--target=cloud : Connection to copy INTO}
        {--tables= : Comma-separated subset of tables (default: every rg_* table)}
        {--skip-migrate : Do not run migrations on the target first}
        {--dry-run : Only list what the live site changed since the last sync; write nothing}
        {--force : Skip the confirmation prompt}';

    protected $description = 'Mirror the rg_* tables from the shared DB into the Laravel Cloud DB';

    /**
     * Tables written by visitors on the live site (trip planner, AI usage, in-site admin accounts,
     * the sign-in log). They are never mirrored by default, so a sync cannot wipe what people saved
     * in production. Name them in --tables to copy them anyway.
     */
    private const LIVE_ONLY = ['rg_trips', 'rg_trip_items', 'rg_ai_runs', 'rg_admins', 'rg_business_inquiries', 'rg_audit_logs'];

    /**
     * Member accounts and their reset links belong to production since sign up opened, and so do the
     * visitor behavior tables (App\Support\Behavior): never copied, not even when named in --tables
     * (it would delete every live account, or replace the live visits with local test ones).
     * The free business profiles too: the businesses owners add on the live site, their products,
     * photos, AI placements and daily visitor counts (rg_business*), and the account and business
     * events waiting to be sent to btc-check (rg_axis_events, App\Services\AxisEvents).
     */
    private const NEVER = ['rg_owners', 'rg_password_reset_tokens', 'rg_bh_sessions', 'rg_bh_views', 'rg_bh_clicks', 'rg_bh_events',
        // business profiles written by owners and visitors in production (Dashboard > My businesses, /bz/b)
        'rg_businesses', 'rg_business_products', 'rg_business_photos', 'rg_business_videos', 'rg_business_placements', 'rg_business_stats',
        // events for btc-check, sent and retried from production (rg:forward-events)
        'rg_axis_events'];

    /**
     * Counters the live site increments on every visit (keyword pages, fiestas): left out of the
     * change check and kept at their live values when a table is refilled.
     */
    private const COUNTERS = ['pageviews_30d', 'pageviews_total'];

    /**
     * Settings whose value belongs to one site: the admin's link to the public site differs between the
     * local admin (http://resortguruph.test) and the live one. Each side keeps its own value.
     */
    private const PER_SITE_SETTINGS = ['rg_frontend_url'];

    /** Fingerprints of both sides after the last sync, per table: what the live site changed since. */
    private const STATE_DIR = 'app/cloud-sync';

    /** Max bytes of row data per INSERT, well under MySQL max_allowed_packet. */
    private const BATCH_BYTES = 4_000_000;

    public function handle(): int
    {
        $source = config('database.default');
        $target = (string) $this->option('target');
        $tcfg = config("database.connections.{$target}");

        if ($source === $target) {
            $this->error('Source and target are the same connection.');
            return self::FAILURE;
        }
        if (! is_array($tcfg) || (empty($tcfg['host']) && empty($tcfg['url']))) {
            $this->error("Connection [{$target}] is not configured. Set CLOUD_DB_HOST, CLOUD_DB_PORT, CLOUD_DB_DATABASE, CLOUD_DB_USERNAME and CLOUD_DB_PASSWORD in .env.");
            return self::FAILURE;
        }
        if (! in_array($tcfg['driver'], ['mysql', 'mariadb'], true)) {
            $this->error("Target driver is [{$tcfg['driver']}]. The rg_* migrations and the btc-check admin are MySQL-only; attach a Laravel MySQL database instead.");
            return self::FAILURE;
        }

        $scfg = config("database.connections.{$source}");
        $this->line("Source: <info>{$scfg['host']}/{$scfg['database']}</info>  ({$source})");
        $this->line("Target: <comment>" . ($tcfg['host'] ?? 'url') . '/' . ($tcfg['database'] ?? '') . "</comment>  ({$target})");

        try {
            DB::connection($target)->getPdo();
        } catch (\Throwable $e) {
            $this->error('Cannot connect to target: ' . $e->getMessage());
            if (preg_match('/certificate|ssl|tls/i', $e->getMessage())) {
                $this->line('TLS hint: set CLOUD_DB_SSL_CA to the CA file from the Cloud dashboard, or CLOUD_DB_SSL_VERIFY=false to skip certificate verification (traffic stays encrypted).');
            }
            if (preg_match('/timed out|refused|getaddrinfo|No such host/i', $e->getMessage())) {
                $this->line('Network hint: enable the public endpoint on the Cloud database and copy its host (…public.db.laravel.cloud).');
            }
            return self::FAILURE;
        }

        $dry = (bool) $this->option('dry-run');
        if (! $dry && ! $this->option('force') && ! $this->confirm('Every rg_* table on the TARGET (except member accounts, trips and the sign-in log) will be emptied and refilled from the source, after what the live site changed is brought back. Continue?')) {
            return self::FAILURE;
        }

        if (! $dry && ! $this->option('skip-migrate')) {
            $this->info('Running migrations on target...');
            $this->call('migrate', ['--database' => $target, '--force' => true]);
        }

        $src = DB::connection($source);
        $dst = DB::connection($target);

        $tables = $this->option('tables')
            ? array_filter(array_map('trim', explode(',', $this->option('tables'))))
            : array_values(array_diff(array_map(fn ($r) => array_values((array) $r)[0], $src->select("SHOW TABLES LIKE 'rg\\_%'")), self::LIVE_ONLY));
        foreach (array_intersect($tables, self::NEVER) as $t) {
            $this->warn(match (true) {
                str_starts_with($t, 'rg_bh_') => "  skip {$t}: visitor behavior is recorded in production and never copied",
                str_starts_with($t, 'rg_business') => "  skip {$t}: business profiles live in production and are never copied",
                $t === 'rg_axis_events' => "  skip {$t}: events for btc-check are sent from production and never copied",
                default => "  skip {$t}: member accounts live in production and are never copied",
            });
        }
        $tables = array_values(array_diff($tables, self::NEVER));

        $stateFile = storage_path(self::STATE_DIR . '/state-' . substr(md5(($tcfg['host'] ?? $tcfg['url'] ?? '') . '/' . ($tcfg['database'] ?? '')), 0, 12) . '.json');
        $state = is_file($stateFile) ? (array) json_decode((string) file_get_contents($stateFile), true) : [];
        $state['tables'] = (array) ($state['tables'] ?? []);
        if (! $state['tables']) {
            $this->line('  no record of an earlier sync yet: live edits are found by their updated_at, deletions on the live site cannot be seen this time');
        }
        $backup = [];

        if (! $dry) {
            $dst->statement('SET FOREIGN_KEY_CHECKS=0');
        }
        $summary = [];

        try {
            foreach ($tables as $table) {
                if (! Schema::connection($target)->hasTable($table)) {
                    $this->warn("  skip {$table}: not on target (no migration creates it)");
                    $summary[] = [$table, '-', '-', 'missing on target'];
                    continue;
                }

                $srcCols = Schema::connection($source)->getColumnListing($table);
                $dstCols = Schema::connection($target)->getColumnListing($table);
                $cols = array_values(array_intersect($srcCols, $dstCols));
                $dropped = array_diff($srcCols, $dstCols);
                $hasId = in_array('id', $cols, true);

                // what the live site changed since the last sync goes into the source first
                $back = '';
                if ($hasId) {
                    $plan = $this->plan($src, $dst, $table, $cols, $state['tables'][$table] ?? null);
                    $back = $this->describe($plan);
                    if ($dry) {
                        $this->line(sprintf('  %-28s %s', $table, $back !== '' ? 'from the live site: ' . $back : 'nothing changed on the live site'));
                        foreach ($plan['notes'] as $n) {
                            $this->warn('    ' . $n);
                        }
                        continue;
                    }
                    $this->bringBack($src, $dst, $table, $cols, $plan, $backup);
                    foreach ($plan['notes'] as $n) {
                        $this->warn('    ' . $table . ': ' . $n);
                    }
                } elseif ($dry) {
                    $this->line(sprintf('  %-28s %s', $table, 'no id column: mirrored as it is'));
                    continue;
                }

                // live values that a refill must not overwrite
                $keepCols = array_values(array_intersect(self::COUNTERS, $cols));
                $keep = $keepCols && $hasId ? $dst->table($table)->get(['id', ...$keepCols])->keyBy('id')->map(fn ($r) => array_diff_key((array) $r, ['id' => 1]))->all() : [];
                $keepSettings = $table === 'rg_settings' && in_array('key', $cols, true)
                    ? $dst->table($table)->whereIn('key', self::PER_SITE_SETTINGS)->pluck('value', 'key')->all() : [];

                $dst->table($table)->truncate();

                $query = $src->table($table)->select($cols);
                if (in_array('id', $cols, true)) {
                    $query->orderBy('id');
                }

                $copied = 0;
                $batch = [];
                $bytes = 0;
                foreach ($query->cursor() as $row) {
                    $row = \App\Support\ContentSnapshot::rewriteRow((array) $row);
                    if ($keep && isset($keep[$row['id']])) {
                        $row = array_replace($row, $keep[$row['id']]);
                    }
                    if ($keepSettings && array_key_exists($row['key'] ?? '', $keepSettings)) {
                        $row['value'] = $keepSettings[$row['key']];
                    }
                    $batch[] = $row;
                    $bytes += array_sum(array_map(fn ($v) => is_string($v) ? strlen($v) : 8, $row));
                    if ($bytes >= self::BATCH_BYTES || count($batch) >= 1000) {
                        $dst->table($table)->insert($batch);
                        $copied += count($batch);
                        $batch = [];
                        $bytes = 0;
                    }
                }
                if ($batch) {
                    $dst->table($table)->insert($batch);
                    $copied += count($batch);
                }

                $srcCount = $src->table($table)->count();
                $dstCount = $dst->table($table)->count();
                $note = $srcCount === $dstCount ? 'ok' : 'COUNT MISMATCH';
                if ($back !== '') {
                    $note .= ' (from the live site: ' . $back . ')';
                }
                if ($hasId && $srcCount === $dstCount) {
                    $state['tables'][$table] = ['s' => $this->fingerprints($src, $table, $cols), 'd' => $this->fingerprints($dst, $table, $cols)];
                }
                if ($dropped) {
                    $note .= ' (source-only columns skipped: ' . implode(', ', $dropped) . ')';
                }
                $summary[] = [$table, $srcCount, $dstCount, $note];
                $this->line(sprintf('  %-28s %6d rows  %s', $table, $copied, $note));
            }
        } finally {
            if (! $dry) {
                $dst->statement('SET FOREIGN_KEY_CHECKS=1');
            }
            if ($backup) {
                $file = storage_path('app/content-backups/cloud-sync-' . date('Ymd-His') . '-' . substr(md5(uniqid('', true)), 0, 4) . '.json');
                if (! is_dir(dirname($file))) {
                    mkdir(dirname($file), 0775, true);
                }
                file_put_contents($file, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
                $this->line('  the local rows it replaced or deleted are saved in ' . $file);
            }
            if (! $dry) {
                $state['synced_at'] = now()->toIso8601String();
                if (! is_dir(dirname($stateFile))) {
                    mkdir(dirname($stateFile), 0775, true);
                }
                file_put_contents($stateFile, json_encode($state));
            }
        }

        if ($dry) {
            $this->newLine();
            $this->line('Dry run: nothing was written.');
            return self::SUCCESS;
        }

        // The Cloud app caches rg_settings and rendered fragments in the
        // database cache store; drop it so fresh data shows immediately.
        if (Schema::connection($target)->hasTable('cache')) {
            $dst->table('cache')->delete();
            $this->line('  cleared target cache table');
        }

        $this->newLine();
        $this->table(['table', 'source', 'target', 'status'], $summary);

        return collect($summary)->contains(fn ($r) => str_starts_with((string) $r[3], 'COUNT MISMATCH'))
            ? self::FAILURE
            : self::SUCCESS;
    }

    /**
     * What the live site changed since the last sync, as actions on the source.
     *
     * With a record of the last sync (each side's row fingerprints then): a row whose target
     * fingerprint moved was edited on the live site (if the source row moved too, the live version
     * wins and it is noted); a target row the record does not know was added there (with an id the
     * source has used meanwhile, it comes back under a new id); a recorded row gone from the target
     * was deleted there, and is deleted from the source unless it was edited here since.
     *
     * Without a record (the first sync of a table): a row whose updated_at is later on the target and
     * whose content differs is a live edit, and target rows missing from the source, or whose id holds
     * another row there (a different created_at), are live additions. Deletions cannot be seen.
     *
     * @return array{update: list<int>, insert: list<int>, insertNew: list<int>, delete: list<int>, notes: list<string>}
     */
    private function plan($src, $dst, string $table, array $cols, ?array $state): array
    {
        $plan = ['update' => [], 'insert' => [], 'insertNew' => [], 'delete' => [], 'notes' => []];
        $skip = $this->perSiteIds($src, $dst, $table, $cols);

        if ($state && isset($state['s'], $state['d'])) {
            $was = ['s' => $state['s'], 'd' => $state['d']];
            $s = $this->fingerprints($src, $table, $cols);
            $d = $this->fingerprints($dst, $table, $cols);
            foreach ($d as $id => $fp) {
                if (isset($skip[$id])) {
                    continue;
                }
                $known = isset($was['d'][$id]);
                if ($known && $fp === $was['d'][$id]) {
                    continue; // not changed on the live site
                }
                if (! $known) {
                    if (! isset($s[$id])) {
                        $plan['insert'][] = $id;
                    } elseif (isset($was['s'][$id])) {
                        $plan['update'][] = $id; // the record lost track of the target row: live wins
                    } else {
                        $plan['insertNew'][] = $id; // both sides added a row with this id
                    }
                    continue;
                }
                // edited on the live site
                if (isset($s[$id])) {
                    $plan['update'][] = $id;
                    if (isset($was['s'][$id]) && $s[$id] !== $was['s'][$id]) {
                        $plan['notes'][] = "id {$id} was changed here and on the live site: the live version is kept";
                    }
                } else {
                    $plan['insert'][] = $id;
                    $plan['notes'][] = "id {$id} was deleted here but edited on the live site: it is kept";
                }
            }
            foreach ($was['d'] as $id => $fp) {
                if (isset($d[$id]) || ! isset($s[$id]) || isset($skip[$id])) {
                    continue;
                }
                // deleted on the live site
                if (isset($was['s'][$id]) && $s[$id] === $was['s'][$id]) {
                    $plan['delete'][] = (int) $id;
                } else {
                    $plan['notes'][] = "id {$id} was deleted on the live site but changed here since: it is kept";
                }
            }
            return $plan;
        }

        // the first sync of this table: no record to compare with
        $srcCreated = in_array('created_at', $cols, true) ? $src->table($table)->pluck('created_at', 'id')->all() : array_flip($src->table($table)->pluck('id')->all());
        $dstCreated = in_array('created_at', $cols, true) ? $dst->table($table)->pluck('created_at', 'id')->all() : array_flip($dst->table($table)->pluck('id')->all());
        foreach ($dstCreated as $id => $created) {
            if (isset($skip[$id])) {
                continue;
            }
            if (! array_key_exists($id, $srcCreated)) {
                $plan['insert'][] = $id;
            } elseif (in_array('created_at', $cols, true) && (string) $srcCreated[$id] !== (string) $created) {
                $plan['insertNew'][] = $id;
            }
        }
        if (in_array('updated_at', $cols, true)) {
            $su = $src->table($table)->whereNotNull('updated_at')->pluck('updated_at', 'id')->all();
            $later = [];
            foreach ($dst->table($table)->whereNotNull('updated_at')->pluck('updated_at', 'id') as $id => $u) {
                if (isset($su[$id]) && strcmp((string) $u, (string) $su[$id]) > 0 && ! isset($skip[$id]) && ! in_array($id, $plan['insertNew'], true)) {
                    $later[] = $id;
                }
            }
            $compare = array_values(array_diff($cols, self::COUNTERS, ['updated_at']));
            foreach (array_chunk($later, 500) as $ids) {
                $a = $src->table($table)->whereIn('id', $ids)->get($compare)->keyBy('id');
                $b = $dst->table($table)->whereIn('id', $ids)->get($compare)->keyBy('id');
                foreach ($ids as $id) {
                    if (isset($a[$id], $b[$id]) && \App\Support\ContentSnapshot::rewriteRow((array) $a[$id]) != (array) $b[$id]) {
                        $plan['update'][] = $id;
                    }
                }
            }
        }
        return $plan;
    }

    /** Apply a plan to the source: copy live rows in, delete rows deleted live; keep what it replaces. */
    private function bringBack($src, $dst, string $table, array $cols, array $plan, array &$backup): void
    {
        if (! array_filter([$plan['update'], $plan['insert'], $plan['insertNew'], $plan['delete']])) {
            return;
        }
        $fetch = fn (array $ids) => $ids ? $dst->table($table)->whereIn('id', $ids)->get($cols)->keyBy('id')->map(fn ($r) => (array) $r)->all() : [];
        $keep = function (string $what, array $ids) use ($src, $table, &$backup) {
            foreach ($ids ? $src->table($table)->whereIn('id', $ids)->get() : [] as $r) {
                $backup[$table][$what][] = (array) $r;
            }
        };
        // a row can come back before the row it points to
        $src->statement('SET FOREIGN_KEY_CHECKS=0');

        foreach (array_chunk($plan['update'], 500) as $ids) {
            $keep('replaced', $ids);
            foreach ($fetch($ids) as $id => $row) {
                $src->table($table)->where('id', $id)->update(array_diff_key($row, ['id' => 1]));
            }
        }
        foreach (array_chunk($plan['insert'], 500) as $ids) {
            foreach ($fetch($ids) as $row) {
                try {
                    $src->table($table)->insert($row);
                } catch (\Throwable $e) {
                    $backup[$table]['not_brought_back'][] = $row;
                    $this->warn("    {$table}: id {$row['id']} from the live site could not be added here (" . strtok($e->getMessage(), "\n") . '); it is saved in the backup file');
                }
            }
        }
        foreach (array_chunk($plan['insertNew'], 500) as $ids) {
            foreach ($fetch($ids) as $id => $row) {
                try {
                    $new = $src->table($table)->insertGetId(array_diff_key($row, ['id' => 1]));
                    $this->warn("    {$table}: id {$id} on the live site is another row here, so it comes back as id {$new}");
                } catch (\Throwable $e) {
                    $backup[$table]['not_brought_back'][] = $row;
                    $this->warn("    {$table}: id {$id} from the live site could not be added here (" . strtok($e->getMessage(), "\n") . '); it is saved in the backup file');
                }
            }
        }
        foreach (array_chunk($plan['delete'], 500) as $ids) {
            $keep('deleted', $ids);
            $src->table($table)->whereIn('id', $ids)->delete();
        }
        $src->statement('SET FOREIGN_KEY_CHECKS=1');
    }

    /** "2 edited, 1 added, 1 deleted", or '' when the live site changed nothing. */
    private function describe(array $plan): string
    {
        $parts = array_filter([
            count($plan['update']) ? count($plan['update']) . ' edited' : '',
            count($plan['insert']) + count($plan['insertNew']) ? (count($plan['insert']) + count($plan['insertNew'])) . ' added' : '',
            count($plan['delete']) ? count($plan['delete']) . ' deleted' : '',
        ]);
        return implode(', ', $parts);
    }

    /**
     * Row fingerprints by id, worked out by the database itself (16 hex of an MD5 over every column
     * but the counters). Only ever compared with the same database's fingerprints from the last sync,
     * so differences in how two servers print a value do not matter.
     *
     * @return array<int, string>
     */
    private function fingerprints($conn, string $table, array $cols): array
    {
        $parts = array_map(fn ($c) => 'IFNULL(CAST(`' . str_replace('`', '', $c) . '` AS BINARY), CHAR(0))', array_values(array_diff($cols, self::COUNTERS)));
        $out = [];
        foreach ($conn->cursor('SELECT `id` AS i, LEFT(MD5(CONCAT_WS(CHAR(31), ' . implode(', ', $parts) . ')), 16) AS f FROM `' . str_replace('`', '', $table) . '`') as $r) {
            $out[(int) $r->i] = (string) $r->f;
        }
        return $out;
    }

    /** Ids of the per-site settings rows on either side (never brought back or deleted). */
    private function perSiteIds($src, $dst, string $table, array $cols): array
    {
        if ($table !== 'rg_settings' || ! in_array('key', $cols, true)) {
            return [];
        }
        $ids = array_merge($src->table($table)->whereIn('key', self::PER_SITE_SETTINGS)->pluck('id')->all(), $dst->table($table)->whereIn('key', self::PER_SITE_SETTINGS)->pluck('id')->all());
        return array_fill_keys(array_map('intval', $ids), true);
    }
}
