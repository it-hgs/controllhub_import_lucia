<?php

/**
 * Script untuk memperbaiki data numeric yang salah format di so_heads
 * Nilai yang > 1 miliar kemungkinan besar salah parsing
 * Contoh: 9900,016003 dibaca sebagai 9900016003 → harusnya 9900.016003
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== PERBAIKAN DATA NUMERIC DI SO_HEADS ===\n\n";

// Cek berapa banyak data yang nilainya > 1 juta (kemungkinan salah)
$wrongData = DB::table('so_heads')
    ->where(function($q) {
        $q->where('order_amt', '>', 1000000)
          ->orWhere('confirmed_amt', '>', 1000000)
          ->orWhere('picked_amt', '>', 1000000)
          ->orWhere('packed_amt', '>', 1000000)
          ->orWhere('invoice_amt', '>', 1000000);
    })
    ->count();

echo "Data dengan nilai > 1 juta (kemungkinan salah format): {$wrongData}\n";

if ($wrongData == 0) {
    echo "Tidak ada data yang perlu diperbaiki.\n";
    exit;
}

// Function untuk fix nilai: bagi dengan 1000000 jika > 10 juta
function fixValue($value) {
    if ($value === null) return null;
    
    // Jika nilai > 10 juta, kemungkinan salah parsing (koma jadi hilang)
    // Contoh: 9900,016003 → 9900016003 → harusnya 9900.016003
    // Jadi kita perlu bagi dengan 1000000 (karena 6 digit desimal)
    if ($value > 10000000) {
        return $value / 1000000;
    }
    
    return $value;
}

echo "\nContoh data yang akan diperbaiki:\n";
$samples = DB::table('so_heads')
    ->where('order_amt', '>', 1000000)
    ->select(['id', 'so_number', 'principal_stock_keeping_unit', 'order_amt', 'invoice_amt'])
    ->limit(5)
    ->get();

foreach ($samples as $s) {
    $newOrderAmt = fixValue($s->order_amt);
    echo sprintf("  ID: %d | order_amt: %s → %s\n", 
        $s->id,
        number_format($s->order_amt, 2),
        number_format($newOrderAmt, 6)
    );
}

echo "\n⚠️  PERHATIAN: Ini akan mengubah data. Lanjutkan? (y/n): ";

// Untuk script otomatis, langsung yes
$confirm = 'y'; // Ganti ke readline untuk interactive

if (strtolower($confirm) !== 'y') {
    echo "Dibatalkan.\n";
    exit;
}

// Fix semua kolom amount
$columnsToFix = [
    'order_amt',
    'confirmed_amt',
    'picked_amt',
    'packed_amt',
    'invoice_amt',
    'sales_before_tax_amt',
    'tax_amt',
];

$updated = 0;
foreach ($columnsToFix as $column) {
    // Update records where value > 10 million
    $affected = DB::table('so_heads')
        ->where($column, '>', 10000000)
        ->update([
            $column => DB::raw("{$column} / 1000000")
        ]);
    
    if ($affected > 0) {
        echo "Fixed {$affected} records in column: {$column}\n";
        $updated += $affected;
    }
}

echo "\n=== HASIL ===\n";
echo "Total records yang diperbaiki: {$updated}\n";

// Verifikasi
echo "\n=== VERIFIKASI DATA SETELAH PERBAIKAN ===\n";
$verifyData = DB::table('so_heads')
    ->select(['so_number', 'principal_stock_keeping_unit', 'order_amt', 'invoice_amt'])
    ->limit(5)
    ->get();

foreach ($verifyData as $v) {
    echo sprintf("  SO: %-25s | SKU: %-10s | order_amt: %15s | invoice_amt: %15s\n",
        substr($v->so_number, 0, 25),
        $v->principal_stock_keeping_unit,
        number_format($v->order_amt ?? 0, 2),
        number_format($v->invoice_amt ?? 0, 2)
    );
}

echo "\n=== SELESAI ===\n";
