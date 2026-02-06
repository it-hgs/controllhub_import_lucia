<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\InvoiceStagingH;
use App\Models\InvoiceStagingD;
use App\Models\InvoiceCompareH;
use App\Models\InvoiceCompareD;

echo "=== CHECKING QUANTITY DATA ===\n\n";

// Check staging details
echo "INVOICE STAGING DETAILS:\n";
echo "------------------------\n";
$staging = InvoiceStagingH::first();
if ($staging) {
    $details = $staging->details()->limit(5)->get();
    echo "Staging ID: {$staging->id}\n";
    echo "Total details: " . $staging->details()->count() . "\n\n";
    
    foreach ($details as $detail) {
        echo "ID: {$detail->id}\n";
        echo "SKU: {$detail->stock_keeping_unit}\n";
        echo "Quantity: [{$detail->quantity}]\n";
        echo "Net Value: {$detail->net_value}\n";
        echo "---\n";
    }
} else {
    echo "No staging data found\n";
}

echo "\n";

// Check compare details
echo "INVOICE COMPARE DETAILS:\n";
echo "------------------------\n";
$compare = InvoiceCompareH::first();
if ($compare) {
    $details = $compare->details()->limit(5)->get();
    echo "Compare ID: {$compare->id}\n";
    echo "Total details: " . $compare->details()->count() . "\n\n";
    
    foreach ($details as $detail) {
        echo "ID: {$detail->id}\n";
        echo "SKU: {$detail->distributor_stock_keeping_unit}\n";
        echo "Quantity: [{$detail->quantity}]\n";
        echo "Net Value: {$detail->net_value}\n";
        echo "---\n";
    }
} else {
    echo "No compare data found\n";
}

echo "\n=== END ===\n";
