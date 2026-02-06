<?php

/**
 * Search Complete SO Tracking
 * Mencari SO yang lengkap dari DPC Close (Return) sampai awal
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=================================================\n";
echo "  SEARCH COMPLETE SO TRACKING (FROM DPC CLOSE)  \n";
echo "=================================================\n\n";

// 1. Cari dari DPC Close (Return) dulu
echo "Step 1: Mencari data Return (DPC Close)...\n";
$returns = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invinreturvh_d as ret')
    ->where('ret.req_inv_h_code', 'LIKE', 'BTBRV%')
    ->select([
        'ret.req_inv_h_code',
        'ret.req_socode',
    ])
    ->distinct()
    ->limit(10)
    ->get();

echo "Ditemukan " . $returns->count() . " return codes\n\n";

if ($returns->isEmpty()) {
    echo "❌ Tidak ada data return. Coba cari dari BKB...\n\n";
    
    // Alternative: Cari dari BKB
    echo "Step 2: Mencari dari BKB yang ada Picking...\n";
    $completeSO = DB::connection('sqlsrv_tgu')
        ->table('TGU_tr_inv_out_h as bkb')
        ->join('tgu_pickinglist_rack_h as pl', 'bkb.BKB_code', '=', 'pl.pl_rack_code')
        ->join('TGU_dispatch_h as dsp', 'pl.pl_dispaching_h', '=', 'dsp.Dpcth_code_h')
        ->join('tgu_tr_invoice_h_import as inv', 'dsp.Dpcth_SO', '=', 'inv.invoice_number')
        ->whereNotNull('inv.sales_order_number')
        ->whereNotNull('pl.pl_request')
        ->select([
            'inv.sales_order_number',
            'inv.invoice_number',
            'inv.invimp_code',
            'dsp.Dpcth_code_h as dispatch_code',
            'pl.pl_request as rqi_code',
            'pl.pl_rack_code as picking_code',
            'bkb.BKB_code',
            'bkb.inv_out_code',
            DB::raw('COUNT(*) as total_chain')
        ])
        ->groupBy([
            'inv.sales_order_number',
            'inv.invoice_number', 
            'inv.invimp_code',
            'dsp.Dpcth_code_h',
            'pl.pl_request',
            'pl.pl_rack_code',
            'bkb.BKB_code',
            'bkb.inv_out_code'
        ])
        ->first();
        
} else {
    // Trace dari Return ke BKB
    echo "Step 2: Trace balik dari Return ke BKB...\n";
    
    echo "\nSample Return Codes:\n";
    foreach ($returns->take(5) as $ret) {
        echo "  - {$ret->req_inv_h_code} (req_socode: {$ret->req_socode})\n";
    }
    echo "\n";
    
    $completeSO = null;
    
    // Loop semua return untuk cari yang punya chain lengkap
    foreach ($returns as $return) {
        // Coba cari BKB berdasarkan req_socode atau dari pattern req_inv_h_code
        $bkbCode = $return->req_socode;
        
        if (empty($bkbCode)) {
            // Extract dari req_inv_h_code jika req_socode kosong
            // Format bisa: BTBRV-XXXX atau BTBRV/XXXX atau BTBRV_XXXX
            if (preg_match('/BTBRV[-\/\_]?(.+)/', $return->req_inv_h_code, $matches)) {
                $bkbCode = $matches[1];
            }
        }
        
        if (empty($bkbCode)) {
            continue;
        }
        
        echo "  Checking return: {$return->req_inv_h_code}\n";
        echo "  Extracted BKB code: {$bkbCode}\n";
        
        // Cari complete chain dari BKB ini
        $completeSO = DB::connection('sqlsrv_tgu')
            ->table('TGU_tr_inv_out_h as bkb')
            ->join('tgu_pickinglist_rack_h as pl', 'bkb.BKB_code', '=', 'pl.pl_rack_code')
            ->join('TGU_dispatch_h as dsp', 'pl.pl_dispaching_h', '=', 'dsp.Dpcth_code_h')
            ->join('tgu_tr_invoice_h_import as inv', 'dsp.Dpcth_SO', '=', 'inv.invoice_number')
            ->where(function($query) use ($bkbCode) {
                $query->where('bkb.BKB_code', '=', $bkbCode)
                      ->orWhere('bkb.inv_out_code', '=', $bkbCode)
                      ->orWhere('bkb.BKB_code', 'LIKE', "%{$bkbCode}%");
            })
            ->whereNotNull('inv.sales_order_number')
            ->select([
                'inv.sales_order_number',
                'inv.invoice_number',
                'inv.invimp_code',
                'dsp.Dpcth_code_h as dispatch_code',
                'pl.pl_request as rqi_code',
                'pl.pl_rack_code as picking_code',
                'bkb.BKB_code',
                'bkb.inv_out_code',
                DB::raw("'" . $return->req_inv_h_code . "' as return_code"),
            ])
            ->first();
        
        if ($completeSO) {
            echo "  ✓ Found complete chain with Return!\n\n";
            break;
        } else {
            echo "  ✗ BKB tidak ditemukan atau chain tidak lengkap\n\n";
        }
    }
}

if (!$completeSO) {
    echo "\n❌ TIDAK DITEMUKAN SO YANG LENGKAP!\n";
    echo "Coba cari data yang ada di setiap tabel:\n\n";
    
    $invCount = DB::connection('sqlsrv_tgu')->table('tgu_tr_invoice_h_import')->count();
    $dspCount = DB::connection('sqlsrv_tgu')->table('TGU_dispatch_h')->count();
    $plCount = DB::connection('sqlsrv_tgu')->table('tgu_pickinglist_rack_h')->count();
    $bkbCount = DB::connection('sqlsrv_tgu')->table('TGU_tr_inv_out_h')->count();
    $retCount = DB::connection('sqlsrv_tgu')->table('tgu_tr_invinreturvh_d')->count();
    
    echo "📊 Total data per tabel:\n";
    echo "  - Invoice H Import: " . number_format($invCount) . "\n";
    echo "  - Dispatch H: " . number_format($dspCount) . "\n";
    echo "  - Picking List: " . number_format($plCount) . "\n";
    echo "  - BKB (Inv Out): " . number_format($bkbCount) . "\n";
    echo "  - Return (Inv Return): " . number_format($retCount) . "\n";
    
    exit(1);
}

// Display hasil
echo "\n✅ DITEMUKAN SO LENGKAP!\n";
echo "=================================================\n\n";

echo "📋 DETAIL TRACKING:\n";
echo "──────────────────────────────────────────────\n";
echo "SO Number        : " . $completeSO->sales_order_number . "\n";
echo "Invoice Number   : " . $completeSO->invoice_number . "\n";
echo "Invoice Code     : " . $completeSO->invimp_code . "\n";
echo "Dispatch Code    : " . $completeSO->dispatch_code . "\n";
echo "RQI Code         : " . ($completeSO->rqi_code ?? 'N/A') . "\n";
echo "Picking Code     : " . $completeSO->picking_code . "\n";
echo "BKB Code         : " . $completeSO->BKB_code . "\n";
echo "Inv Out Code     : " . $completeSO->inv_out_code . "\n";
if (isset($completeSO->return_code)) {
    echo "Return Code      : " . ($completeSO->return_code ?? 'N/A') . "\n";
}
echo "──────────────────────────────────────────────\n\n";

// Get product details
echo "📦 DETAIL PRODUK:\n";
$products = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invoice_d_import as d')
    ->leftJoin('tgu_ms_product_Business as p', 'd.distributor_stock_keeping_unit', '=', 'p.SKU_Business')
    ->where('d.invimp_code', $completeSO->invimp_code)
    ->select([
        'd.distributor_stock_keeping_unit as sku',
        'p.SKU_description as product_name',
        'd.unit_quantity as qty',
        'd.unit',
    ])
    ->get();

foreach ($products as $index => $product) {
    echo ($index + 1) . ". {$product->sku} - " . ($product->product_name ?? 'N/A') . "\n";
    echo "   Qty: {$product->qty} {$product->unit}\n";
}

echo "\n=================================================\n";
echo "🔗 URL untuk testing:\n";
echo "http://127.0.0.1:8000/admin/so-tracking\n";
echo "Input SO: " . $completeSO->sales_order_number . "\n";
echo "=================================================\n";
