<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

$invoiceNumber = 'IN/STR/20/203488';

echo "=== Checking SQL Server Data ===" . PHP_EOL;
echo "Database: " . config('database.connections.sqlsrv_tgu.database') . PHP_EOL;
echo "Host: " . config('database.connections.sqlsrv_tgu.host') . PHP_EOL;
echo PHP_EOL;

try {
    // Check h_import
    echo "=== tgu_tr_invoice_h_import ===" . PHP_EOL;
    $header = DB::connection('sqlsrv_tgu')
        ->table('tgu_tr_invoice_h_import')
        ->where('invoice_number', $invoiceNumber)
        ->first();
    
    if ($header) {
        echo "Found: Invoice {$header->invoice_number}" . PHP_EOL;
        echo "  invimp_code: {$header->invimp_code}" . PHP_EOL;
        echo "  net_value: {$header->net_value}" . PHP_EOL;
        echo "  rec_areacode: {$header->rec_areacode}" . PHP_EOL;
    } else {
        echo "NOT FOUND in h_import" . PHP_EOL;
    }

    // Check d_import
    echo PHP_EOL . "=== tgu_tr_invoice_d_import ===" . PHP_EOL;
    $details = DB::connection('sqlsrv_tgu')
        ->table('tgu_tr_invoice_d_import')
        ->where('invoice_number', $invoiceNumber)
        ->get();
    
    echo "Found: " . $details->count() . " details" . PHP_EOL;
    foreach ($details as $d) {
        echo "  Line {$d->line_number}: SKU {$d->distributor_stock_keeping_unit} | Qty: {$d->unit_quantity}" . PHP_EOL;
    }

    // Check draft_main
    echo PHP_EOL . "=== tr_inv_draft_main ===" . PHP_EOL;
    $draft = DB::connection('sqlsrv_tgu')
        ->table('tr_inv_draft_main')
        ->where('invoice_number', $invoiceNumber)
        ->first();
    
    if ($draft) {
        echo "Found: {$draft->Tr_Inv_draft_main_Code}" . PHP_EOL;
        echo "  Value: {$draft->Value_Inv_Draft}" . PHP_EOL;
    } else {
        echo "NOT FOUND in draft_main" . PHP_EOL;
    }

} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . PHP_EOL;
}
