<?php
/**
 * Debug script untuk cek stok SKU di area tertentu
 * Jalankan di Laravel Tinker: include('debug_stock.php');
 * 
 * Atau copy-paste langsung ke Tinker
 */

$sku = '612043';
$areaCode = 'TGU0008';
$areaRackMapping = config('warehouse.area_rack_prefix', []);
$rackPrefixes = $areaRackMapping[$areaCode] ?? [];

echo "=== DEBUG STOCK CHECK ===\n";
echo "SKU: {$sku}\n";
echo "Area: {$areaCode}\n";
echo "Rack Prefixes: " . json_encode($rackPrefixes) . "\n\n";

if (empty($rackPrefixes)) {
    echo "ERROR: No rack mapping found for area {$areaCode}\n";
    return;
}

// Build rack condition
$rackConditions = collect($rackPrefixes)
    ->map(fn($prefix) => "rack.ms_rack_code LIKE '" . str_replace("'", "''", $prefix) . "%'")
    ->implode(' OR ');

echo "Rack Conditions: {$rackConditions}\n\n";

// Query untuk Heinz
$sqlHeinz = "
    SELECT 
        sub.ms_product_business_order_code as sku,
        SUM(sub.Stock_akhir) as total_stock,
        sub.unit_bisnis
    FROM (
        SELECT
            rack.ms_product_business_code,
            rack.ms_product_business_order_code,
            rack.ms_rack_code,
            rack.Stock_akhir,
            rack.unit_bisnis,
            ROW_NUMBER() OVER (
                PARTITION BY rack.ms_product_business_code, rack.ms_product_business_order_code, rack.ms_rack_code
                ORDER BY rack.rec_dateupdate DESC
            ) AS RN
        FROM TGU_tr_inv_main_mutasi_rack rack
        INNER JOIN tgu_ms_rack_internal ri 
            ON rack.ms_rack_code = ri.rack_internal_code
        WHERE rack.ms_rack_code != 'Transit'
          AND ({$rackConditions})
          AND rack.ms_product_business_order_code = '{$sku}'
          AND rack.rec_areacode = '{$areaCode}'
          AND rack.unit_bisnis = 'Heinz'
          AND ri.rack_active != 0
          AND ri.rack_branch = '{$areaCode}'
    ) sub
    WHERE sub.RN = 1 AND sub.Stock_akhir > 0
    GROUP BY sub.ms_product_business_order_code, sub.unit_bisnis
";

echo "=== HEINZ STOCK ===\n";
try {
    $resultHeinz = DB::connection('sqlsrv_tgu')->select($sqlHeinz);
    if (empty($resultHeinz)) {
        echo "No stock found for Heinz\n";
    } else {
        foreach ($resultHeinz as $row) {
            echo "SKU: {$row->sku}, Stock: {$row->total_stock}, Unit: {$row->unit_bisnis}\n";
        }
    }
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

// Query untuk Heinz Project
$sqlHeinzProject = str_replace("unit_bisnis = 'Heinz'", "unit_bisnis = 'Heinz Project'", $sqlHeinz);

echo "\n=== HEINZ PROJECT STOCK ===\n";
try {
    $resultHP = DB::connection('sqlsrv_tgu')->select($sqlHeinzProject);
    if (empty($resultHP)) {
        echo "No stock found for Heinz Project\n";
    } else {
        foreach ($resultHP as $row) {
            echo "SKU: {$row->sku}, Stock: {$row->total_stock}, Unit: {$row->unit_bisnis}\n";
        }
    }
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

// Check all unit_bisnis for this SKU in this area
echo "\n=== ALL UNIT BISNIS FOR THIS SKU ===\n";
$sqlAll = "
    SELECT DISTINCT rack.unit_bisnis, SUM(rack.Stock_akhir) as total
    FROM TGU_tr_inv_main_mutasi_rack rack
    WHERE rack.ms_product_business_order_code = '{$sku}'
      AND rack.rec_areacode = '{$areaCode}'
      AND rack.Stock_akhir > 0
    GROUP BY rack.unit_bisnis
";
try {
    $resultAll = DB::connection('sqlsrv_tgu')->select($sqlAll);
    if (empty($resultAll)) {
        echo "No stock found for any unit bisnis\n";
    } else {
        foreach ($resultAll as $row) {
            echo "Unit Bisnis: '{$row->unit_bisnis}', Total Stock: {$row->total}\n";
        }
    }
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
