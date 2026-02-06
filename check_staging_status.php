<?php

require_once __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\InvoiceStagingH;

$staging = InvoiceStagingH::find(1);

echo "=== Staging Status Check ===" . PHP_EOL;
echo "ID: {$staging->id}" . PHP_EOL;
echo "Invoice Number: {$staging->invoice_number}" . PHP_EOL;
echo "Status: {$staging->status}" . PHP_EOL;
echo "Synced with Compare: " . ($staging->synced_with_compare ? 'Yes' : 'No') . PHP_EOL;
echo "Approved for Sending: " . ($staging->approved_for_sending ? 'Yes' : 'No') . PHP_EOL;
echo "Is Ready to Send: " . (method_exists($staging, 'isReadyToSend') ? ($staging->isReadyToSend() ? 'Yes' : 'No') : 'Method not found') . PHP_EOL;

echo PHP_EOL . "=== Required Fields for RCM ===" . PHP_EOL;
echo "rec_comcode: {$staging->rec_comcode}" . PHP_EOL;
echo "rec_areacode: {$staging->rec_areacode}" . PHP_EOL;
echo "retailer_code: {$staging->retailer_code}" . PHP_EOL;
echo "sales_order_number: {$staging->sales_order_number}" . PHP_EOL;
echo "net_value: {$staging->net_value}" . PHP_EOL;
