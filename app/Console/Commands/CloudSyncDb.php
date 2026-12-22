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
 * Member accounts, trips and the sign-in log stay as they are on the target,
 * and reviews or comments posted on the live site are put back (see below).
 */
class CloudSyncDb extends Command
{
    protected $signature = 'rg:cloud-sync-db
        {--target=cloud : Connection to copy INTO}
        {--tables= : Comma-separated subset of tables (default: every rg_* table)}
        {--skip-migrate : Do not run migrations on the target first}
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
     * Content tables that members also write to on the live site (reviews, blog comments, both
     * waiting for moderation). They are mirrored, but rows that exist only on the target are put back.
     */
    private const KEEP_TARGET_ROWS = ['rg_destination_reviews', 'rg_blog_comments'];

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

        if (! $this->option('force') && ! $this->confirm('Every rg_* table on the TARGET (except member accounts, trips and the sign-in log) will be emptied and refilled from the source. Continue?')) {
            return self::FAILURE;
        }

        if (! $this->option('skip-migrate')) {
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

        $dst->statement('SET FOREIGN_KEY_CHECKS=0');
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

                // Reviews and comments members posted on the live site are kept: rows whose id is not
                // in the source, or whose id the source has since used for another row (a different
                // created_at); those get a new id. A row deleted in the admin therefore stays on the
                // live site: unpublish it instead of deleting it.
                $kept = [];
                if (in_array($table, self::KEEP_TARGET_ROWS, true) && in_array('id', $dstCols, true) && in_array('created_at', $dstCols, true)) {
                    $srcRows = $src->table($table)->pluck('created_at', 'id')->all();
                    foreach ($dst->table($table)->orderBy('id')->cursor() as $row) {
                        if (! array_key_exists($row->id, $srcRows)) {
                            $kept[] = (array) $row;
                        } elseif ((string) $srcRows[$row->id] !== (string) $row->created_at) {
                            $kept[] = array_diff_key((array) $row, ['id' => 1]);
                        }
                    }
                }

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
                foreach (array_chunk(array_values(array_filter($kept, fn ($r) => isset($r['id']))), 500) as $chunk) {
                    $dst->table($table)->insert($chunk);
                }
                foreach (array_filter($kept, fn ($r) => ! isset($r['id'])) as $row) {
                    $dst->table($table)->insert($row);
                }

                $srcCount = $src->table($table)->count();
                $dstCount = $dst->table($table)->count();
                $note = $srcCount + count($kept) === $dstCount ? 'ok' : 'COUNT MISMATCH';
                if ($kept) {
                    $note .= ' (' . count($kept) . ' live-site rows kept)';
                }
                if ($dropped) {
                    $note .= ' (source-only columns skipped: ' . implode(', ', $dropped) . ')';
                }
                $summary[] = [$table, $srcCount, $dstCount, $note];
                $this->line(sprintf('  %-28s %6d rows  %s', $table, $copied, $note));
            }
        } finally {
            $dst->statement('SET FOREIGN_KEY_CHECKS=1');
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
}
