<?php

/**
 * Trace Complete SO: SO/STR/20/213585-HH
 * Dari awal sampai barang kembali (jika ada)
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$soNumber = 'SO/STR/20/213585-HH';

echo "=================================================\n";
echo "  TRACE COMPLETE SO: {$soNumber}  \n";
echo "=================================================\n\n";

// 1. CARI INVOICE
echo "STEP 1: Cari Invoice dari SO Number\n";
echo "─────────────────────────────────────────────────\n";
$invoice = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invoice_h_import')
    ->where('sales_order_number', $soNumber)
    ->first();

if (!$invoice) {
    echo "❌ SO tidak ditemukan!\n";
    exit(1);
}

echo "✓ SO Number:         {$invoice->sales_order_number}\n";
echo "✓ Invoice Number:    {$invoice->invoice_number}\n";
echo "✓ Invoice Code:      {$invoice->invimp_code}\n";
echo "✓ Invoice Date:      {$invoice->invoice_date}\n";
echo "✓ Retailer:          {$invoice->retailer_name} ({$invoice->retailer_code})\n";
echo "✓ Area:              {$invoice->rec_areacode}\n";
echo "✓ Total Value:       Rp " . number_format($invoice->net_value, 0, ',', '.') . "\n";
echo "\n";

// 2. CARI DETAIL PRODUK
echo "STEP 2: Detail Produk SO\n";
echo "─────────────────────────────────────────────────\n";
$details = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invoice_d_import as d')
    ->leftJoin('tgu_ms_product_Business as p', 'd.distributor_stock_keeping_unit', '=', 'p.SKU_Business')
    ->where('d.invimp_code', $invoice->invimp_code)
    ->select([
        'd.line_number',
        'd.distributor_stock_keeping_unit as sku',
        'p.SKU_description as product_name',
        'd.unit_quantity as qty',
        'd.unit',
    ])
    ->distinct()
    ->orderBy('d.line_number')
    ->get();

echo "Total Items: " . $details->count() . "\n";
foreach ($details as $detail) {
    echo "  Line {$detail->line_number}: SKU {$detail->sku} - {$detail->product_name}\n";
    echo "              Qty: {$detail->qty} {$detail->unit}\n";
}
echo "\n";

// 3. CARI DISPATCH
echo "STEP 3: Cari Dispatch (DPC Open)\n";
echo "─────────────────────────────────────────────────\n";
$dispatch = DB::connection('sqlsrv_tgu')
    ->table('TGU_dispatch_h')
    ->where('Dpcth_SO', $invoice->invoice_number)
    ->first();

if (!$dispatch) {
    echo "❌ Dispatch tidak ditemukan\n\n";
    echo "Kemungkinan SO masih di tahap Invoice, belum masuk Dispatch.\n";
    exit(0);
}

echo "✓ Dispatch Code:     {$dispatch->Dpcth_code_h}\n";
echo "✓ Dispatch SO Ref:   {$dispatch->Dpcth_SO}\n";
echo "✓ Created:           {$dispatch->rec_datecreated}\n";
echo "\n";

// 4. CARI PICKING
echo "STEP 4: Cari Picking List\n";
echo "─────────────────────────────────────────────────\n";
$picking = DB::connection('sqlsrv_tgu')
    ->table('tgu_pickinglist_rack_h')
    ->where('pl_dispaching_h', $dispatch->Dpcth_code_h)
    ->first();

if (!$picking) {
    echo "❌ Picking tidak ditemukan\n\n";
    echo "Kemungkinan SO masih di tahap Dispatch, belum di-picking.\n";
    exit(0);
}

echo "✓ Picking Code:      {$picking->pl_rack_code}\n";
echo "✓ RQI:               " . ($picking->pl_request ?? 'N/A') . "\n";
echo "✓ Dispatch Ref:      {$picking->pl_dispaching_h}\n";
echo "✓ Created:           {$picking->rec_datecreated}\n";
echo "\n";

// 5. CARI BKB
echo "STEP 5: Cari BKB (Inv Out / Serah Terima)\n";
echo "─────────────────────────────────────────────────\n";
$bkb = DB::connection('sqlsrv_tgu')
    ->table('TGU_tr_inv_out_h')
    ->where('BKB_code', $picking->pl_rack_code)
    ->first();

if (!$bkb) {
    echo "❌ BKB tidak ditemukan\n\n";
    echo "Kemungkinan SO masih di tahap Picking, belum keluar dari gudang.\n";
    exit(0);
}

echo "✓ BKB Code:          {$bkb->BKB_code}\n";
echo "✓ Inv Out Code:      {$bkb->inv_out_code}\n";
echo "✓ Created:           {$bkb->rec_datecreated}\n";
echo "\n";

// 6. CARI RETURN (BARANG KEMBALI)
echo "STEP 6: Cari Barang yang Dikembalikan\n";
echo "─────────────────────────────────────────────────\n";
$returns = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invinreturvh_d as ret')
    ->leftJoin('tgu_ms_product_Business as p', function($join) {
        $join->on(DB::raw("REPLACE(REPLACE(ret.req_productcode, '-PCS', ''), '-CTN', '')"), '=', 'p.SKU_Business');
    })
    ->where('ret.req_socode', '=', $bkb->inv_out_code)
    ->select([
        'ret.req_inv_h_code',
        'ret.req_inv_d_code',
        DB::raw("REPLACE(REPLACE(ret.req_productcode, '-PCS', ''), '-CTN', '') as sku"),
        'p.SKU_description as product_name',
        'ret.req_qty_retur_pcs',
        'ret.req_qty_retur_ctn',
        'ret.req_qtyreturtotal_cnvrtpcs as qty_return_total',
        'ret.req_reason as reason',
    ])
    ->get();

if ($returns->isEmpty()) {
    echo "✓ Tidak ada barang yang dikembalikan (Return kosong)\n";
    echo "\nSO sudah selesai sampai BKB tanpa return.\n";
} else {
    echo "✓ Return Code:       {$returns->first()->req_inv_h_code}\n";
    echo "✓ Total Items:       " . $returns->count() . "\n";
    echo "✓ Total Qty:         " . $returns->sum('qty_return_total') . " pcs\n\n";
    
    echo "Detail Barang Dikembalikan:\n";
    foreach ($returns as $index => $ret) {
        echo "  " . ($index + 1) . ". SKU: {$ret->sku}\n";
        echo "     Produk: " . ($ret->product_name ?? '-') . "\n";
        echo "     Qty Return: {$ret->req_qty_retur_pcs} PCS / {$ret->req_qty_retur_ctn} CTN\n";
        echo "     Total: {$ret->qty_return_total} pcs\n";
        echo "     Alasan: " . ($ret->reason ?: '-') . "\n";
        echo "\n";
    }
}

// SUMMARY
echo "\n=================================================\n";
echo "  SUMMARY - COMPLETE CHAIN  \n";
echo "=================================================\n\n";

echo "SO Number:        {$soNumber}\n";
echo "Invoice Number:   {$invoice->invoice_number}\n";
echo "Invoice Code:     {$invoice->invimp_code}\n";
echo "Dispatch Code:    {$dispatch->Dpcth_code_h}\n";
if ($picking->pl_request) {
    echo "RQI Code:         {$picking->pl_request}\n";
}
echo "Picking Code:     {$picking->pl_rack_code}\n";
echo "BKB Code:         {$bkb->BKB_code}\n";
echo "Inv Out Code:     {$bkb->inv_out_code}\n";
if ($returns->isNotEmpty()) {
    echo "Return Code:      {$returns->first()->req_inv_h_code}\n";
    echo "Return Items:     " . $returns->count() . " items (" . $returns->sum('qty_return_total') . " pcs)\n";
}

echo "\n🔗 Test di UI:\n";
echo "http://127.0.0.1:8000/admin/so-tracking\n";
echo "Input: {$soNumber}\n";
echo "=================================================\n";
