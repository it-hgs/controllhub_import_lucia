<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$returnCode = 'BTBRV-TGU0011-202504-0181';

echo "=== Mencari SO dari Return Code: {$returnCode} ===\n\n";

// Get return detail
$returnDetail = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invinreturvh_d')
    ->where('req_inv_h_code', $returnCode)
    ->first();

if (!$returnDetail) {
    echo "❌ Return code tidak ditemukan\n";
    exit;
}

echo "✓ Return Code: {$returnCode}\n";
echo "✓ BKB/Inv Out Code: {$returnDetail->req_socode}\n\n";

// Get BKB/Inv Out
$bkb = DB::connection('sqlsrv_tgu')
    ->table('TGU_tr_inv_out_h')
    ->where('inv_out_code', $returnDetail->req_socode)
    ->first();

if (!$bkb) {
    echo "❌ BKB tidak ditemukan\n";
    exit;
}

echo "✓ BKB Code: {$bkb->BKB_code}\n\n";

// Get picking list
$picking = DB::connection('sqlsrv_tgu')
    ->table('tgu_pickinglist_rack_h')
    ->where('pl_rack_code', $bkb->BKB_code)
    ->first();

if (!$picking) {
    echo "❌ Picking list tidak ditemukan\n";
    exit;
}

echo "✓ Picking Code: {$picking->pl_rack_code}\n";
echo "✓ Dispatch Code: {$picking->pl_dispaching_h}\n\n";

// Get dispatch
$dispatch = DB::connection('sqlsrv_tgu')
    ->table('TGU_dispatch_h')
    ->where('Dpcth_code_h', $picking->pl_dispaching_h)
    ->first();

if (!$dispatch) {
    echo "❌ Dispatch tidak ditemukan\n";
    exit;
}

echo "✓ Invoice Number: {$dispatch->Dpcth_SO}\n\n";

// Get SO
$invoice = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invoice_h_import')
    ->where('invoice_number', $dispatch->Dpcth_SO)
    ->first();

if (!$invoice) {
    echo "❌ SO tidak ditemukan di invoice table\n";
    exit;
}

echo "╔════════════════════════════════════════════════════╗\n";
echo "║          ✅ SO BERHASIL DITEMUKAN!               ║\n";
echo "╚════════════════════════════════════════════════════╝\n\n";

echo "SO Number: {$invoice->sales_order_number}\n";
echo "Invoice: {$invoice->invoice_number}\n";
echo "Customer: " . ($invoice->ship_to_party_description ?? $invoice->sold_to_party_description ?? '-') . "\n";
echo "Invoice Date: {$invoice->invoice_date}\n";
echo "Created: {$invoice->rec_datecreated}\n";
echo "Area: {$invoice->rec_areacode}\n";
echo "Net Value: Rp " . number_format($invoice->net_value ?? 0, 0, ',', '.') . "\n";

echo "\n=== Chain lengkap ===\n";
echo "SO: {$invoice->sales_order_number}\n";
echo " ↓ Invoice: {$invoice->invoice_number}\n";
echo " ↓ Dispatch: {$picking->pl_dispaching_h}\n";
echo " ↓ Picking: {$picking->pl_rack_code}\n";
echo " ↓ BKB: {$bkb->BKB_code}\n";
echo " ↓ Inv Out: {$bkb->inv_out_code}\n";
echo " ↓ Return: {$returnCode}\n";
