<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "=== INVOICE STAGING H - All Columns ===" . PHP_EOL;
$columns = Schema::getColumnListing('invoice_staging_h');
foreach ($columns as $col) {
    echo "  - $col" . PHP_EOL;
}

echo PHP_EOL . "=== VENDOR SALES ORDER H - All Columns ===" . PHP_EOL;
$columns = Schema::getColumnListing('vendor_sales_order_h');
foreach ($columns as $col) {
    echo "  - $col" . PHP_EOL;
}

echo PHP_EOL . "=== Sample Data from Staging ===" . PHP_EOL;
$staging = DB::table('invoice_staging_h')->first();
if ($staging) {
    foreach ((array)$staging as $key => $value) {
        echo "  $key: " . ($value ?? 'NULL') . PHP_EOL;
    }
}

echo PHP_EOL . "=== Sample Data from Vendor SO ===" . PHP_EOL;
$vendor = DB::table('vendor_sales_order_h')->first();
if ($vendor) {
    foreach ((array)$vendor as $key => $value) {
        echo "  $key: " . ($value ?? 'NULL') . PHP_EOL;
    }
}
