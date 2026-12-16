<?php

namespace App\Console\Commands;

use App\Support\Behavior;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Keeps the visitor behavior tables (App\Support\Behavior) to a useful size: clicks for the heatmaps
 * for 120 days, visits, page views and actions for 400 days (a year over year comparison). Runs
 * daily from routes/console.php; deletes in small batches so the live site never waits on it.
 */
class BehaviorPrune extends Command
{
    protected $signature = 'rg:behavior-prune {--clicks=120 : Days of clicks to keep} {--days=400 : Days of visits, views and actions to keep}';

    protected $description = 'Delete old visitor behavior rows (clicks after 120 days, the rest after 400)';

    public function handle(): int
    {
        foreach (Behavior::TABLES as $t) {
            if (!Schema::hasTable($t)) { $this->warn("$t is missing: run the migrations first."); return self::SUCCESS; }
        }
        $clickCut = now()->subDays(max(7, (int) $this->option('clicks')));
        $cut = now()->subDays(max(30, (int) $this->option('days')));

        $n = [
            'clicks' => $this->chunked(fn () => DB::table('rg_bh_clicks')->where('created_at', '<', max($clickCut, $cut))->orderBy('id')->limit(5000)->delete()),
            'events' => $this->chunked(fn () => DB::table('rg_bh_events')->where('created_at', '<', $cut)->orderBy('id')->limit(5000)->delete()),
            'views' => $this->chunked(fn () => DB::table('rg_bh_views')->where('created_at', '<', $cut)->orderBy('id')->limit(5000)->delete()),
            'sessions' => $this->chunked(fn () => DB::table('rg_bh_sessions')->where('last_at', '<', $cut)->orderBy('id')->limit(5000)->delete()),
        ];
        $this->info('Deleted: ' . implode(', ', array_map(fn ($k, $v) => "$v $k", array_keys($n), $n)));
        return self::SUCCESS;
    }

    private function chunked(callable $delete): int
    {
        $total = 0;
        do {
            $done = $delete();
            $total += $done;
            if ($done) usleep(100000);
        } while ($done > 0);
        return $total;
    }
}
