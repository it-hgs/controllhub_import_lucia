<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\InvoiceStagingH;
use Illuminate\Support\Facades\DB;

echo "=== INVOICE STAGING H - Penjelasan ===" . PHP_EOL . PHP_EOL;

$stagings = InvoiceStagingH::withTrashed()->get();

echo "Total staging: " . $stagings->count() . PHP_EOL . PHP_EOL;

foreach ($stagings as $s) {
    echo "=== ID: {$s->id} ===" . PHP_EOL;
    echo "vendor_so_id: {$s->vendor_so_id}" . PHP_EOL;
    echo "vendor_so_code: {$s->vendor_so_code}" . PHP_EOL;
    echo "vendor_so_number: {$s->vendor_so_number}" . PHP_EOL;
    echo "sales_order_number: {$s->sales_order_number}" . PHP_EOL;
    echo "invoice_number: {$s->invoice_number}" . PHP_EOL;
    echo "retailer_code: {$s->retailer_code}" . PHP_EOL;
    echo "status: {$s->status}" . PHP_EOL;
    echo "deleted_at: " . ($s->deleted_at ?? 'NULL') . PHP_EOL;
    echo PHP_EOL;
}

echo "=== PENJELASAN FIELD ===" . PHP_EOL;
echo "vendor_so_id     = ID dari table vendor_sales_order_h (source)" . PHP_EOL;
echo "vendor_so_code   = Code unik dari Vendor SO" . PHP_EOL;
echo "vendor_so_number = Nomor SO dari Vendor (mirip sales_order_number)" . PHP_EOL;
echo "sales_order_number = Nomor SO yang digunakan untuk matching" . PHP_EOL;
echo "invoice_number   = Nomor invoice yang akan dikirim ke RCM" . PHP_EOL;
echo PHP_EOL;

echo "=== VENDOR SALES ORDER H ===" . PHP_EOL;
$vendorSOs = DB::table('vendor_sales_order_h')->get();
echo "Total: " . $vendorSOs->count() . PHP_EOL;
foreach ($vendorSOs as $v) {
    echo "  ID: {$v->id} | SO: {$v->sales_order_number} | Invoice: {$v->invoice_number}" . PHP_EOL;
}
