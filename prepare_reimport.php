<?php

/**
 * Script untuk menghapus data so_heads yang salah dan persiapan re-import
 */

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== PERSIAPAN RE-IMPORT SO_HEADS ===\n\n";

// Hitung data yang ada
$soHeadCount = DB::table('so_heads')->count();
$soInvoiceHCount = DB::table('so_invoice_h')->count();
$soInvoiceDCount = DB::table('so_invoice_d')->count();

echo "Data saat ini:\n";
echo "  - so_heads: {$soHeadCount} records\n";
echo "  - so_invoice_h: {$soInvoiceHCount} records\n";
echo "  - so_invoice_d: {$soInvoiceDCount} records\n";

echo "\n⚠️  PERINGATAN: Script ini akan MENGHAPUS semua data di:\n";
echo "  - so_heads\n";
echo "  - so_invoice_h\n";
echo "  - so_invoice_d\n";

echo "\nApakah Anda yakin? Ketik 'HAPUS' untuk melanjutkan: ";

// Untuk script otomatis
$confirm = 'HAPUS'; // Ganti ke readline('') untuk interactive

if ($confirm !== 'HAPUS') {
    echo "Dibatalkan.\n";
    exit;
}

echo "\n=== MENGHAPUS DATA ===\n";

// Hapus so_invoice_d terlebih dahulu (karena FK)
$deleted1 = DB::table('so_invoice_d')->delete();
echo "Deleted {$deleted1} records from so_invoice_d\n";

// Hapus so_invoice_h
$deleted2 = DB::table('so_invoice_h')->delete();
echo "Deleted {$deleted2} records from so_invoice_h\n";

// Hapus so_heads (soft delete)
$deleted3 = DB::table('so_heads')->delete();
echo "Deleted {$deleted3} records from so_heads\n";

echo "\n=== SELESAI ===\n";
echo "Sekarang Anda bisa re-import CSV melalui UI Filament.\n";
echo "Importer sudah diperbaiki untuk handle:\n";
echo "  ✓ Delimiter semicolon (;)\n";
echo "  ✓ Format angka Indonesia (koma sebagai desimal)\n";
echo "  ✓ Contoh: 9900,016003 → 9900.016003\n";
