<?php

namespace App\Console\Commands;

use App\Models\RgAxisEvent;
use App\Services\AxisEvents;
use Illuminate\Console\Command;

/** Retry account and business events btc-check has not confirmed yet (scheduled every 10 minutes). */
class ForwardEvents extends Command
{
    protected $signature = 'rg:forward-events {--limit=100 : At most this many per run}';

    protected $description = 'Send account and business events that have not reached the btc-check admin yet';

    public function handle(): int
    {
        $pending = RgAxisEvent::whereNull('sent_at')->where('attempts', '<', AxisEvents::MAX_ATTEMPTS)
            ->orderBy('id')->limit((int) $this->option('limit'))->get();
        $sent = 0;
        foreach ($pending as $e) {
            if (AxisEvents::forward($e)) {
                $sent++;
            } else {
                $this->warn("#{$e->id} {$e->type}: {$e->last_error}");
            }
        }
        $this->info("{$sent} of {$pending->count()} events sent.");
        return self::SUCCESS;
    }
}
