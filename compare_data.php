<?php

/**
 * Script untuk compare data so_heads vs so_invoice_d
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== COMPARE SO_HEADS vs SO_INVOICE_D ===\n\n";

// Ambil sample data dari so_heads
echo "=== DATA DI SO_HEADS (5 sample) ===\n";
$soHeads = DB::table('so_heads')
    ->select(['so_number', 'principal_stock_keeping_unit', 'order_quantity', 'order_amt', 'invoice_amt'])
    ->limit(5)
    ->get();

foreach ($soHeads as $sh) {
    echo sprintf("SO: %-25s | SKU: %-10s | Ord Qty: %6s | Ord Amt: %15s | Inv Amt: %15s\n",
        substr($sh->so_number, 0, 25),
        $sh->principal_stock_keeping_unit,
        $sh->order_quantity ?? 'NULL',
        number_format($sh->order_amt ?? 0, 3),
        number_format($sh->invoice_amt ?? 0, 3)
    );
}

echo "\n=== DATA DI SO_INVOICE_D (5 sample untuk SO yang sama) ===\n";
$invoiceDetails = DB::table('so_invoice_d as d')
    ->join('so_invoice_h as h', 'd.so_invoice_h_id', '=', 'h.id')
    ->select(['h.so_number', 'd.sku', 'd.order_quantity', 'd.order_amt', 'd.invoice_amt'])
    ->limit(5)
    ->get();

foreach ($invoiceDetails as $id) {
    echo sprintf("SO: %-25s | SKU: %-10s | Ord Qty: %6s | Ord Amt: %15s | Inv Amt: %15s\n",
        substr($id->so_number, 0, 25),
        $id->sku,
        $id->order_quantity ?? 'NULL',
        number_format($id->order_amt ?? 0, 3),
        number_format($id->invoice_amt ?? 0, 3)
    );
}

// Total comparison
echo "\n=== TOTAL COMPARISON ===\n";
$soHeadTotals = DB::table('so_heads')
    ->selectRaw('SUM(order_quantity) as total_qty, SUM(order_amt) as total_amt, COUNT(*) as rows')
    ->first();

$invoiceTotals = DB::table('so_invoice_d')
    ->selectRaw('SUM(order_quantity) as total_qty, SUM(order_amt) as total_amt, COUNT(*) as rows')
    ->first();

echo "SO_HEADS:\n";
echo "  Total rows: {$soHeadTotals->rows}\n";
echo "  Total order_quantity: " . number_format($soHeadTotals->total_qty ?? 0) . "\n";
echo "  Total order_amt: " . number_format($soHeadTotals->total_amt ?? 0, 2) . "\n";

echo "\nSO_INVOICE_D:\n";
echo "  Total rows: {$invoiceTotals->rows}\n";
echo "  Total order_quantity: " . number_format($invoiceTotals->total_qty ?? 0) . "\n";
echo "  Total order_amt: " . number_format($invoiceTotals->total_amt ?? 0, 2) . "\n";

// Check for duplicates
echo "\n=== CEK DUPLIKASI ===\n";
$duplicates = DB::table('so_invoice_d as d')
    ->join('so_invoice_h as h', 'd.so_invoice_h_id', '=', 'h.id')
    ->selectRaw('h.so_number, d.sku, COUNT(*) as cnt')
    ->groupBy('h.so_number', 'd.sku')
    ->havingRaw('COUNT(*) > 1')
    ->get();

if ($duplicates->isEmpty()) {
    echo "Tidak ada duplikasi.\n";
} else {
    echo "DITEMUKAN DUPLIKASI:\n";
    foreach ($duplicates as $dup) {
        echo "  SO: {$dup->so_number} | SKU: {$dup->sku} | Count: {$dup->cnt}\n";
    }
}

echo "\n=== SELESAI ===\n";
