<?php

/**
 * Trace Return BTBRV-2021-0357 to SO
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$returnCode = 'BTBRV-2021-0357';

echo "=================================================\n";
echo "  TRACE RETURN TO SO: {$returnCode}  \n";
echo "=================================================\n\n";

// 1. Get return data
echo "Step 1: Cek data return...\n";
$returns = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invinreturvh_d')
    ->where('req_inv_h_code', '=', $returnCode)
    ->select('req_inv_h_code', 'req_socode', 'req_productcode', 'req_qty_retur_pcs', 'req_qtyreturtotal_cnvrtpcs')
    ->get();

if ($returns->isEmpty()) {
    echo "❌ Return tidak ditemukan!\n";
    exit(1);
}

echo "✓ Ditemukan " . $returns->count() . " item return\n";
echo "req_socode: {$returns->first()->req_socode}\n\n";

$reqSocode = $returns->first()->req_socode;

// 2. Cari BKB dari inv_out_code
echo "Step 2: Cari BKB dari inv_out_code = {$reqSocode}...\n";
$bkb = DB::connection('sqlsrv_tgu')
    ->table('TGU_tr_inv_out_h')
    ->where('inv_out_code', '=', $reqSocode)
    ->select('BKB_code', 'inv_out_code')
    ->first();

if (!$bkb) {
    echo "❌ BKB tidak ditemukan!\n";
    exit(1);
}

echo "✓ BKB: {$bkb->BKB_code}\n\n";

// 3. Cari picking
echo "Step 3: Cari picking dari BKB...\n";
$picking = DB::connection('sqlsrv_tgu')
    ->table('tgu_pickinglist_rack_h')
    ->where('pl_rack_code', '=', $bkb->BKB_code)
    ->select('pl_rack_code', 'pl_dispaching_h', 'pl_request')
    ->first();

$dispatch = null;
$invoice = null;

if (!$picking) {
    echo "⚠ Picking tidak ditemukan. Coba jalur alternatif...\n\n";
    
    // Alternatif: Cari invoice langsung dari inv_out_code atau BKB_code
    echo "Step 3b: Cari dispatch dari inv_out_code pattern...\n";
    
    // Coba ekstrak dari req_socode (format: TGU0004-BL-INVO-202102-0123)
    // Dispatch biasanya format: TGU0004-BL-INVO-202102-xxxx
    $dispatchPattern = substr($reqSocode, 0, strrpos($reqSocode, '-'));
    
    echo "  Searching dispatch with pattern: {$dispatchPattern}%\n";
    
    $dispatch = DB::connection('sqlsrv_tgu')
        ->table('TGU_dispatch_h')
        ->where('Dpcth_code_h', 'LIKE', $dispatchPattern . '%')
        ->select('Dpcth_code_h', 'Dpcth_SO')
        ->first();
    
    if ($dispatch) {
        echo "✓ Dispatch: {$dispatch->Dpcth_code_h}\n";
        echo "  Invoice ref: {$dispatch->Dpcth_SO}\n\n";
        
        // 5. Cari invoice & SO
        echo "Step 4: Cari invoice & SO...\n";
        $invoice = DB::connection('sqlsrv_tgu')
            ->table('tgu_tr_invoice_h_import')
            ->where('invoice_number', '=', $dispatch->Dpcth_SO)
            ->select('sales_order_number', 'invoice_number', 'invimp_code')
            ->first();
    }
    
    if (!$invoice) {
        echo "Coba cari invoice dari area code pattern...\n";
        // Ekstrak area code dari req_socode
        if (preg_match('/^([A-Z0-9\-]+)-INVO/', $reqSocode, $matches)) {
            $areaCode = $matches[1];
            echo "  Area code: {$areaCode}\n";
            
            // Cari invoice dengan area code yang sama di bulan yang sama
            $invoice = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_h_import')
                ->where('rec_areacode', '=', $areaCode)
                ->whereRaw("FORMAT(invoice_date, 'yyyyMM') = ?", ['202102'])
                ->select('sales_order_number', 'invoice_number', 'invimp_code', 'rec_areacode')
                ->first();
        }
    }
} else {
    echo "✓ Picking: {$picking->pl_rack_code}\n";
    echo "  Dispatch ref: {$picking->pl_dispaching_h}\n\n";

    // 4. Cari dispatch
    echo "Step 4: Cari dispatch...\n";
    $dispatch = DB::connection('sqlsrv_tgu')
        ->table('TGU_dispatch_h')
        ->where('Dpcth_code_h', '=', $picking->pl_dispaching_h)
        ->select('Dpcth_code_h', 'Dpcth_SO')
        ->first();

    if (!$dispatch) {
        echo "❌ Dispatch tidak ditemukan!\n";
        exit(1);
    }

    echo "✓ Dispatch: {$dispatch->Dpcth_code_h}\n";
    echo "  Invoice ref: {$dispatch->Dpcth_SO}\n\n";

    // 5. Cari invoice & SO
    echo "Step 5: Cari invoice & SO...\n";
    $invoice = DB::connection('sqlsrv_tgu')
        ->table('tgu_tr_invoice_h_import')
        ->where('invoice_number', '=', $dispatch->Dpcth_SO)
        ->select('sales_order_number', 'invoice_number', 'invimp_code')
        ->first();
}

if (!$invoice) {
    echo "❌ Invoice tidak ditemukan!\n";
    exit(1);
}

echo "✓ Invoice: {$invoice->invoice_number}\n";
echo "✓ SO: {$invoice->sales_order_number}\n\n";

// 6. Summary
echo "=================================================\n";
echo "✅ COMPLETE CHAIN FOUND!\n";
echo "=================================================\n\n";
echo "Return Code:     {$returnCode}\n";
echo "BKB Code:        {$bkb->BKB_code}\n";
echo "Inv Out Code:    {$bkb->inv_out_code}\n";
if ($picking) {
    echo "Picking Code:    {$picking->pl_rack_code}\n";
    echo "RQI:             " . ($picking->pl_request ?? 'N/A') . "\n";
}
if ($dispatch) {
    echo "Dispatch Code:   {$dispatch->Dpcth_code_h}\n";
}
echo "Invoice Number:  {$invoice->invoice_number}\n";
echo "SO Number:       {$invoice->sales_order_number}\n";
echo "\n📋 Return Items:\n";
foreach ($returns as $index => $ret) {
    echo ($index + 1) . ". SKU: {$ret->req_productcode}\n";
    echo "   Qty Return PCS: {$ret->req_qty_retur_pcs}\n";
    echo "   Qty Return Total: {$ret->req_qtyreturtotal_cnvrtpcs}\n";
}

echo "\n🔗 Test URL:\n";
echo "http://127.0.0.1:8000/admin/so-tracking\n";
echo "Input: {$invoice->sales_order_number}\n";
echo "=================================================\n";
