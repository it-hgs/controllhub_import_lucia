<?php

/**
 * Find Return to SO Connection
 * Mencari hubungan Return dengan SO/Invoice/Dispatch
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=================================================\n";
echo "  FIND RETURN TO SO CONNECTION  \n";
echo "=================================================\n\n";

// Ambil sample return dengan req_socode (cari yang lebih baru)
$returns = DB::connection('sqlsrv_tgu')
    ->table('tgu_tr_invinreturvh_d')
    ->where('req_inv_h_code', 'LIKE', 'BTBRV%')
    ->whereNotNull('req_socode')
    ->where('req_socode', '!=', '')
    ->select('req_inv_h_code', 'req_socode', 'rec_areacode')
    ->distinct()
    ->orderBy('req_inv_h_code', 'desc')
    ->limit(20)
    ->get();

echo "Total return codes: " . $returns->count() . "\n\n";

foreach ($returns as $return) {
    echo "──────────────────────────────────────────────\n";
    echo "Return Code: {$return->req_inv_h_code}\n";
    echo "req_socode:  {$return->req_socode}\n";
    echo "Area:        {$return->rec_areacode}\n\n";
    
    // Cek apakah req_socode ada di invoice_number
    $invoice = DB::connection('sqlsrv_tgu')
        ->table('tgu_tr_invoice_h_import')
        ->where('invoice_number', '=', $return->req_socode)
        ->orWhere('invoice_number', 'LIKE', "%{$return->req_socode}%")
        ->select('sales_order_number', 'invoice_number', 'invimp_code')
        ->first();
    
    if ($invoice) {
        echo "✓ FOUND Invoice!\n";
        echo "  SO Number: {$invoice->sales_order_number}\n";
        echo "  Invoice:   {$invoice->invoice_number}\n";
        echo "  Code:      {$invoice->invimp_code}\n\n";
        
        // Cek dispatch
        $dispatch = DB::connection('sqlsrv_tgu')
            ->table('TGU_dispatch_h')
            ->where('Dpcth_SO', '=', $invoice->invoice_number)
            ->select('Dpcth_code_h')
            ->first();
        
        if ($dispatch) {
            echo "  ✓ Has Dispatch: {$dispatch->Dpcth_code_h}\n";
            
            // Cek picking
            $picking = DB::connection('sqlsrv_tgu')
                ->table('tgu_pickinglist_rack_h')
                ->where('pl_dispaching_h', '=', $dispatch->Dpcth_code_h)
                ->select('pl_rack_code', 'pl_request')
                ->first();
            
            if ($picking) {
                echo "  ✓ Has Picking: {$picking->pl_rack_code}\n";
                echo "    RQI: " . ($picking->pl_request ?? 'N/A') . "\n";
                
                // Cek BKB
                $bkb = DB::connection('sqlsrv_tgu')
                    ->table('TGU_tr_inv_out_h')
                    ->where('BKB_code', '=', $picking->pl_rack_code)
                    ->select('BKB_code', 'inv_out_code')
                    ->first();
                
                if ($bkb) {
                    echo "  ✓ Has BKB: {$bkb->BKB_code} (inv_out: {$bkb->inv_out_code})\n";
                    echo "\n  🎉 COMPLETE CHAIN FOUND!\n";
                    
                    // Save result
                    echo "\n=================================================\n";
                    echo "✅ SO LENGKAP DENGAN RETURN DITEMUKAN!\n";
                    echo "=================================================\n\n";
                    echo "SO Number:       {$invoice->sales_order_number}\n";
                    echo "Invoice Number:  {$invoice->invoice_number}\n";
                    echo "Dispatch Code:   {$dispatch->Dpcth_code_h}\n";
                    echo "RQI Code:        " . ($picking->pl_request ?? 'N/A') . "\n";
                    echo "Picking Code:    {$picking->pl_rack_code}\n";
                    echo "BKB Code:        {$bkb->BKB_code}\n";
                    echo "Return Code:     {$return->req_inv_h_code}\n";
                    echo "\n🔗 Test URL:\n";
                    echo "http://127.0.0.1:8000/admin/so-tracking\n";
                    echo "Input: {$invoice->sales_order_number}\n";
                    echo "=================================================\n";
                    
                    exit(0);
                } else {
                    echo "  ✗ No BKB\n";
                }
            } else {
                echo "  ✗ No Picking\n";
            }
        } else {
            echo "  ✗ No Dispatch\n";
        }
    } else {
        echo "✗ Invoice tidak ditemukan\n";
    }
    
    echo "\n";
}

echo "\n❌ Tidak ditemukan SO dengan complete chain + return\n";
