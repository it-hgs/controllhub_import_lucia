<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Models\SqlServer\MsCabang;

echo "=======================================================\n";
echo "   VISUAL MAPPING: DOME → RCM IMPORT TABLES\n";
echo "=======================================================\n\n";

// Get sample invoice data
$invoiceHeader = DB::table('so_invoice_h')
    ->select('*')
    ->whereNotNull('invoice_number')
    ->orderBy('id', 'desc')
    ->first();

if (!$invoiceHeader) {
    echo "❌ No invoice data found in so_invoice_h\n";
    exit;
}

$invoiceDetails = DB::table('so_invoice_d')
    ->where('order_code_h', $invoiceHeader->order_code_h)
    ->limit(3)
    ->get();

echo "📦 SOURCE DATA FROM DOME (MySQL)\n";
echo "=======================================================\n\n";

// Display header
echo "🔷 INVOICE HEADER (so_invoice_h):\n";
echo str_repeat("-", 70) . "\n";
foreach ($invoiceHeader as $key => $value) {
    $displayValue = $value;
    if (is_string($value) && strlen($value) > 50) {
        $displayValue = substr($value, 0, 47) . "...";
    }
    echo str_pad($key, 30) . " : " . ($displayValue ?? 'NULL') . "\n";
}

echo "\n🔷 INVOICE DETAILS (so_invoice_d) - Sample " . $invoiceDetails->count() . " lines:\n";
echo str_repeat("-", 70) . "\n";
foreach ($invoiceDetails as $idx => $detail) {
    echo "\n   Line #" . ($idx + 1) . ":\n";
    foreach ($detail as $key => $value) {
        $displayValue = $value;
        if (is_string($value) && strlen($value) > 40) {
            $displayValue = substr($value, 0, 37) . "...";
        }
        echo "   " . str_pad($key, 28) . " : " . ($displayValue ?? 'NULL') . "\n";
    }
}

// Lookup cabang
echo "\n\n📍 LOOKUP ms_cabang FOR rec_comcode:\n";
echo str_repeat("=", 70) . "\n";
$cabang = null;
try {
    $cabang = MsCabang::where('cab_code', $invoiceHeader->rec_areacode)->first();
    if ($cabang) {
        echo "✅ Found: cab_code '{$invoiceHeader->rec_areacode}' → cab_desc '{$cabang->cab_desc}'\n";
    } else {
        echo "⚠️  Not found: cab_code '{$invoiceHeader->rec_areacode}'\n";
    }
} catch (\Exception $e) {
    echo "❌ Error: {$e->getMessage()}\n";
}

// Map to RCM format
echo "\n\n🎯 MAPPED DATA FOR RCM (SQL Server)\n";
echo "=======================================================\n\n";

echo "🔶 HEADER → tgu_tr_invoice_h_import:\n";
echo str_repeat("-", 70) . "\n";

$rcmHeader = [
    'rec_comcode' => $cabang ? $cabang->cab_desc : 'NOT_FOUND',
    'rec_areacode' => $invoiceHeader->rec_areacode,
    'rec_usercreated' => 'DOME_SYSTEM',
    'rec_userupdate' => 'DOME_SYSTEM',
    'rec_datecreated' => date('Y-m-d H:i:s'),
    'rec_dateupdate' => date('Y-m-d H:i:s'),
    'rec_status' => '1',
    'type' => 'DOME_INVOICE',
    'invimp_code' => $invoiceHeader->order_code_h,
    'invoice_number' => $invoiceHeader->invoice_number,
    'sales_order_number' => $invoiceHeader->order_code_h,
    'retailer_code' => $invoiceHeader->retailer_code,
    'business_name' => substr($invoiceHeader->business_name ?? '', 0, 200),
    'header_order_date' => $invoiceHeader->so_date,
    'header_request_delivery_date' => $invoiceHeader->so_date,
    'net_value' => $invoiceHeader->total_amount,
    'gross_value' => $invoiceHeader->grand_total,
    'discount_value' => 0,
    'order_type' => $invoiceHeader->cat2,
];

foreach ($rcmHeader as $key => $value) {
    $type = gettype($value);
    echo str_pad($key, 35) . " : " . ($value ?? 'NULL') . " ($type)\n";
}

echo "\n🔶 DETAIL → tgu_tr_invoice_d_import:\n";
echo str_repeat("-", 70) . "\n";

foreach ($invoiceDetails as $idx => $detail) {
    echo "\n   Line #" . ($idx + 1) . " (line_number={$detail->line_number}):\n";
    echo "   " . str_repeat("-", 66) . "\n";
    
    $rcmDetail = [
        'rec_comcode' => $cabang ? $cabang->cab_desc : 'NOT_FOUND',
        'rec_areacode' => $invoiceHeader->rec_areacode,
        'type' => 'DOME_INVOICE',
        'invimp_code' => $detail->order_code_h,
        'invimp_no' => $detail->line_number,
        'invoice_number' => $invoiceHeader->invoice_number,
        'line_number' => $detail->line_number,
        'distributor_stock_keeping_unit' => substr($detail->sku, 0, 50),
        'unit_quantity' => (int) round($detail->quantity),
        'unit_price' => $detail->unit_price,
        'gross_value' => $detail->line_total,
        'net_value' => $detail->line_subtotal,
        'discount_percentage' => ($detail->discount / $detail->line_subtotal * 100) ?? 0,
        'last_updated_at' => date('Y-m-d H:i:s'),
    ];
    
    foreach ($rcmDetail as $key => $value) {
        $type = gettype($value);
        $displayValue = $value;
        if (is_string($value) && strlen($value) > 40) {
            $displayValue = substr($value, 0, 37) . "...";
        }
        echo "   " . str_pad($key, 38) . " : " . ($displayValue ?? 'NULL') . " ($type)\n";
    }
}

echo "\n\n📊 MAPPING SUMMARY:\n";
echo str_repeat("=", 70) . "\n";
echo "✅ Header Fields Mapped  : 19 fields\n";
echo "✅ Detail Fields Mapped  : 14 fields per line\n";
echo "✅ Total Detail Lines    : " . $invoiceDetails->count() . "\n";
echo "✅ rec_comcode Source    : ms_cabang.cab_desc ('{$invoiceHeader->rec_areacode}' → '" . ($cabang ? $cabang->cab_desc : 'NOT_FOUND') . "')\n";
echo "✅ rec_areacode          : " . $invoiceHeader->rec_areacode . "\n";

echo "\n\n💾 INSERT SQL PREVIEW:\n";
echo str_repeat("=", 70) . "\n\n";

echo "-- HEADER INSERT:\n";
echo "INSERT INTO tgu_tr_invoice_h_import (\n";
$headerKeys = array_keys($rcmHeader);
echo "    " . implode(",\n    ", $headerKeys) . "\n";
echo ") VALUES (\n";
$headerValues = array_map(function($v) {
    if (is_null($v)) return 'NULL';
    if (is_numeric($v)) return $v;
    return "'" . addslashes($v) . "'";
}, array_values($rcmHeader));
echo "    " . implode(",\n    ", $headerValues) . "\n";
echo ");\n\n";

echo "-- DETAIL INSERTS (sample 1 line):\n";
if ($invoiceDetails->count() > 0) {
    $firstDetail = $invoiceDetails->first();
    $rcmDetailSample = [
        'rec_comcode' => $cabang ? $cabang->cab_desc : 'NOT_FOUND',
        'rec_areacode' => $invoiceHeader->rec_areacode,
        'type' => 'DOME_INVOICE',
        'invimp_code' => $firstDetail->order_code_h,
        'invimp_no' => $firstDetail->line_number,
        'invoice_number' => $invoiceHeader->invoice_number,
        'line_number' => $firstDetail->line_number,
        'distributor_stock_keeping_unit' => substr($firstDetail->sku, 0, 50),
        'unit_quantity' => (int) round($firstDetail->quantity),
        'unit_price' => $firstDetail->unit_price,
        'gross_value' => $firstDetail->line_total,
        'net_value' => $firstDetail->line_subtotal,
        'discount_percentage' => ($firstDetail->discount / $firstDetail->line_subtotal * 100) ?? 0,
        'last_updated_at' => date('Y-m-d H:i:s'),
    ];
    
    echo "INSERT INTO tgu_tr_invoice_d_import (\n";
    $detailKeys = array_keys($rcmDetailSample);
    echo "    " . implode(",\n    ", $detailKeys) . "\n";
    echo ") VALUES (\n";
    $detailValues = array_map(function($v) {
        if (is_null($v)) return 'NULL';
        if (is_numeric($v)) return $v;
        return "'" . addslashes($v) . "'";
    }, array_values($rcmDetailSample));
    echo "    " . implode(",\n    ", $detailValues) . "\n";
    echo ");\n";
}

echo "\n✅ VISUALIZATION COMPLETE!\n\n";
