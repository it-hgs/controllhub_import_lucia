<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

Schedule::command('model:prune')->daily();

// Cleanup old archived invoices (>1 month) daily at 02:00
Schedule::command('invoices:cleanup')
    ->dailyAt('02:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/invoices-cleanup.log'));

// DISABLED: Warm Stock Dashboard cache - not needed, Cache::remember() handles it automatically
// This was causing timeout issues and is redundant with on-demand caching
// Schedule::command('stock:warm-cache --sync')
//     ->everyTenMinutes()
//     ->between('06:00', '22:00')
//     ->withoutOverlapping()
//     ->appendOutputTo(storage_path('logs/stock-cache-warm.log'));
