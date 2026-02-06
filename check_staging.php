<?php

require 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\InvoiceStagingH;

echo "=== Checking Staging Data ===\n\n";

// Cek SO yang dimaksud
$so = InvoiceStagingH::where('sales_order_number', 'LIKE', '%241238%')->first();
if ($so) {
    echo "Found SO: {$so->sales_order_number}\n";
    echo "  Status: {$so->status}\n";
    echo "  Order Date: {$so->header_order_date}\n";
    echo "  Sent At: {$so->sent_at}\n";
} else {
    echo "SO 241238 not found in staging\n";
}

echo "\n=== All Staging Data ===\n";
$all = InvoiceStagingH::orderBy('created_at', 'desc')->take(10)->get();
echo "Total staging: " . InvoiceStagingH::count() . "\n\n";

foreach ($all as $h) {
    echo "- {$h->sales_order_number}\n";
    echo "  Status: {$h->status}\n";
    echo "  Order Date: {$h->header_order_date}\n";
    echo "  Created: {$h->created_at}\n\n";
}

echo "\n=== Filter Test (like Export page) ===\n";
$dateFrom = '2026-02-07';
$dateTo = '2026-02-07';

$filtered = InvoiceStagingH::whereDate('header_order_date', '>=', $dateFrom)
    ->whereDate('header_order_date', '<=', $dateTo)
    ->get();

echo "Filter: {$dateFrom} to {$dateTo}\n";
echo "Results: {$filtered->count()}\n";

foreach ($filtered as $h) {
    echo "- {$h->sales_order_number} (order_date: {$h->header_order_date})\n";
}
