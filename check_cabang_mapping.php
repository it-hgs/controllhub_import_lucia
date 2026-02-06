<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== MS_CABANG MAPPING ===\n\n";

try {
    $cabangs = DB::connection('sqlsrv_tgu')
        ->table('ms_cabang')
        ->select('cab_code', 'cab_desc')
        ->take(20)
        ->get();

    echo "Total records: " . $cabangs->count() . "\n\n";
    echo str_pad("cab_code", 15) . " | cab_desc\n";
    echo str_repeat("-", 70) . "\n";

    foreach ($cabangs as $cabang) {
        echo str_pad($cabang->cab_code, 15) . " | " . $cabang->cab_desc . "\n";
    }

    echo "\n\n=== SPECIFIC AREA CODES ===\n\n";
    
    $areaCodes = ['TGU0008', 'TGU0011', 'TGU0001'];
    foreach ($areaCodes as $code) {
        $cabang = DB::connection('sqlsrv_tgu')
            ->table('ms_cabang')
            ->where('cab_code', $code)
            ->first();
        
        if ($cabang) {
            echo "$code => {$cabang->cab_desc}\n";
        } else {
            echo "$code => NOT FOUND\n";
        }
    }

} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
