<?php

namespace App\Services;

use App\Models\SoInvoiceH;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class InvoiceValidator
{
    protected array $errors = [];
    protected array $warnings = [];

    /**
     * Validate invoice before sync to RCM
     * 
     * @param SoInvoiceH $invoice
     * @return array ['valid' => bool, 'errors' => array, 'warnings' => array]
     */
    public function validate(SoInvoiceH $invoice): array
    {
        $this->errors = [];
        $this->warnings = [];

        // Run all validation checks
        $this->validateApprovalStatus($invoice);
        $this->validateSyncStatus($invoice);
        $this->validateRequiredFields($invoice);
        $this->validateAmounts($invoice);
        $this->validateDates($invoice);
        $this->validateDetails($invoice);
        $this->validateReferenceData($invoice);
        $this->validateBusinessRules($invoice);
        $this->validateConnection();

        return [
            'valid' => empty($this->errors),
            'errors' => $this->errors,
            'warnings' => $this->warnings,
        ];
    }

    /**
     * Verify data after sync
     * 
     * @param string $invimpCode
     * @param SoInvoiceH $invoice
     * @return array
     */
    public function verifySync(string $invimpCode, SoInvoiceH $invoice): array
    {
        try {
            // Check if header exists
            $headerExists = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_h_import')
                ->where('invimp_code', $invimpCode)
                ->exists();

            if (!$headerExists) {
                return [
                    'verified' => false,
                    'message' => "Header not found in RCM with code: {$invimpCode}",
                ];
            }

            // Check detail count
            $detailCount = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_d_import')
                ->where('invimp_code', $invimpCode)
                ->count();

            $expectedCount = $invoice->details->count();

            if ($detailCount !== $expectedCount) {
                return [
                    'verified' => false,
                    'message' => "Detail count mismatch. Expected: {$expectedCount}, Found: {$detailCount}",
                ];
            }

            return [
                'verified' => true,
                'message' => "Sync verified successfully. Header and {$detailCount} details found in RCM.",
            ];

        } catch (\Exception $e) {
            return [
                'verified' => false,
                'message' => "Verification failed: " . $e->getMessage(),
            ];
        }
    }

    /**
     * Validate approval status
     */
    protected function validateApprovalStatus(SoInvoiceH $invoice): void
    {
        if ($invoice->approval_status !== 'APPROVED') {
            $this->errors[] = "Invoice belum di-approve. Status: {$invoice->approval_status}";
        }
    }

    /**
     * Validate sync status
     */
    protected function validateSyncStatus(SoInvoiceH $invoice): void
    {
        if ($invoice->sync_status === 'SYNCED') {
            $this->errors[] = "Invoice sudah pernah di-sync ke RCM. Reference: {$invoice->external_reference}";
        }
    }

    /**
     * Validate required fields
     */
    protected function validateRequiredFields(SoInvoiceH $invoice): void
    {
        $requiredFields = [
            'invoice_number' => 'Nomor Invoice',
            'order_code_h' => 'Kode Order',
            'so_number' => 'Nomor SO',
            'rec_areacode' => 'Kode Area',
            'retailer_code' => 'Kode Toko',
        ];

        foreach ($requiredFields as $field => $label) {
            if (empty($invoice->$field)) {
                $this->errors[] = "{$label} tidak boleh kosong";
            }
        }

        // Check retailer_name (critical for RCM)
        if (empty($invoice->retailer_name)) {
            $this->errors[] = "Nama Toko (retailer_name) tidak boleh kosong. Data tidak lengkap dari SO Head.";
        }

        // Check SR code
        if (empty($invoice->sr_code)) {
            $this->warnings[] = "Kode Sales Representative kosong";
        }
    }

    /**
     * Validate amounts
     */
    protected function validateAmounts(SoInvoiceH $invoice): void
    {
        // Check grand total
        if (!$invoice->grand_total || $invoice->grand_total <= 0) {
            $this->errors[] = "Grand Total harus lebih besar dari 0";
        }

        // Minimum invoice amount (10,000)
        if ($invoice->grand_total && $invoice->grand_total < 10000) {
            $this->warnings[] = "Invoice amount sangat kecil (< Rp 10.000). Pastikan data benar.";
        }

        // Check total items
        if (!$invoice->total_items || $invoice->total_items <= 0) {
            $this->errors[] = "Total Items harus lebih besar dari 0";
        }

        // Validate calculation consistency
        if ($invoice->total_amount && $invoice->tax_amount && $invoice->grand_total) {
            $calculatedTotal = $invoice->total_amount + $invoice->tax_amount;
            $difference = abs($calculatedTotal - $invoice->grand_total);
            
            // Allow 1 rupiah difference due to rounding
            if ($difference > 1) {
                $this->warnings[] = "Perhitungan total tidak konsisten. Total Amount + Tax = " . 
                    number_format((float)$calculatedTotal, 2) . ", Grand Total = " . 
                    number_format((float)$invoice->grand_total, 2);
            }
        }
    }

    /**
     * Validate dates
     */
    protected function validateDates(SoInvoiceH $invoice): void
    {
        // Check invoice date
        if (!$invoice->invoice_date) {
            $this->errors[] = "Tanggal Invoice tidak boleh kosong";
        } else {
            // Check if invoice date is in the future
            $invoiceDate = \Carbon\Carbon::parse($invoice->invoice_date);
            if ($invoiceDate->isFuture()) {
                $this->errors[] = "Tanggal Invoice tidak boleh di masa depan";
            }

            // Check if invoice date is too old (> 1 year)
            if ($invoiceDate->diffInDays(now()) > 365) {
                $this->warnings[] = "Tanggal Invoice lebih dari 1 tahun yang lalu (" . 
                    $invoiceDate->format('Y-m-d') . ")";
            }
        }

        // Check SO date
        if ($invoice->so_date) {
            $soDate = \Carbon\Carbon::parse($invoice->so_date);
            $invoiceDate = \Carbon\Carbon::parse($invoice->invoice_date);
            
            // SO date should not be after invoice date
            if ($soDate->isAfter($invoiceDate)) {
                $this->warnings[] = "Tanggal SO lebih baru dari tanggal Invoice";
            }
        }
    }

    /**
     * Validate invoice details (line items)
     */
    protected function validateDetails(SoInvoiceH $invoice): void
    {
        if ($invoice->details->isEmpty()) {
            $this->errors[] = "Invoice tidak memiliki detail items";
            return;
        }

        // Check if detail count matches total_items
        $detailCount = $invoice->details->count();
        if ($invoice->total_items && $detailCount !== $invoice->total_items) {
            $this->warnings[] = "Jumlah detail ({$detailCount}) tidak sesuai dengan total_items ({$invoice->total_items})";
        }

        // Check max lines (prevent excessive data)
        if ($detailCount > 1000) {
            $this->errors[] = "Terlalu banyak line items ({$detailCount}). Maximum 1000 lines per invoice.";
        }

        // Validate each detail
        $totalCalculated = 0;
        foreach ($invoice->details as $index => $detail) {
            $lineNum = $index + 1;

            // Check required fields
            if (empty($detail->sku)) {
                $this->errors[] = "Line {$lineNum}: SKU tidak boleh kosong";
            }

            if (!$detail->quantity || $detail->quantity <= 0) {
                $this->errors[] = "Line {$lineNum}: Quantity harus lebih besar dari 0";
            }

            if (!$detail->unit_price || $detail->unit_price <= 0) {
                $this->errors[] = "Line {$lineNum}: Unit Price harus lebih besar dari 0";
            }

            // Check line total calculation
            if ($detail->quantity && $detail->unit_price && $detail->line_total) {
                $calculatedLineTotal = $detail->quantity * $detail->unit_price;
                $difference = abs($calculatedLineTotal - $detail->line_total);
                
                if ($difference > 1) {
                    $this->warnings[] = "Line {$lineNum}: Perhitungan line_total tidak sesuai (SKU: {$detail->sku})";
                }
            }

            if ($detail->line_total) {
                $totalCalculated += $detail->line_total;
            }

            // Check UOM
            if (empty($detail->uom)) {
                $this->warnings[] = "Line {$lineNum}: Unit of Measure (UOM) kosong (SKU: {$detail->sku})";
            }
        }

        // Check total quantity
        $totalQty = $invoice->details->sum('quantity');
        if ($invoice->total_quantity && abs($totalQty - $invoice->total_quantity) > 0.01) {
            $this->warnings[] = "Total quantity detail ({$totalQty}) tidak sesuai dengan total_quantity header ({$invoice->total_quantity})";
        }
    }

    /**
     * Validate reference data from RCM
     */
    protected function validateReferenceData(SoInvoiceH $invoice): void
    {
        if (empty($invoice->rec_areacode)) {
            return; // Already checked in required fields
        }

        try {
            // Check if cabang exists and has required data
            $cabang = Cache::remember(
                "cabang_validation_{$invoice->rec_areacode}",
                300, // 5 minutes cache
                function () use ($invoice) {
                    return DB::connection('sqlsrv_tgu')
                        ->table('ms_cabang')
                        ->where('cab_code', $invoice->rec_areacode)
                        ->select('cab_desc', 'cab_add_city')
                        ->first();
                }
            );

            if (!$cabang) {
                $this->errors[] = "Kode Area '{$invoice->rec_areacode}' tidak ditemukan di master cabang RCM";
                return;
            }

            // Check rec_comcode (cab_desc)
            if (empty($cabang->cab_desc)) {
                $this->errors[] = "Cabang description (rec_comcode) kosong untuk area {$invoice->rec_areacode}";
            }

            // Check site_code (cab_add_city)
            if (empty($cabang->cab_add_city)) {
                $this->errors[] = "Site code (cab_add_city) kosong untuk area {$invoice->rec_areacode}";
            }

        } catch (\Exception $e) {
            $this->errors[] = "Gagal validasi reference data: " . $e->getMessage();
        }
    }

    /**
     * Validate business rules
     */
    protected function validateBusinessRules(SoInvoiceH $invoice): void
    {
        // Check for duplicate invoice_number sync
        try {
            $existsInRcm = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_h_import')
                ->where('invoice_number', $invoice->invoice_number)
                ->exists();

            if ($existsInRcm) {
                $this->errors[] = "Invoice number '{$invoice->invoice_number}' sudah ada di RCM. Kemungkinan duplicate sync.";
            }

        } catch (\Exception $e) {
            $this->warnings[] = "Tidak dapat mengecek duplicate di RCM: " . $e->getMessage();
        }

        // Check payment method (0=Cash, 12=Credit terms)
        if (!in_array($invoice->payment_method, [0, 12])) {
            $this->warnings[] = "Payment method tidak valid ({$invoice->payment_method}). Harus 0 (CASH) atau 12 (CREDIT)";
        }

        // Check business unit
        if ($invoice->preferred_unit_bisnis && 
            !in_array($invoice->preferred_unit_bisnis, ['Heinz', 'Kraft', 'ABC'])) {
            $this->warnings[] = "Unit bisnis '{$invoice->preferred_unit_bisnis}' tidak standar";
        }
    }

    /**
     * Validate RCM connection
     */
    protected function validateConnection(): void
    {
        try {
            DB::connection('sqlsrv_tgu')->getPdo();
            
            // Test write permission by checking if we can select
            DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_h_import')
                ->limit(1)
                ->get();

        } catch (\Exception $e) {
            $this->errors[] = "Koneksi ke RCM database gagal: " . $e->getMessage();
        }
    }

    /**
     * Get validation summary message
     */
    public function getSummaryMessage(array $result): string
    {
        if ($result['valid']) {
            $msg = "✅ Validasi berhasil";
            if (!empty($result['warnings'])) {
                $msg .= " dengan " . count($result['warnings']) . " warning";
            }
            return $msg;
        }

        $msg = "❌ Validasi gagal: " . count($result['errors']) . " error";
        if (!empty($result['warnings'])) {
            $msg .= ", " . count($result['warnings']) . " warning";
        }
        return $msg;
    }

    /**
     * Format validation result for display
     */
    public function formatResult(array $result): string
    {
        $output = [];

        if (!empty($result['errors'])) {
            $output[] = "**ERRORS:**";
            foreach ($result['errors'] as $error) {
                $output[] = "❌ {$error}";
            }
        }

        if (!empty($result['warnings'])) {
            $output[] = "\n**WARNINGS:**";
            foreach ($result['warnings'] as $warning) {
                $output[] = "⚠️ {$warning}";
            }
        }

        return implode("\n", $output);
    }
}
