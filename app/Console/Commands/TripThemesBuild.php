<?php

namespace App\Console\Commands;

use App\Services\TripRecommender;
use App\Services\TripThemes;
use Illuminate\Console\Command;

/**
 * Build database/data/trip_themes.json: for every province the trip planner covers, how many of its
 * cards follow each history trail and hero, and how many are markers, food, beach and nature stops.
 * The planner's first step ("What kind of trip?") offers trails, heroes and markers only where they have
 * stops. Working out a province's cards takes seconds, so the file is built here and committed. Run it
 * after changing the planner's cards (TripRecommender), the trails, the hero pages, the markers or the
 * town guides, and after rg:cloud-sync-db brings new spots.
 *
 *   php artisan rg:trip-themes
 */
class TripThemesBuild extends Command
{
    protected $signature = 'rg:trip-themes';

    protected $description = 'Build the trip planner\'s theme index (trails, heroes, markers, food, beaches, nature per province)';

    public function handle(TripRecommender $rec): int
    {
        // nothing here needs to outlive the run
        config(['cache.default' => 'array']);
        $t = microtime(true);
        $data = TripThemes::build($rec, function (string $p, array $r, float $s) {
            $this->line(sprintf('%-24s %3d places, %2d markers, %2d food, %2d beach, %2d nature, %d trails, %d heroes (%.1fs)',
                $p, $r['places'], $r['markers'], $r['food'], $r['beaches'], $r['nature'], count($r['trails']), count($r['heroes']), $s));
        });
        file_put_contents(TripThemes::path(), json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n");
        $this->info(sprintf('%d provinces written to database/%s in %.0fs', count($data['provinces']), TripThemes::FILE, microtime(true) - $t));
        return self::SUCCESS;
    }
}
