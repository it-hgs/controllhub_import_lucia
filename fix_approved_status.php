<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\InvoiceStagingH;

// Fix approved_for_sending for already sent invoices
$updated = InvoiceStagingH::where('status', 'sent')
    ->where(function($q) {
        $q->whereNull('approved_for_sending')
          ->orWhere('approved_for_sending', false);
    })
    ->update([
        'approved_for_sending' => true,
        'approved_at' => now(),
    ]);

echo "Fixed {$updated} invoices with approved_for_sending = true" . PHP_EOL;
