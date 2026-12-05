<?php

namespace App\Console\Commands;

use App\Models\RgBusinessInquiry;
use App\Services\InquiryForwarder;
use Illuminate\Console\Command;

/** Retry sending business inquiries the btc-check admin has not confirmed yet (scheduled every 10 minutes). */
class ForwardInquiries extends Command
{
    protected $signature = 'rg:forward-inquiries {--limit=50 : At most this many per run}';

    protected $description = 'Send business inquiries that have not reached the btc-check admin yet';

    public function handle(): int
    {
        $pending = RgBusinessInquiry::whereNull('forwarded_at')->where('forward_attempts', '<', 50)
            ->orderBy('id')->limit((int) $this->option('limit'))->get();
        $sent = 0;
        foreach ($pending as $q) {
            if (InquiryForwarder::forward($q)) $sent++;
            else $this->warn("#{$q->id}: {$q->forward_error}");
        }
        $this->info("{$sent} of {$pending->count()} inquiries forwarded.");
        return self::SUCCESS;
    }
}
