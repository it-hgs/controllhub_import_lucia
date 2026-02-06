<?php

namespace App\Services;

use App\Models\InvoiceCompareH;
use App\Models\InvoiceCompareD;
use App\Models\InvoiceStagingH;
use App\Models\InvoiceStagingD;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InvoiceReconciliationService
{
    /**
     * Match invoice staging with compare data based on sales_order_number
     * Returns matched count and discrepancy count
     */
    public function matchInvoices(): array
    {
        $matched = 0;
        $discrepancies = 0;
        $notFound = 0;

        try {
            DB::beginTransaction();

            // Get all invoice staging headers that haven't been matched yet
            $stagingHeaders = InvoiceStagingH::all();

            foreach ($stagingHeaders as $staging) {
                // Find compare data by sales_order_number
                $compare = InvoiceCompareH::where('sales_order_number', $staging->sales_order_number)->first();

                if (!$compare) {
                    $notFound++;
                    continue;
                }

                // Mark as matched in compare table
                $compare->is_matched = true;
                $compare->matched_staging_id = $staging->id;

                // Check for discrepancies
                $hasDiscrepancy = $this->checkHeaderDiscrepancies($staging, $compare);
                
                $compare->has_discrepancy = $hasDiscrepancy;
                
                if ($hasDiscrepancy) {
                    $discrepancies++;
                    $compare->discrepancy_notes = $this->generateDiscrepancyNotes($staging, $compare);
                } else {
                    $matched++;
                }

                $compare->save();

                // Match details
                $this->matchDetails($staging, $compare);
            }

            DB::commit();

            return [
                'success' => true,
                'matched' => $matched,
                'discrepancies' => $discrepancies,
                'not_found' => $notFound,
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error("Invoice Reconciliation Failed", [
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Check if there are discrepancies between staging and compare header
     */
    private function checkHeaderDiscrepancies(InvoiceStagingH $staging, InvoiceCompareH $compare): bool
    {
        $discrepancies = [];

        // Compare retailer code
        if ($staging->retailer_code !== $compare->retailer_code) {
            $discrepancies[] = 'retailer_code';
        }

        // Compare sales representative code
        if ($staging->sales_representative_code !== $compare->sales_representative_code) {
            $discrepancies[] = 'sales_representative_code';
        }

        // Compare terms
        if ($staging->terms !== $compare->terms) {
            $discrepancies[] = 'terms';
        }

        // Compare net value (with tolerance of 1 due to rounding)
        if (abs($staging->net_value - $compare->net_value) > 1) {
            $discrepancies[] = 'net_value';
        }

        // Compare subtotal
        if (abs($staging->subtotal - $compare->subtotal) > 1) {
            $discrepancies[] = 'subtotal';
        }

        // Compare tax
        if (abs($staging->tax - $compare->tax) > 1) {
            $discrepancies[] = 'tax';
        }

        return count($discrepancies) > 0;
    }

    /**
     * Generate human-readable discrepancy notes
     */
    private function generateDiscrepancyNotes(InvoiceStagingH $staging, InvoiceCompareH $compare): string
    {
        $notes = [];

        if ($staging->retailer_code !== $compare->retailer_code) {
            $notes[] = "Retailer: Staging={$staging->retailer_code}, Compare={$compare->retailer_code}";
        }

        if ($staging->sales_representative_code !== $compare->sales_representative_code) {
            $notes[] = "Sales Rep: Staging={$staging->sales_representative_code}, Compare={$compare->sales_representative_code}";
        }

        if ($staging->terms !== $compare->terms) {
            $notes[] = "Terms: Staging={$staging->terms}, Compare={$compare->terms}";
        }

        if (abs($staging->net_value - $compare->net_value) > 1) {
            $notes[] = "Net Value: Staging=Rp " . number_format($staging->net_value, 0, ',', '.') . ", Compare=Rp " . number_format($compare->net_value, 0, ',', '.');
        }

        if (abs($staging->subtotal - $compare->subtotal) > 1) {
            $notes[] = "Subtotal: Staging=Rp " . number_format($staging->subtotal, 0, ',', '.') . ", Compare=Rp " . number_format($compare->subtotal, 0, ',', '.');
        }

        if (abs($staging->tax - $compare->tax) > 1) {
            $notes[] = "Tax: Staging=Rp " . number_format($staging->tax, 0, ',', '.') . ", Compare=Rp " . number_format($compare->tax, 0, ',', '.');
        }

        return implode(" | ", $notes);
    }

    /**
     * Match staging details with compare details
     */
    private function matchDetails(InvoiceStagingH $stagingHeader, InvoiceCompareH $compareHeader): void
    {
        $stagingDetails = $stagingHeader->details;
        $compareDetails = $compareHeader->details;

        foreach ($compareDetails as $compareDetail) {
            // Find matching staging detail by line number
            $stagingDetail = $stagingDetails->firstWhere('line_number', $compareDetail->line_number);

            if ($stagingDetail) {
                $compareDetail->is_matched = true;
                $compareDetail->matched_staging_detail_id = $stagingDetail->id;

                // Check for discrepancies in details
                $hasDiscrepancy = $this->checkDetailDiscrepancies($stagingDetail, $compareDetail);
                $compareDetail->has_discrepancy = $hasDiscrepancy;

                if ($hasDiscrepancy) {
                    $compareDetail->discrepancy_notes = $this->generateDetailDiscrepancyNotes($stagingDetail, $compareDetail);
                }

                $compareDetail->save();
            }
        }
    }

    /**
     * Check detail discrepancies
     */
    private function checkDetailDiscrepancies(InvoiceStagingD $staging, InvoiceCompareD $compare): bool
    {
        $discrepancies = [];

        // Compare SKU (staging uses stock_keeping_unit, compare uses distributor_stock_keeping_unit)
        if ($staging->stock_keeping_unit !== $compare->distributor_stock_keeping_unit) {
            $discrepancies[] = 'sku';
        }

        // Compare quantity
        if ($staging->quantity !== $compare->quantity) {
            $discrepancies[] = 'quantity';
        }

        // Compare net value
        if (abs($staging->net_value - $compare->net_value) > 1) {
            $discrepancies[] = 'net_value';
        }

        return count($discrepancies) > 0;
    }

    /**
     * Generate detail discrepancy notes
     */
    private function generateDetailDiscrepancyNotes(InvoiceStagingD $staging, InvoiceCompareD $compare): string
    {
        $notes = [];

        if ($staging->stock_keeping_unit !== $compare->distributor_stock_keeping_unit) {
            $notes[] = "SKU: Staging={$staging->stock_keeping_unit}, Compare={$compare->distributor_stock_keeping_unit}";
        }

        if ($staging->quantity !== $compare->quantity) {
            $notes[] = "Qty: Staging={$staging->quantity}, Compare={$compare->quantity}";
        }

        if (abs($staging->net_value - $compare->net_value) > 1) {
            $notes[] = "Net: Staging=" . number_format($staging->net_value, 2) . ", Compare=" . number_format($compare->net_value, 2);
        }

        return implode(" | ", $notes);
    }

    /**
     * Get comparison data for a specific staging header
     */
    public function getComparisonData(InvoiceStagingH $staging): ?array
    {
        $compare = InvoiceCompareH::where('sales_order_number', $staging->sales_order_number)->first();

        if (!$compare) {
            return null;
        }

        return [
            'compare_header' => $compare,
            'compare_details' => $compare->details,
            'is_matched' => $compare->is_matched,
            'has_discrepancy' => $compare->has_discrepancy,
            'discrepancy_notes' => $compare->discrepancy_notes,
        ];
    }
}
