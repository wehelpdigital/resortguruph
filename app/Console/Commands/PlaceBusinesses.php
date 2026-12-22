<?php

namespace App\Console\Commands;

use App\Models\RgBusiness;
use App\Services\BusinessPlacer;
use App\Services\BusinessPublisher;
use Illuminate\Console\Command;

/**
 * Place every published business again (scheduled nightly): new keyword pages and towns are picked up, and
 * a business whose text and surroundings did not change is skipped (no AI call). --force places them all.
 */
class PlaceBusinesses extends Command
{
    protected $signature = 'rg:place-businesses {--force : Place even the ones whose inputs did not change} {--id= : Only this business}';

    protected $description = 'Place published business profiles on keyword pages and in the trip builder (AI, or the rules without a key)';

    public function handle(BusinessPlacer $placer, BusinessPublisher $publisher): int
    {
        BusinessPlacer::forgetPageIndex();
        $q = RgBusiness::query()->whereIn('status', ['draft', 'published'])->orderBy('id');
        if ($this->option('id')) $q->where('id', (int) $this->option('id'));
        $counts = [];
        $q->each(function (RgBusiness $b) use ($placer, $publisher, &$counts) {
            // drafts are checked again too (a photo uploaded, a fixed description); a published one is placed
            $res = $b->status === 'draft' ? $publisher->refresh($b) : $placer->place($b, (bool) $this->option('force')) + ['status' => 'published'];
            $key = $res['status'] ?? 'done';
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        });
        foreach ($counts as $k => $n) $this->line("{$k}: {$n}");
        $this->info('Done.');
        return self::SUCCESS;
    }
}
