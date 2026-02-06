<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$soNumber = 'SO/CRC/20/099543';

echo "=== Cek Customer Data untuk {$soNumber} ===\n\n";

$so = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invoice_h_import')
    ->where('sales_order_number', $soNumber)
    ->first();

if (!$so) {
    echo "SO tidak ditemukan\n";
    exit;
}

echo "SO: {$so->sales_order_number}\n";
echo "Invoice: {$so->invoice_number}\n";
echo "Invoice Code: {$so->invimp_code}\n\n";

echo "=== Customer Info ===\n";
echo "Ship To Party Code: " . ($so->ship_to_party ?? '-') . "\n";
echo "Ship To Party Name: " . ($so->ship_to_party_description ?? '-') . "\n";
echo "Sold To Party Code: " . ($so->sold_to_party ?? '-') . "\n";
echo "Sold To Party Name: " . ($so->sold_to_party_description ?? '-') . "\n\n";

echo "=== Area Info ===\n";
echo "Area Code: {$so->rec_areacode}\n";
echo "Company Code: {$so->rec_comcode}\n\n";

// Cek apakah ada di retailer table
if ($so->ship_to_party) {
    $retailer = DB::connection('sqlsrv_tgu')
        ->table('tgu_ms_retailer')
        ->where('retailer_code', $so->ship_to_party)
        ->first();
    
    if ($retailer) {
        echo "=== Data dari Retailer Master ===\n";
        echo "Retailer Code: {$retailer->retailer_code}\n";
        echo "Retailer Name: {$retailer->retailer_name}\n";
        echo "Address: " . ($retailer->retailer_address ?? '-') . "\n";
    } else {
        echo "❌ Retailer dengan code '{$so->ship_to_party}' tidak ada di tgu_ms_retailer\n";
    }
}

echo "\n=== Invoice Info ===\n";
echo "Invoice Date: {$so->invoice_date}\n";
echo "Created: {$so->rec_datecreated}\n";
echo "Net Value: Rp " . number_format($so->net_value ?? 0, 0, ',', '.') . "\n";
