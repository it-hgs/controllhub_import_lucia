<?php

use Illuminate\Support\Facades\App;
use App\Services\StagingExportService;

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== Testing Staging Export Service ===\n\n";

$service = new StagingExportService();

// Test get staging data
echo "1. Getting staging data (for sent status)...\n";
$stagings = $service->getStagingData(['status' => 'sent']);

echo "   Stagings found: {$stagings->count()}\n\n";

if ($stagings->count() > 0) {
    echo "2. Sample Header Data:\n";
    $staging = $stagings->first();
    echo "   - site_code: {$staging->site_code}\n";
    echo "   - sales_order_number: {$staging->sales_order_number}\n";
    echo "   - type: {$staging->type}\n";
    echo "   - auxiliary_number: {$staging->auxiliary_number}\n";
    echo "   - company_code: {$staging->company_code}\n";
    echo "   - retailer_code: {$staging->retailer_code}\n";
    echo "   - business_name: {$staging->business_name}\n";
    echo "   - invoice_discount: {$staging->invoice_discount}\n";
    echo "   - details count: {$staging->details->count()}\n";
    echo "\n";

    echo "3. Getting summary...\n";
    $summary = $service->getSummary($stagings);
    echo "   Total SO: {$summary['total_so']}\n";
    echo "   Total Items: {$summary['total_items']}\n";
    echo "   Total Value: " . number_format($summary['total_value'], 2) . "\n\n";
}

// Test CSV generation
echo "4. Testing CSV Generation (Header)...\n";
try {
    $headerCsv = $service->generateHeaderCsv($stagings->take(3));
    $lines = explode("\n", $headerCsv);
    echo "   CSV Header Line:\n";
    echo "   " . $lines[0] . "\n\n";
    if (isset($lines[1])) {
        echo "   First Data Line:\n";
        echo "   " . substr($lines[1], 0, 250) . "...\n\n";
    }
} catch (Exception $e) {
    echo "   ERROR: " . $e->getMessage() . "\n\n";
}

echo "5. Testing CSV Generation (Detail)...\n";
try {
    $detailCsv = $service->generateDetailCsv($stagings->take(3));
    $lines = explode("\n", $detailCsv);
    echo "   CSV Header Line:\n";
    echo "   " . $lines[0] . "\n\n";
    if (isset($lines[1])) {
        echo "   First Data Line:\n";
        echo "   " . substr($lines[1], 0, 250) . "...\n\n";
    }
} catch (Exception $e) {
    echo "   ERROR: " . $e->getMessage() . "\n\n";
}

echo "=== Test Complete ===\n";
