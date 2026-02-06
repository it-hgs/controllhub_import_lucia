<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\InvoiceStagingH;
use App\Models\InvoiceStagingD;
use App\Models\VendorSalesOrderH;
use App\Models\VendorSalesOrderD;

echo "=== Fixing Staging SKU Data ===" . PHP_EOL;

// Get all staging details with empty SKU
$stagingDetails = InvoiceStagingD::where(function($q) {
    $q->whereNull('distributor_stock_keeping_unit')
      ->orWhere('distributor_stock_keeping_unit', '');
})->get();

echo "Found " . $stagingDetails->count() . " staging details with empty SKU" . PHP_EOL;

$fixed = 0;
foreach ($stagingDetails as $stagingD) {
    // Get the vendor detail ID
    if ($stagingD->vendor_so_detail_id) {
        $vendorD = VendorSalesOrderD::find($stagingD->vendor_so_detail_id);
        if ($vendorD && $vendorD->stock_keeping_unit) {
            $stagingD->distributor_stock_keeping_unit = $vendorD->stock_keeping_unit;
            $stagingD->principal_stock_keeping_unit = $vendorD->stock_keeping_unit;
            $stagingD->save();
            
            echo "  Fixed ID {$stagingD->id}: SKU = {$vendorD->stock_keeping_unit}" . PHP_EOL;
            $fixed++;
        }
    } else {
        // Try to match by line number and staging header
        $header = $stagingD->header;
        if ($header) {
            $vendorH = VendorSalesOrderH::where('sales_order_number', $header->sales_order_number)->first();
            if ($vendorH) {
                $vendorD = $vendorH->details()->where('line_number', $stagingD->line_number)->first();
                if ($vendorD && $vendorD->stock_keeping_unit) {
                    $stagingD->distributor_stock_keeping_unit = $vendorD->stock_keeping_unit;
                    $stagingD->principal_stock_keeping_unit = $vendorD->stock_keeping_unit;
                    $stagingD->save();
                    
                    echo "  Fixed ID {$stagingD->id}: SKU = {$vendorD->stock_keeping_unit} (matched by line_number)" . PHP_EOL;
                    $fixed++;
                }
            }
        }
    }
}

echo PHP_EOL . "Fixed {$fixed} staging details" . PHP_EOL;

// Verify
echo PHP_EOL . "=== Verifying Fix ===" . PHP_EOL;
$stillEmpty = InvoiceStagingD::where(function($q) {
    $q->whereNull('distributor_stock_keeping_unit')
      ->orWhere('distributor_stock_keeping_unit', '');
})->count();

echo "Remaining with empty SKU: {$stillEmpty}" . PHP_EOL;
