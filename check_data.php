<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Cek Data SO Head ===\n";
$soHeads = DB::table('so_heads')
    ->select('so_number', 'principal_stock_keeping_unit', 'order_quantity', 'order_amt', 'confirmed_quantity', 'confirmed_amt', 'invoice_amt', 'tax_amt')
    ->take(3)
    ->get();

foreach ($soHeads as $s) {
    echo "SO: {$s->so_number} | SKU: {$s->principal_stock_keeping_unit}\n";
    echo "  OrderQty: {$s->order_quantity} | OrderAmt: {$s->order_amt}\n";
    echo "  ConfirmQty: {$s->confirmed_quantity} | ConfirmAmt: {$s->confirmed_amt}\n";
    echo "  InvoiceAmt: {$s->invoice_amt} | TaxAmt: {$s->tax_amt}\n\n";
}

echo "\n=== Cek Data SO Invoice Detail ===\n";
$soInvoiceD = DB::table('so_invoice_d')
    ->select('sku', 'order_quantity', 'order_amt', 'confirmed_quantity', 'confirmed_amt', 'invoice_amt', 'tax_amt')
    ->take(3)
    ->get();

foreach ($soInvoiceD as $d) {
    echo "SKU: {$d->sku}\n";
    echo "  OrderQty: {$d->order_quantity} | OrderAmt: {$d->order_amt}\n";
    echo "  ConfirmQty: {$d->confirmed_quantity} | ConfirmAmt: {$d->confirmed_amt}\n";
    echo "  InvoiceAmt: {$d->invoice_amt} | TaxAmt: {$d->tax_amt}\n\n";
}
