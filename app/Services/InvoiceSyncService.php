<?php

namespace App\Services;

use App\Models\InvoiceStagingH;
use App\Models\InvoiceStagingD;
use App\Models\InvoiceCompareH;
use App\Models\InvoiceCompareD;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Exception;

/**
 * Service untuk sync data antara Invoice Staging dan Invoice Compare
 * Digunakan untuk menyamakan data staging dengan compare jika ada discrepancy
 */
class InvoiceSyncService
{
    /**
     * Parse discount percentage value - handle formats like "0+0+0" or "10+5+2"
     * These represent multiple discount tiers that should be summed or calculated
     */
    protected function parseDiscountPercentage($value): float
    {
        if (is_null($value) || $value === '') {
            return 0;
        }
        
        // If it contains '+', sum the values
        if (is_string($value) && str_contains($value, '+')) {
            $parts = explode('+', $value);
            $total = 0;
            foreach ($parts as $part) {
                $total += (float) trim($part);
            }
            return $total;
        }
        
        // Otherwise just cast to float
        return (float) $value;
    }

    /**
     * Sync staging data from compare data
     * Update header dan detail dari compare ke staging
     * PENTING: Menyimpan nilai asli sebelum sync untuk history analysis
     * 
     * @param InvoiceStagingH $staging
     * @return array
     */
    public function syncFromCompare(InvoiceStagingH $staging): array
    {
        // Find compare data by sales_order_number
        $compare = InvoiceCompareH::where('sales_order_number', $staging->sales_order_number)->first();

        if (!$compare) {
            throw new Exception("Compare data not found for SO: {$staging->sales_order_number}");
        }

        if (!$compare->is_matched) {
            throw new Exception("Compare data not matched yet. Please run matching first.");
        }

        DB::beginTransaction();

        try {
            // Track changes
            $changes = [
                'header' => [],
                'details' => [],
            ];

            // FIRST: Save original values before any changes (only if not already saved)
            $this->saveOriginalValues($staging);

            // Sync header
            $headerChanges = $this->syncHeader($staging, $compare);
            if (count($headerChanges) > 0) {
                $changes['header'] = $headerChanges;
            }

            // Sync details
            $detailChanges = $this->syncDetails($staging, $compare);
            if (count($detailChanges) > 0) {
                $changes['details'] = $detailChanges;
            }

            // Mark as synced and save changes log
            $staging->update([
                'synced_with_compare' => true,
                'synced_at' => now(),
                'sync_changes_log' => json_encode($changes),
                'updated_by' => auth()->user()->name ?? 'SYSTEM',
            ]);

            DB::commit();

            Log::info("Invoice staging synced from compare", [
                'staging_id' => $staging->id,
                'sales_order_number' => $staging->sales_order_number,
                'changes' => $changes,
            ]);

            return [
                'success' => true,
                'changes' => $changes,
                'message' => 'Data staging berhasil disinkronkan dengan compare. Nilai asli tetap tersimpan untuk history.',
            ];

        } catch (Exception $e) {
            DB::rollBack();

            Log::error("Failed to sync staging from compare", [
                'staging_id' => $staging->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Save original values before sync (for history analysis)
     * Only saves if original values are not already saved
     */
    protected function saveOriginalValues(InvoiceStagingH $staging): void
    {
        // Save header original values (only if not already saved)
        if ($staging->original_item_count === null) {
            // Build original items summary
            $originalItems = $staging->details->map(function ($detail) {
                return [
                    'sku' => $detail->distributor_stock_keeping_unit ?: $detail->principal_stock_keeping_unit,
                    'product_name' => $detail->product_name,
                    'qty' => $detail->unit_quantity,
                    'net_value' => $detail->net_value,
                    'gross_value' => $detail->gross_value,
                ];
            })->toArray();

            $staging->update([
                'original_retailer_code' => $staging->original_retailer_code ?? $staging->retailer_code,
                'original_net_value' => $staging->original_net_value ?? $staging->net_value,
                'original_gross_value' => $staging->original_gross_value ?? $staging->gross_value,
                'original_ppn_value' => $staging->original_ppn_value ?? $staging->ppn_value,
                'original_item_count' => $staging->details()->count(),
                'original_items_summary' => $originalItems,
            ]);
        }

        // Save detail original values (only if not already saved)
        foreach ($staging->details as $detail) {
            if ($detail->original_unit_quantity === null) {
                $detail->update([
                    'original_unit_quantity' => $detail->unit_quantity,
                    'original_net_value' => $detail->net_value,
                    'original_gross_value' => $detail->gross_value,
                    'sync_status' => 'original',
                ]);
            }
        }
    }

    /**
     * Sync header fields from compare to staging
     */
    protected function syncHeader(InvoiceStagingH $staging, InvoiceCompareH $compare): array
    {
        $changes = [];

        // Compare and update if different
        $fieldsToSync = [
            'invoice_number' => 'invoice_number', // Copy invoice number from compare
            'retailer_code' => 'retailer_code',
            'net_value' => 'net_value',
            'subtotal' => 'subtotal',
            'ppn_value' => 'tax', // Compare uses 'tax', staging uses 'ppn_value'
            'gross_value' => 'gross_value',
        ];

        $updateData = [];

        foreach ($fieldsToSync as $stagingField => $compareField) {
            $compareValue = $compare->{$compareField};
            $stagingValue = $staging->{$stagingField};

            // For numeric fields, check with tolerance
            if (is_numeric($compareValue) && is_numeric($stagingValue)) {
                if (abs($compareValue - $stagingValue) > 1) {
                    $changes[$stagingField] = [
                        'old' => $stagingValue,
                        'new' => $compareValue,
                    ];
                    $updateData[$stagingField] = $compareValue;
                }
            } else {
                // For string fields, exact match
                if ($compareValue !== $stagingValue && $compareValue !== null) {
                    $changes[$stagingField] = [
                        'old' => $stagingValue,
                        'new' => $compareValue,
                    ];
                    $updateData[$stagingField] = $compareValue;
                }
            }
        }

        // Update if there are changes
        if (count($updateData) > 0) {
            $staging->update($updateData);
        }

        return $changes;
    }

    /**
     * Sync detail lines from compare to staging
     * Marks each detail with sync_status: 'original', 'modified', 'added', 'cancelled'
     */
    protected function syncDetails(InvoiceStagingH $staging, InvoiceCompareH $compare): array
    {
        $changes = [];

        // Get all compare details
        $compareDetails = $compare->details;

        foreach ($compareDetails as $compareDetail) {
            // Find matching staging detail by SKU (more reliable than line_number)
            $stagingDetail = $staging->details()
                ->where(function($q) use ($compareDetail) {
                    $q->where('distributor_stock_keeping_unit', $compareDetail->distributor_stock_keeping_unit)
                      ->orWhere('principal_stock_keeping_unit', $compareDetail->distributor_stock_keeping_unit);
                })
                ->first();

            if (!$stagingDetail) {
                // Detail not found in staging - need to add (NEW item from compare)
                $changes[] = [
                    'action' => 'add',
                    'line_number' => $compareDetail->line_number,
                    'sku' => $compareDetail->distributor_stock_keeping_unit,
                    'quantity' => $compareDetail->quantity,
                    'net_value' => $compareDetail->net_value,
                ];

                // Get next line number for invimp_no
                $maxInvimpNo = $staging->details()->max('invimp_no') ?? 0;
                $nextInvimpNo = $maxInvimpNo + 1;

                // Create new staging detail with sync_status = 'added'
                InvoiceStagingD::create([
                    'invoice_staging_h_id' => $staging->id,
                    'vendor_so_code' => $staging->vendor_so_code,
                    'invimp_no' => $nextInvimpNo,
                    'line_number' => $compareDetail->line_number ?? $nextInvimpNo,
                    'distributor_stock_keeping_unit' => $compareDetail->distributor_stock_keeping_unit,
                    'principal_stock_keeping_unit' => $compareDetail->distributor_stock_keeping_unit,
                    'product_name' => $compareDetail->product_description ?? null,
                    'unit' => $compareDetail->unit_of_measure ?? 'CTN',
                    'unit_quantity' => $compareDetail->quantity ?? 0,
                    'original_unit_quantity' => 0, // New item, original was 0
                    'unit_price' => (float) ($compareDetail->unit_price ?? 0),
                    'gross_value' => (float) ($compareDetail->subtotal ?? 0),
                    'original_gross_value' => 0,
                    'net_value' => (float) ($compareDetail->net_value ?? 0),
                    'original_net_value' => 0,
                    'discount_percentage' => $compareDetail->discount_percentage, // Keep original format like "0+23.68+0.75"
                    'rec_comcode' => $staging->rec_comcode,
                    'rec_areacode' => $staging->rec_areacode,
                    'sync_status' => 'added', // Mark as added
                ]);

                continue;
            }

            // Check for differences and update
            $detailChanges = [];

            // Check quantity
            if ($stagingDetail->unit_quantity != $compareDetail->quantity) {
                $detailChanges['quantity'] = [
                    'old' => $stagingDetail->unit_quantity,
                    'new' => $compareDetail->quantity,
                ];
            }

            // Check net_value
            if (abs($stagingDetail->net_value - $compareDetail->net_value) > 1) {
                $detailChanges['net_value'] = [
                    'old' => $stagingDetail->net_value,
                    'new' => $compareDetail->net_value,
                ];
            }

            // Update if there are changes
            if (count($detailChanges) > 0) {
                $changes[] = [
                    'action' => 'update',
                    'line_number' => $compareDetail->line_number,
                    'sku' => $compareDetail->distributor_stock_keeping_unit,
                    'changes' => $detailChanges,
                ];

                $stagingDetail->update([
                    'unit_quantity' => $compareDetail->quantity,
                    'unit_price' => $compareDetail->unit_price,
                    'gross_value' => $compareDetail->subtotal,
                    'net_value' => $compareDetail->net_value,
                    'sync_status' => 'modified', // Mark as modified
                ]);
            }
        }

        // Check for cancelled items (exist in staging but not in compare)
        $compareSkus = $compareDetails->pluck('distributor_stock_keeping_unit')->toArray();
        $cancelledDetails = $staging->details()
            ->whereNotIn('distributor_stock_keeping_unit', $compareSkus)
            ->whereNotIn('principal_stock_keeping_unit', $compareSkus)
            ->where('sync_status', '!=', 'cancelled') // Don't re-cancel
            ->get();

        foreach ($cancelledDetails as $cancelledDetail) {
            $changes[] = [
                'action' => 'cancelled',
                'line_number' => $cancelledDetail->line_number,
                'sku' => $cancelledDetail->distributor_stock_keeping_unit,
                'original_quantity' => $cancelledDetail->original_unit_quantity ?? $cancelledDetail->unit_quantity,
                'original_net_value' => $cancelledDetail->original_net_value ?? $cancelledDetail->net_value,
            ];

            // Mark as cancelled but keep original values for history
            // Set current qty to 0 but keep original_unit_quantity for analysis
            $cancelledDetail->update([
                'unit_quantity' => 0,
                'net_value' => 0,
                'sync_status' => 'cancelled', // Mark as cancelled
            ]);
        }

        return $changes;
    }

    /**
     * Approve invoice for sending to RCM
     * Mark as locked and ready to send
     */
    public function approveForSending(InvoiceStagingH $staging): bool
    {
        // Validate
        $compare = InvoiceCompareH::where('sales_order_number', $staging->sales_order_number)->first();

        if (!$compare) {
            throw new Exception("Cannot approve: Compare data not found");
        }

        if (!$compare->is_matched) {
            throw new Exception("Cannot approve: Data not matched yet");
        }

        if ($compare->has_discrepancy && !$staging->synced_with_compare) {
            throw new Exception("Cannot approve: Has discrepancy. Please sync from compare first.");
        }

        // Update status
        $staging->update([
            'status' => 'ready',
            'approved_for_sending' => true,
            'approved_at' => now(),
            'approved_by' => auth()->user()->name ?? 'SYSTEM',
        ]);

        Log::info("Invoice approved for sending", [
            'staging_id' => $staging->id,
            'invoice_number' => $staging->invoice_number,
        ]);

        return true;
    }

    /**
     * Check if invoice can be sent to RCM
     */
    public function canSendToRcm(InvoiceStagingH $staging): bool
    {
        // Check if approved
        if (!($staging->approved_for_sending ?? false)) {
            return false;
        }

        // Check if already sent
        if ($staging->status === 'sent') {
            return false;
        }

        // Check if has compare data
        $compare = InvoiceCompareH::where('sales_order_number', $staging->sales_order_number)->first();
        if (!$compare || !$compare->is_matched) {
            return false;
        }

        return true;
    }
}
