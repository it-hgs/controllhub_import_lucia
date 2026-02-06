<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\InvoiceStagingH;
use App\Models\InvoiceCompareH;

echo "=== CHECKING COMPARISON DATA ===\n\n";

// Check staging data
echo "INVOICE STAGING DATA:\n";
echo "---------------------\n";
$staging = InvoiceStagingH::first();
if ($staging) {
    echo "ID: {$staging->id}\n";
    echo "Invoice Number: {$staging->invoice_number}\n";
    echo "Sales Order Number: [{$staging->sales_order_number}]\n";
    echo "Vendor SO Code: [{$staging->vendor_so_code}]\n";
    echo "Vendor SO Number: [{$staging->vendor_so_number}]\n";
    echo "Length: " . strlen($staging->sales_order_number) . "\n";
} else {
    echo "No staging data found\n";
}

echo "\n";

// Check compare data
echo "INVOICE COMPARE DATA:\n";
echo "---------------------\n";
$compare = InvoiceCompareH::first();
if ($compare) {
    echo "ID: {$compare->id}\n";
    echo "Invoice Number: {$compare->invoice_number}\n";
    echo "Sales Order Number: [{$compare->sales_order_number}]\n";
    echo "Length: " . strlen($compare->sales_order_number) . "\n";
    echo "\nTotal compare records: " . InvoiceCompareH::count() . "\n";
} else {
    echo "No compare data found\n";
}

echo "\n";

// Try to match
if ($staging && $compare) {
    echo "MATCHING TEST:\n";
    echo "--------------\n";
    echo "Staging SO: [{$staging->sales_order_number}]\n";
    echo "Compare SO: [{$compare->sales_order_number}]\n";
    echo "Exact match: " . ($staging->sales_order_number === $compare->sales_order_number ? 'YES' : 'NO') . "\n";
    echo "Case-insensitive match: " . (strcasecmp($staging->sales_order_number, $compare->sales_order_number) === 0 ? 'YES' : 'NO') . "\n";
    
    // Try finding compare record
    $found = InvoiceCompareH::where('sales_order_number', $staging->sales_order_number)->first();
    echo "Query result: " . ($found ? 'FOUND (ID: ' . $found->id . ')' : 'NOT FOUND') . "\n";
}

echo "\n=== END ===\n";
