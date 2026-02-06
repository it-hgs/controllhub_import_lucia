<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== SQL Server Table Columns ===" . PHP_EOL;

try {
    // Get columns from tgu_tr_invoice_h_import
    echo PHP_EOL . "=== tgu_tr_invoice_h_import ===" . PHP_EOL;
    $columns = DB::connection('sqlsrv_tgu')
        ->select("SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE 
                  FROM INFORMATION_SCHEMA.COLUMNS 
                  WHERE TABLE_NAME = 'tgu_tr_invoice_h_import' 
                  ORDER BY ORDINAL_POSITION");
    
    foreach ($columns as $col) {
        echo "  {$col->COLUMN_NAME} ({$col->DATA_TYPE})" . PHP_EOL;
    }

    // Get columns from tgu_tr_invoice_d_import
    echo PHP_EOL . "=== tgu_tr_invoice_d_import ===" . PHP_EOL;
    $columns = DB::connection('sqlsrv_tgu')
        ->select("SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE 
                  FROM INFORMATION_SCHEMA.COLUMNS 
                  WHERE TABLE_NAME = 'tgu_tr_invoice_d_import' 
                  ORDER BY ORDINAL_POSITION");
    
    foreach ($columns as $col) {
        echo "  {$col->COLUMN_NAME} ({$col->DATA_TYPE})" . PHP_EOL;
    }

    // Get columns from tr_inv_draft_main
    echo PHP_EOL . "=== tr_inv_draft_main ===" . PHP_EOL;
    $columns = DB::connection('sqlsrv_tgu')
        ->select("SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE 
                  FROM INFORMATION_SCHEMA.COLUMNS 
                  WHERE TABLE_NAME = 'tr_inv_draft_main' 
                  ORDER BY ORDINAL_POSITION");
    
    foreach ($columns as $col) {
        echo "  {$col->COLUMN_NAME} ({$col->DATA_TYPE})" . PHP_EOL;
    }

} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . PHP_EOL;
}
