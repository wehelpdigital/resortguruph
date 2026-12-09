<?php

namespace App\Console\Commands;

use App\Services\MapExplorer;
use Illuminate\Console\Command;

/**
 * Build the data the interactive Philippines map shows (/philippines-map): one JSON file per
 * province in database/data/map/ plus index.json. Checking every photo's licence takes a few
 * seconds per province, too slow for a click, so the files are built here and committed. Run it
 * after adding town guides, spots, fiestas or hub pages (and after rg:cloud-sync-db, nothing else).
 *
 *   php artisan rg:map-data
 *   php artisan rg:map-data --province="Bohol"
 */
class MapData extends Command
{
    protected $signature = 'rg:map-data {--province= : Rebuild one province only} {--index : Only rebuild index.json from the province files}';

    protected $description = 'Build the per-province data files for the interactive Philippines map';

    public function handle(MapExplorer $map): int
    {
        $dir = MapExplorer::dir();
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $keys = array_values(array_unique(array_column($map->shapes()['provinces'] ?? [], 'key')));
        if ($only = $this->option('province')) {
            $keys = array_values(array_filter($keys, fn ($k) => strcasecmp($k, $only) === 0));
            if (!$keys) { $this->error("No province named $only"); return self::FAILURE; }
        }
        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        if ($this->option('index')) $keys = [];
        foreach ($keys as $k) {
            $t = microtime(true);
            $d = $map->build($k);
            file_put_contents($dir . '/' . MapExplorer::slug($k) . '.json', json_encode($d, $flags));
            $this->line(sprintf('%-22s %3d places, %2d towns, %2d festivals, %2d dishes (%.1fs)', $k, count($d['places']), count($d['towns']), count($d['fiestas']), count($d['foods']), microtime(true) - $t));
        }
        // the index reads the files just written
        file_put_contents($dir . '/index.json.tmp', json_encode($map->buildIndex(), $flags));
        rename($dir . '/index.json.tmp', $dir . '/index.json');
        $this->info('Wrote ' . count($keys) . ' province file(s) and index.json to database/data/map');
        return self::SUCCESS;
    }
}
