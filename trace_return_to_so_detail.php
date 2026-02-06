<?php

/**
 * Trace Return ke SO: BTBRV-TGU0011-202504-0181
 * Dari return code balik ke SO Number
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$returnCode = 'BTBRV-TGU0011-202504-0181';

echo "=================================================\n";
echo "  TRACE RETURN TO SO: {$returnCode}  \n";
echo "=================================================\n\n";

// 1. CARI RETURN DATA
echo "STEP 1: Cari Return Data\n";
echo "─────────────────────────────────────────────────\n";
$returns = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invinreturvh_d')
    ->where('req_inv_h_code', $returnCode)
    ->get();

if ($returns->isEmpty()) {
    echo "❌ Return tidak ditemukan!\n";
    exit(1);
}

echo "✓ Return Code:       {$returnCode}\n";
echo "✓ req_socode:        {$returns->first()->req_socode}\n";
echo "✓ Area:              {$returns->first()->rec_areacode}\n";
echo "✓ Total Items:       " . $returns->count() . "\n\n";

echo "Detail Return:\n";
foreach ($returns as $index => $ret) {
    echo "  " . ($index + 1) . ". SKU: {$ret->req_productcode}\n";
    echo "     Qty Return: {$ret->req_qty_retur_pcs} PCS / {$ret->req_qty_retur_ctn} CTN\n";
    echo "     Total: {$ret->req_qtyreturtotal_cnvrtpcs} pcs\n";
}
echo "\n";

$reqSocode = $returns->first()->req_socode;

// 2. CARI BKB dari req_socode
echo "STEP 2: Cari BKB dari req_socode\n";
echo "─────────────────────────────────────────────────\n";
$bkb = DB::connection('sqlsrv_tgu')
    ->table('TGU_tr_inv_out_h')
    ->where('inv_out_code', $reqSocode)
    ->first();

if (!$bkb) {
    echo "❌ BKB tidak ditemukan untuk inv_out_code: {$reqSocode}\n";
    echo "Kemungkinan return ini tanpa BKB atau jalur berbeda.\n";
    exit(1);
}

echo "✓ BKB Code:          {$bkb->BKB_code}\n";
echo "✓ Inv Out Code:      {$bkb->inv_out_code}\n";
echo "✓ Created:           {$bkb->rec_datecreated}\n";
echo "\n";

// 3. CARI PICKING dari BKB
echo "STEP 3: Cari Picking dari BKB\n";
echo "─────────────────────────────────────────────────\n";
$picking = DB::connection('sqlsrv_tgu')
    ->table('tgu_pickinglist_rack_h')
    ->where('pl_rack_code', $bkb->BKB_code)
    ->first();

if (!$picking) {
    echo "❌ Picking tidak ditemukan untuk BKB: {$bkb->BKB_code}\n";
    echo "Kemungkinan jalur lama tanpa picking list.\n";
    exit(1);
}

echo "✓ Picking Code:      {$picking->pl_rack_code}\n";
echo "✓ RQI:               " . ($picking->pl_request ?? 'N/A') . "\n";
echo "✓ Dispatch Ref:      {$picking->pl_dispaching_h}\n";
echo "\n";

// 4. CARI DISPATCH dari Picking
echo "STEP 4: Cari Dispatch dari Picking\n";
echo "─────────────────────────────────────────────────\n";
$dispatch = DB::connection('sqlsrv_tgu')
    ->table('TGU_dispatch_h')
    ->where('Dpcth_code_h', $picking->pl_dispaching_h)
    ->first();

if (!$dispatch) {
    echo "❌ Dispatch tidak ditemukan untuk picking: {$picking->pl_dispaching_h}\n";
    exit(1);
}

echo "✓ Dispatch Code:     {$dispatch->Dpcth_code_h}\n";
echo "✓ Invoice Ref:       {$dispatch->Dpcth_SO}\n";
echo "\n";

// 5. CARI INVOICE & SO
echo "STEP 5: Cari Invoice & SO\n";
echo "─────────────────────────────────────────────────\n";
$invoice = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invoice_h_import')
    ->where('invoice_number', $dispatch->Dpcth_SO)
    ->first();

if (!$invoice) {
    echo "❌ Invoice tidak ditemukan untuk invoice_number: {$dispatch->Dpcth_SO}\n";
    exit(1);
}

echo "✓ SO Number:         {$invoice->sales_order_number}\n";
echo "✓ Invoice Number:    {$invoice->invoice_number}\n";
echo "✓ Invoice Code:      {$invoice->invimp_code}\n";
echo "✓ Retailer:          {$invoice->retailer_name} ({$invoice->retailer_code})\n";
echo "✓ Total Value:       Rp " . number_format($invoice->net_value, 0, ',', '.') . "\n";
echo "\n";

// 6. DETAIL PRODUK SO
echo "STEP 6: Detail Produk SO\n";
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
    echo "  Line {$detail->line_number}: SKU {$detail->sku} - " . ($detail->product_name ?? '-') . "\n";
    echo "              Qty: {$detail->qty} {$detail->unit}\n";
}
echo "\n";

// SUMMARY
echo "\n=================================================\n";
echo "  SUMMARY - COMPLETE CHAIN (FROM RETURN)  \n";
echo "=================================================\n\n";

echo "Return Code:      {$returnCode}\n";
echo "Return req_socode: {$reqSocode}\n";
echo "BKB Code:         {$bkb->BKB_code}\n";
echo "Picking Code:     {$picking->pl_rack_code}\n";
if ($picking->pl_request) {
    echo "RQI Code:         {$picking->pl_request}\n";
}
echo "Dispatch Code:    {$dispatch->Dpcth_code_h}\n";
echo "Invoice Number:   {$invoice->invoice_number}\n";
echo "Invoice Code:     {$invoice->invimp_code}\n";
echo "SO Number:        {$invoice->sales_order_number}\n";

echo "\n🔗 Test di UI:\n";
echo "http://127.0.0.1:8000/admin/so-tracking\n";
echo "Input: {$invoice->sales_order_number}\n";
echo "=================================================\n";
