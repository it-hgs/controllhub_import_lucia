<?php

/**
 * Find Complete SO then Check Return
 * Strategi: Cari SO lengkap dulu, lalu cek apakah ada return
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=================================================\n";
echo "  FIND COMPLETE SO THEN CHECK RETURN  \n";
echo "=================================================\n\n";

// 1. Cari SO yang lengkap (Invoice → Dispatch → Picking → BKB)
echo "Step 1: Mencari SO dengan chain lengkap...\n";

$completeSOs = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invoice_h_import as inv')
    ->join('TGU_dispatch_h as dsp', 'inv.invoice_number', '=', 'dsp.Dpcth_SO')
    ->join('tgu_pickinglist_rack_h as pl', 'dsp.Dpcth_code_h', '=', 'pl.pl_dispaching_h')
    ->join('TGU_tr_inv_out_h as bkb', 'pl.pl_rack_code', '=', 'bkb.BKB_code')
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
    ])
    ->limit(50)
    ->get();

echo "Ditemukan " . $completeSOs->count() . " SO dengan chain lengkap\n\n";

$foundWithReturn = false;

// 2. Untuk setiap SO, cek apakah ada return
foreach ($completeSOs as $so) {
    // Cek return berdasarkan invoice_number di req_socode
    $return = DB::connection('sqlsrv_tgu')
        ->table('tgu_tr_invinreturvh_d')
        ->where('req_inv_h_code', 'LIKE', 'BTBRV%')
        ->where(function($query) use ($so) {
            $query->where('req_socode', '=', $so->invoice_number)
                  ->orWhere('req_socode', '=', $so->sales_order_number)
                  ->orWhere('req_socode', 'LIKE', "%{$so->BKB_code}%")
                  ->orWhere('req_socode', 'LIKE', "%{$so->inv_out_code}%");
        })
        ->select('req_inv_h_code', 'req_socode')
        ->first();
    
    if ($return) {
        echo "✅ FOUND SO WITH COMPLETE CHAIN + RETURN!\n";
        echo "=================================================\n\n";
        echo "SO Number:       {$so->sales_order_number}\n";
        echo "Invoice Number:  {$so->invoice_number}\n";
        echo "Invoice Code:    {$so->invimp_code}\n";
        echo "Dispatch Code:   {$so->dispatch_code}\n";
        echo "RQI Code:        " . ($so->rqi_code ?? 'N/A') . "\n";
        echo "Picking Code:    {$so->picking_code}\n";
        echo "BKB Code:        {$so->BKB_code}\n";
        echo "Inv Out Code:    {$so->inv_out_code}\n";
        echo "Return Code:     {$return->req_inv_h_code}\n";
        echo "Return req_socode: {$return->req_socode}\n";
        
        // Get product details
        echo "\n📦 DETAIL PRODUK:\n";
        $products = DB::connection('sqlsrv_tgu')
            ->table('tgu_tr_invoice_d_import as d')
            ->leftJoin('tgu_ms_product_Business as p', 'd.distributor_stock_keeping_unit', '=', 'p.SKU_Business')
            ->where('d.invimp_code', $so->invimp_code)
            ->select([
                'd.distributor_stock_keeping_unit as sku',
                'p.SKU_description as product_name',
                'd.unit_quantity as qty',
                'd.unit',
            ])
            ->limit(5)
            ->get();

        foreach ($products as $index => $product) {
            echo ($index + 1) . ". {$product->sku} - " . ($product->product_name ?? 'N/A') . "\n";
            echo "   Qty: {$product->qty} {$product->unit}\n";
        }
        
        echo "\n🔗 Test URL:\n";
        echo "http://127.0.0.1:8000/admin/so-tracking\n";
        echo "Input: {$so->sales_order_number}\n";
        echo "=================================================\n";
        
        $foundWithReturn = true;
        break;
    }
}

if (!$foundWithReturn) {
    echo "⚠ Tidak ditemukan SO dengan Return di 50 sample.\n";
    echo "Tapi ada " . $completeSOs->count() . " SO dengan chain lengkap tanpa return.\n\n";
    
    if ($completeSOs->count() > 0) {
        $so = $completeSOs->first();
        echo "Gunakan SO ini untuk testing (tanpa return):\n";
        echo "=================================================\n\n";
        echo "SO Number:       {$so->sales_order_number}\n";
        echo "Invoice Number:  {$so->invoice_number}\n";
        echo "Dispatch Code:   {$so->dispatch_code}\n";
        echo "RQI Code:        " . ($so->rqi_code ?? 'N/A') . "\n";
        echo "Picking Code:    {$so->picking_code}\n";
        echo "BKB Code:        {$so->BKB_code}\n";
        echo "\n🔗 Test URL:\n";
        echo "http://127.0.0.1:8000/admin/so-tracking\n";
        echo "Input: {$so->sales_order_number}\n";
        echo "=================================================\n";
    }
}
