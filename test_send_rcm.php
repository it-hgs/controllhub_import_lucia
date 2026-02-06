<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\InvoiceStagingH;
use App\Services\InvoiceRcmSyncService;
use Illuminate\Support\Facades\Log;

$invoiceNumber = 'IN/STR/20/203488';

echo "=== Testing Send to RCM ===" . PHP_EOL;

$staging = InvoiceStagingH::where('invoice_number', $invoiceNumber)->first();
if (!$staging) {
    echo "Staging not found!" . PHP_EOL;
    exit;
}

echo "Invoice: {$staging->invoice_number}" . PHP_EOL;
echo "Status: {$staging->status}" . PHP_EOL;
echo "Details count: " . $staging->details()->count() . PHP_EOL;

// Reset status untuk testing
$staging->update([
    'status' => 'approved',
    'sent_at' => null,
    'error_message' => null,
]);

echo PHP_EOL . "Reset to approved, attempting send..." . PHP_EOL;

$service = new InvoiceRcmSyncService();

try {
    $result = $service->sendToRcm($staging);
    
    echo PHP_EOL . "=== Result ===" . PHP_EOL;
    echo "Success: Yes" . PHP_EOL;
    echo "Invoice sent to RCM!" . PHP_EOL;
    
} catch (\Exception $e) {
    echo "EXCEPTION: " . $e->getMessage() . PHP_EOL;
    echo "File: " . $e->getFile() . ":" . $e->getLine() . PHP_EOL;
    echo "Trace: " . PHP_EOL . $e->getTraceAsString() . PHP_EOL;
}
