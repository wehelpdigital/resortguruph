<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// business inquiries the btc-check admin has not confirmed yet are sent again
\Illuminate\Support\Facades\Schedule::command('rg:forward-inquiries')->everyTenMinutes()->withoutOverlapping();
