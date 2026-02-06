<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\InvoiceCompareD;

$detail = InvoiceCompareD::where('distributor_stock_keeping_unit', '190067')->first();

if ($detail) {
    echo "SKU: {$detail->distributor_stock_keeping_unit}" . PHP_EOL;
    echo "Discount Percentage (raw): " . var_export($detail->getRawOriginal('discount_percentage'), true) . PHP_EOL;
    echo "Discount Percentage (cast): " . var_export($detail->discount_percentage, true) . PHP_EOL;
    echo "Unit Price: " . var_export($detail->unit_price, true) . PHP_EOL;
    echo "Subtotal: " . var_export($detail->subtotal, true) . PHP_EOL;
    echo "Net Value: " . var_export($detail->net_value, true) . PHP_EOL;
} else {
    echo "SKU 190067 not found" . PHP_EOL;
}
