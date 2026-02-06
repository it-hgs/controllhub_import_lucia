<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\SoHead;
use App\Models\SqlServer\Retailer;
use Illuminate\Support\Facades\DB;

echo "=== TEST PAYMENT METHOD (Format 0/1) ===\n\n";

// 1. Cek retailer MYP-3
$retailer = Retailer::where('code', 'MYP-3')->first();
if ($retailer) {
    echo "1. Retailer MYP-3:\n";
    echo "   - sales_attribute: {$retailer->sales_attribute}\n";
    echo "   - store_type: {$retailer->store_type}\n";
    
    // Convert to 0/1 format
    $paymentMethod = ($retailer->store_type === 'Credit') ? '1' : '0';
    echo "   - payment_method (0/1): {$paymentMethod}\n";
}

// 2. Reset SO untuk test ulang
$so = SoHead::where('retailer_code', 'MYP-3')->first();
if ($so) {
    echo "\n2. Reset SO {$so->so_number} payment_method ke NULL...\n";
    $so->payment_method = null;
    $so->save();
    
    // Refresh
    $so->refresh();
    echo "   - payment_method: " . ($so->payment_method ?? 'NULL') . "\n";
    
    // 3. Simulate validasi stock logic
    echo "\n3. Simulating validasi stock update...\n";
    
    $retailerCode = trim($so->retailer_code);
    $retailerData = DB::connection('sqlsrv_tgu')
        ->table('tgu_ms_retailer')
        ->where('code', $retailerCode)
        ->select('code', 'sales_attribute')
        ->first();
    
    if ($retailerData) {
        $attr = strtolower(trim((string) $retailerData->sales_attribute));
        
        // Cash types -> '0'
        if (in_array($attr, ['cash', 'tunai', '0', 'cash/ transfer', 'cash/transfer'])) {
            $paymentMethod = '0';
        }
        // Credit types -> '1'
        elseif (in_array($attr, ['credit', 'kredit', 'tempo']) || (is_numeric($attr) && (int)$attr > 0)) {
            $paymentMethod = '1';
        } else {
            $paymentMethod = '0'; // Default
        }
        
        echo "   - sales_attribute: {$retailerData->sales_attribute}\n";
        echo "   - Determined payment_method: {$paymentMethod}\n";
        
        // Update
        $so->payment_method = $paymentMethod;
        $so->save();
        $so->refresh();
        
        echo "\n4. After update:\n";
        echo "   - payment_method in DB: " . ($so->payment_method ?? 'NULL') . "\n";
        echo "   - Display: " . ($so->payment_method === '0' ? 'Cash' : ($so->payment_method === '1' ? 'Credit' : '-')) . "\n";
    } else {
        echo "   - Retailer NOT found\n";
    }
}

echo "\n=== DONE ===\n";
