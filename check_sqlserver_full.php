<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Checking Current SQL Server Data ===" . PHP_EOL;

$invoiceNumber = 'IN/STR/20/203488';

// Check h_import
echo PHP_EOL . "=== tgu_tr_invoice_h_import ===" . PHP_EOL;
$header = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invoice_h_import')
    ->where('invoice_number', $invoiceNumber)
    ->first();

if ($header) {
    echo "invoice_number: {$header->invoice_number}" . PHP_EOL;
    echo "invimp_code: {$header->invimp_code}" . PHP_EOL;
    echo "retailer_code: {$header->retailer_code}" . PHP_EOL;
    echo "retailer_name: {$header->retailer_name}" . PHP_EOL;
    echo "billing_retailer_code: " . ($header->billing_retailer_code ?? 'NULL') . PHP_EOL;
    echo "billing_retailer_name: " . ($header->billing_retailer_name ?? 'NULL') . PHP_EOL;
    echo "sales_representative_code: " . ($header->sales_representative_code ?? 'NULL') . PHP_EOL;
    echo "terms: " . ($header->terms ?? 'NULL') . PHP_EOL;
    echo "site_code: " . ($header->site_code ?? 'NULL') . PHP_EOL;
    echo "branch_code: " . ($header->branch_code ?? 'NULL') . PHP_EOL;
    echo "invoice_discount: " . ($header->invoice_discount ?? 'NULL') . PHP_EOL;
    echo "invoice_discrepancy: " . ($header->invoice_discrepancy ?? 'NULL') . PHP_EOL;
    echo "promotional_discount: " . ($header->promotional_discount ?? 'NULL') . PHP_EOL;
    echo "client: " . ($header->client ?? 'NULL') . PHP_EOL;
    echo "client_status: " . ($header->client_status ?? 'NULL') . PHP_EOL;
    echo "Dispatch_to: " . ($header->Dispatch_to ?? 'NULL') . PHP_EOL;
    echo "Kulier: " . ($header->Kulier ?? 'NULL') . PHP_EOL;
    echo "net_value: {$header->net_value}" . PHP_EOL;
}

// Check d_import
echo PHP_EOL . "=== tgu_tr_invoice_d_import ===" . PHP_EOL;
$details = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invoice_d_import')
    ->where('invoice_number', $invoiceNumber)
    ->get();

echo "Total details: " . $details->count() . PHP_EOL;
foreach ($details->take(3) as $d) {
    echo "  Line {$d->line_number}: SKU {$d->distributor_stock_keeping_unit}" . PHP_EOL;
    echo "    type: {$d->type}" . PHP_EOL;
    echo "    unit_quantity: {$d->unit_quantity}" . PHP_EOL;
    echo "    unit_price: {$d->unit_price}" . PHP_EOL;
    echo "    discount_percentage: {$d->discount_percentage}" . PHP_EOL;
    echo "    gross_value: {$d->gross_value}" . PHP_EOL;
    echo "    net_value: {$d->net_value}" . PHP_EOL;
}

// Check draft_main
echo PHP_EOL . "=== tr_inv_draft_main ===" . PHP_EOL;
$draft = DB::connection('sqlsrv_tgu')
    ->table('tr_inv_draft_main')
    ->where('invoice_number', $invoiceNumber)
    ->first();

if ($draft) {
    echo "Tr_Inv_draft_main_Code: {$draft->Tr_Inv_draft_main_Code}" . PHP_EOL;
    echo "Ms_bisnis: " . ($draft->Ms_bisnis ?? 'NULL') . PHP_EOL;
    echo "Value_Inv_Draft: {$draft->Value_Inv_Draft}" . PHP_EOL;
}
