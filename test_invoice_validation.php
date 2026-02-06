<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\SoInvoiceH;
use App\Services\InvoiceValidator;

echo "=== INVOICE VALIDATION TEST ===\n\n";

// Get invoice
$invoiceNumber = $argv[1] ?? 'INV-TGU0008-260203-0004';
echo "Testing invoice: {$invoiceNumber}\n\n";

$invoice = SoInvoiceH::where('invoice_number', $invoiceNumber)
    ->with('details')
    ->first();

if (!$invoice) {
    echo "❌ Invoice not found!\n";
    exit(1);
}

// Validate
$validator = new InvoiceValidator();
$result = $validator->validate($invoice);

// Display results
echo "==== VALIDATION RESULT ====\n";
echo "Valid: " . ($result['valid'] ? '✅ YES' : '❌ NO') . "\n\n";

if (!empty($result['errors'])) {
    echo "🔴 ERRORS (" . count($result['errors']) . "):\n";
    foreach ($result['errors'] as $i => $error) {
        echo "  " . ($i + 1) . ". ❌ {$error}\n";
    }
    echo "\n";
}

if (!empty($result['warnings'])) {
    echo "🟡 WARNINGS (" . count($result['warnings']) . "):\n";
    foreach ($result['warnings'] as $i => $warning) {
        echo "  " . ($i + 1) . ". ⚠️ {$warning}\n";
    }
    echo "\n";
}

if ($result['valid']) {
    echo "✅ Invoice passed validation and ready to sync!\n\n";
    
    // Show invoice summary
    echo "==== INVOICE SUMMARY ====\n";
    echo "Invoice Number: {$invoice->invoice_number}\n";
    echo "Area Code: {$invoice->rec_areacode}\n";
    echo "Retailer: {$invoice->retailer_code} - {$invoice->retailer_name}\n";
    echo "Grand Total: Rp " . number_format($invoice->grand_total, 0, ',', '.') . "\n";
    echo "Total Items: {$invoice->total_items}\n";
    echo "Detail Lines: " . $invoice->details->count() . "\n";
    echo "Approval Status: {$invoice->approval_status}\n";
    echo "Sync Status: {$invoice->sync_status}\n";
} else {
    echo "❌ Invoice failed validation. Fix errors before syncing.\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
