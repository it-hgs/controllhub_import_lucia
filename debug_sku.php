<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== Check is_business_name_valid for C90247 ===\n\n";

$records = \App\Models\SoHead::where('retailer_code', 'C90247')
    ->select('id', 'retailer_code', 'business_name', 'is_retailer_valid', 'is_business_name_valid')
    ->take(5)
    ->get();

foreach ($records as $r) {
    $bnValid = $r->is_business_name_valid === null ? 'null' : ($r->is_business_name_valid ? 'true' : 'false');
    echo "ID: {$r->id}, Retailer: {$r->retailer_code}, Name: {$r->business_name}\n";
    echo "   is_business_name_valid: {$bnValid}\n\n";
}

echo "Done!\n";
