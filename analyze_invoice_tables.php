<?php

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$conn = DB::connection('sqlsrv_tgu');

$tables = [
    'tgu_tr_invoice_h_import',
    'tgu_tr_invoice_h',
    'tgu_tr_invoice_d_import',
    'tgu_tr_invoice_d'
];

foreach ($tables as $table) {
    echo "\n=== {$table} ===\n";
    echo str_repeat('=', 80) . "\n";
    
    $cols = $conn->select("
        SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE 
        FROM INFORMATION_SCHEMA.COLUMNS 
        WHERE TABLE_NAME = '{$table}' 
        ORDER BY ORDINAL_POSITION
    ");
    
    foreach ($cols as $col) {
        $length = $col->CHARACTER_MAXIMUM_LENGTH ?? 'N/A';
        $nullable = $col->IS_NULLABLE === 'YES' ? 'NULL' : 'NOT NULL';
        echo sprintf("%-40s %-15s %-10s %s\n", 
            $col->COLUMN_NAME, 
            $col->DATA_TYPE, 
            $length,
            $nullable
        );
    }
    
    echo "\nTotal columns: " . count($cols) . "\n";
}

// Get record counts
echo "\n\n=== RECORD COUNTS ===\n";
echo str_repeat('=', 80) . "\n";
foreach ($tables as $table) {
    try {
        $count = $conn->selectOne("SELECT COUNT(*) as cnt FROM {$table}");
        echo sprintf("%-40s %s records\n", $table, number_format($count->cnt));
    } catch (Exception $e) {
        echo sprintf("%-40s ERROR: %s\n", $table, $e->getMessage());
    }
}

echo "\n\nDone!\n";
