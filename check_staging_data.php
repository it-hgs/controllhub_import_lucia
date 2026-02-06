<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\InvoiceStagingH;
use App\Models\InvoiceStagingD;
use App\Models\InvoiceCompareH;
use App\Models\InvoiceCompareD;
use App\Models\VendorSalesOrderH;
use App\Models\VendorSalesOrderD;

$soNumber = 'SO/STR/20/241114-HH';

echo "=== Checking VendorSalesOrderD Data ===" . PHP_EOL;

$vendorSOH = VendorSalesOrderH::where('sales_order_number', $soNumber)->first();
if ($vendorSOH) {
    echo "Vendor SO Header ID: {$vendorSOH->id}" . PHP_EOL;
    echo "Sales Order Number: {$vendorSOH->sales_order_number}" . PHP_EOL;
    
    echo PHP_EOL . "=== Vendor SO Details ===" . PHP_EOL;
    $vendorDetails = $vendorSOH->details()->get();
    echo "Details Count: " . $vendorDetails->count() . PHP_EOL;
    
    foreach ($vendorDetails as $vd) {
        echo "  SKU: {$vd->stock_keeping_unit} | Qty: {$vd->unit_quantity} | Net: {$vd->line_net_value}" . PHP_EOL;
    }
} else {
    echo "Vendor SO not found for: {$soNumber}" . PHP_EOL;
}

echo PHP_EOL . "=== Checking Staging Data ===" . PHP_EOL;

$staging = InvoiceStagingH::where('sales_order_number', $soNumber)->first();
if ($staging) {
    echo "Staging Header ID: {$staging->id}" . PHP_EOL;
    echo "Invoice Number: {$staging->invoice_number}" . PHP_EOL;
    echo "Net Value: {$staging->net_value}" . PHP_EOL;
    
    echo PHP_EOL . "=== Staging Details (current) ===" . PHP_EOL;
    $details = $staging->details()->get();
    echo "Details Count: " . $details->count() . PHP_EOL;
    
    foreach ($details as $d) {
        echo "  ID: {$d->id} | SKU: '{$d->distributor_stock_keeping_unit}' | Qty: {$d->unit_quantity} | Net: {$d->net_value}" . PHP_EOL;
    }
} else {
    echo "Staging not found for SO: {$soNumber}" . PHP_EOL;
}

echo PHP_EOL . "=== Checking Compare Data ===" . PHP_EOL;

$compare = InvoiceCompareH::where('sales_order_number', $soNumber)->first();
if ($compare) {
    echo "Compare Header ID: {$compare->id}" . PHP_EOL;
    echo "Invoice Number: {$compare->invoice_number}" . PHP_EOL;
    echo "Net Value: {$compare->net_value}" . PHP_EOL;
    
    echo PHP_EOL . "=== Compare Details ===" . PHP_EOL;
    $cDetails = $compare->details()->get();
    echo "Details Count: " . $cDetails->count() . PHP_EOL;
    
    foreach ($cDetails as $cd) {
        echo "  SKU: {$cd->distributor_stock_keeping_unit} | Qty: {$cd->quantity} | Net: {$cd->net_value}" . PHP_EOL;
    }
} else {
    echo "Compare not found for SO: {$soNumber}" . PHP_EOL;
}
