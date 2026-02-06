<?php

/**
 * Analyze Return Table Structure
 * Memahami struktur tabel tgu_tr_invinreturvh_d dan hubungannya dengan BKB
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=================================================\n";
echo "  ANALYZE RETURN TABLE STRUCTURE  \n";
echo "=================================================\n\n";

// 1. Cek struktur kolom
echo "Step 1: Melihat kolom-kolom di tabel tgu_tr_invinreturvh_d...\n";
$sample = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invinreturvh_d')
    ->where('req_inv_h_code', 'LIKE', 'BTBRV%')
    ->first();

if ($sample) {
    echo "Sample data return:\n";
    foreach ($sample as $key => $value) {
        echo "  - {$key}: " . ($value ?? 'NULL') . "\n";
    }
} else {
    echo "Tidak ada data return dengan BTBRV\n";
}

echo "\n";

// 2. Cek semua BKB code yang ada
echo "Step 2: Melihat sample BKB codes...\n";
$bkbSamples = DB::connection('sqlsrv_tgu')
    ->table('TGU_tr_inv_out_h')
    ->select('BKB_code', 'inv_out_code')
    ->limit(10)
    ->get();

echo "Sample BKB codes:\n";
foreach ($bkbSamples as $bkb) {
    echo "  - BKB_code: {$bkb->BKB_code} | inv_out_code: {$bkb->inv_out_code}\n";
}

echo "\n";

// 3. Coba cari pattern matching antara return dan BKB
echo "Step 3: Mencari hubungan antara Return dan BKB...\n";
echo "Checking: Apakah ada BKB yang muncul di kolom return?\n\n";

// Ambil beberapa BKB yang ada di picking list (artinya punya chain)
$bkbWithChain = DB::connection('sqlsrv_tgu')
    ->table('TGU_tr_inv_out_h as bkb')
    ->join('tgu_pickinglist_rack_h as pl', 'bkb.BKB_code', '=', 'pl.pl_rack_code')
    ->select('bkb.BKB_code', 'bkb.inv_out_code')
    ->limit(5)
    ->get();

foreach ($bkbWithChain as $bkb) {
    echo "BKB: {$bkb->BKB_code}\n";
    
    // Cek apakah ada return yang berkaitan
    $return = DB::connection('sqlsrv_tgu')
        ->table('tgu_tr_invinreturvh_d')
        ->where(function($query) use ($bkb) {
            $query->where('req_inv_h_code', 'LIKE', "%{$bkb->BKB_code}%")
                  ->orWhere('req_socode', 'LIKE', "%{$bkb->BKB_code}%")
                  ->orWhere('req_inv_h_code', 'LIKE', "BTBRV%{$bkb->inv_out_code}%");
        })
        ->first();
    
    if ($return) {
        echo "  ✓ FOUND Return: {$return->req_inv_h_code}\n";
        echo "    req_socode: {$return->req_socode}\n";
    } else {
        echo "  ✗ No return found\n";
    }
    echo "\n";
}

echo "=================================================\n";
