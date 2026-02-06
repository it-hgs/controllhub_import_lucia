<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Update SO Invoice Detail dari SO Head ===\n\n";

// Ambil semua so_invoice_d yang kolom barunya masih NULL
$invoiceDetails = DB::table('so_invoice_d')
    ->whereNull('order_quantity')
    ->get();

echo "Total detail yang perlu diupdate: " . $invoiceDetails->count() . "\n\n";

$updated = 0;
$notFound = 0;

foreach ($invoiceDetails as $detail) {
    // Cari data dari so_heads berdasarkan so_number dan SKU
    $soHead = DB::table('so_heads')
        ->where('so_number', $detail->so_number)
        ->where('principal_stock_keeping_unit', $detail->sku)
        ->first();
    
    if ($soHead) {
        DB::table('so_invoice_d')
            ->where('id', $detail->id)
            ->update([
                'order_quantity' => $soHead->order_quantity,
                'order_amt' => $soHead->order_amt,
                'confirmed_quantity' => $soHead->confirmed_quantity,
                'confirmed_amt' => $soHead->confirmed_amt,
                'picked_quantity' => $soHead->picked_quantity,
                'picked_amt' => $soHead->picked_amt,
                'packed_quantity' => $soHead->packed_quantity,
                'packed_amt' => $soHead->packed_amt,
                'delivered_quantity' => $soHead->delivered_quantity,
                'invoice_amt' => $soHead->invoice_amt,
                'sales_before_tax_amt' => $soHead->sales_before_tax_amt,
                'tax_amt' => $soHead->tax_amt,
                'invoice_discount' => $soHead->invoice_discount,
            ]);
        $updated++;
    } else {
        $notFound++;
        echo "  Not found: {$detail->so_number} / {$detail->sku}\n";
    }
}

echo "\n=== Hasil ===\n";
echo "Updated: {$updated}\n";
echo "Not Found: {$notFound}\n";

// Verify
echo "\n=== Verifikasi Data Setelah Update ===\n";
$sample = DB::table('so_invoice_d')
    ->select('sku', 'order_quantity', 'order_amt', 'invoice_amt', 'tax_amt')
    ->take(3)
    ->get();

foreach ($sample as $d) {
    echo "SKU: {$d->sku} | OrderQty: {$d->order_quantity} | OrderAmt: {$d->order_amt} | InvAmt: {$d->invoice_amt}\n";
}
