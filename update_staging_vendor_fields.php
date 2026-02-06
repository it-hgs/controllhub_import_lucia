<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\InvoiceStagingH;
use App\Models\VendorSalesOrderH;
use Illuminate\Support\Facades\DB;

echo "=== Updating existing staging with vendor fields ===" . PHP_EOL;

$stagings = InvoiceStagingH::all();

foreach ($stagings as $staging) {
    $vendorSO = VendorSalesOrderH::find($staging->vendor_so_id);
    
    if (!$vendorSO) {
        echo "Staging ID {$staging->id}: Vendor SO not found" . PHP_EOL;
        continue;
    }
    
    $staging->update([
        'type' => $vendorSO->type,
        'auxiliary_number' => $vendorSO->auxiliary_number,
        'company_code' => $vendorSO->company_code,
        'customer_purchase_order_number' => $vendorSO->customer_purchase_order_number,
        'van_eod_number' => $vendorSO->van_eod_number,
        'cashbill_number' => $vendorSO->cashbill_number,
        'sales_representative_code' => $vendorSO->sales_representative_code,
        'terms' => $vendorSO->terms,
        'remarks' => $vendorSO->remarks,
        'billing_retailer_code' => $vendorSO->billing_retailer_code,
        'invoice_discount' => $vendorSO->invoice_discount ?? 0,
        'vendor_status' => $vendorSO->vendor_status,
        'vendor_last_updated_at' => $vendorSO->vendor_last_updated_at,
    ]);
    
    echo "Updated staging ID {$staging->id} with vendor fields from SO {$vendorSO->sales_order_number}" . PHP_EOL;
}

echo PHP_EOL . "Done!" . PHP_EOL;
