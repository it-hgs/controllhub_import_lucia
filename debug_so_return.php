<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$soNumber = 'SO/CRC/20/043755-HH';

echo "Checking SO: {$soNumber}\n\n";

// Get invoice
$invoice = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invoice_h_import')
    ->where('sales_order_number', $soNumber)
    ->first();

echo "Invoice: {$invoice->invoice_number}\n";
echo "Invoice Code: {$invoice->invimp_code}\n";
echo "Area: {$invoice->rec_areacode}\n\n";

// Get BKB
$bkb = DB::connection('sqlsrv_tgu')
    ->table('TGU_tr_inv_out_h as bkb')
    ->join('tgu_pickinglist_rack_h as pl', 'bkb.BKB_code', '=', 'pl.pl_rack_code')
    ->join('TGU_dispatch_h as dsp', 'pl.pl_dispaching_h', '=', 'dsp.Dpcth_code_h')
    ->where('dsp.Dpcth_SO', $invoice->invoice_number)
    ->select('bkb.inv_out_code', 'bkb.BKB_code')
    ->first();

echo "BKB Code: {$bkb->BKB_code}\n";
echo "Inv Out Code: {$bkb->inv_out_code}\n\n";

// Check return dengan inv_out_code exact match
echo "Return dengan req_socode = '{$bkb->inv_out_code}':\n";
$returns = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invinreturvh_d')
    ->where('req_inv_h_code', 'LIKE', 'BTBRV%')
    ->where('req_socode', '=', $bkb->inv_out_code)
    ->get();

echo "Found: " . $returns->count() . " items\n\n";
foreach ($returns as $ret) {
    echo "- SKU: {$ret->req_productcode} | Qty: {$ret->req_qtyreturtotal_cnvrtpcs} | Return Code: {$ret->req_inv_h_code}\n";
}

// Check detail produk
echo "\n\nDetail Produk SO:\n";
$details = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invoice_d_import')
    ->where('invimp_code', $invoice->invimp_code)
    ->get();

foreach ($details as $d) {
    echo "- Line: {$d->line_number} | SKU: {$d->distributor_stock_keeping_unit} | Qty: {$d->unit_quantity} {$d->unit}\n";
}
