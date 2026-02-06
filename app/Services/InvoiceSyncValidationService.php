<?php

namespace App\Services;

use App\Models\SalesInvoiceHead;
use App\Models\SalesInvoiceDetail;
use App\Models\SoInvoiceH;
use App\Models\SoInvoiceD;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service untuk validasi sinkronisasi antara:
 * - so_invoice (yang dikirim ke vendor)
 * - sales_invoice (yang diterima dari vendor)
 * 
 * Matching via: sales_order_number (vendor) = so_number (kita)
 */
class InvoiceSyncValidationService
{
    /**
     * Validasi satu SalesInvoiceHead dengan data so_invoice
     */
    public function validateSalesInvoice(SalesInvoiceHead $salesInvoice): array
    {
        try {
            $soNumber = $salesInvoice->sales_order_number;
            
            if (empty($soNumber)) {
                $salesInvoice->update([
                    'sync_validation_status' => 'NOT_FOUND',
                    'sync_validation_message' => 'Sales Order Number kosong',
                    'validated_at' => now(),
                ]);
                return $this->failResult('Sales Order Number kosong');
            }
            
            // 1. Cari so_invoice_h yang cocok
            $soInvoice = SoInvoiceH::where('so_number', $soNumber)->first();
            
            if (!$soInvoice) {
                $salesInvoice->update([
                    'sync_validation_status' => 'NOT_FOUND',
                    'sync_validation_message' => "SO Invoice dengan nomor {$soNumber} tidak ditemukan",
                    'validated_at' => now(),
                ]);
                return $this->failResult("SO Invoice dengan nomor {$soNumber} tidak ditemukan", $soNumber);
            }
            
            // 2. Bandingkan data header
            $headerValidation = $this->validateHeader($salesInvoice, $soInvoice);
            
            // 3. Bandingkan data detail (SKU by SKU)
            $detailValidation = $this->validateDetails($salesInvoice, $soInvoice);
            
            // 4. Compile hasil
            $isMatch = $headerValidation['match'] && $detailValidation['match'];
            
            $result = [
                'success' => true,
                'match' => $isMatch,
                'so_invoice_h_id' => $soInvoice->id,
                'so_number' => $soNumber,
                'header_validation' => $headerValidation,
                'detail_validation' => $detailValidation,
                'summary' => $this->generateSummary($headerValidation, $detailValidation),
            ];
            
            // 5. Update sales_invoice_heads dengan hasil validasi
            $this->updateValidationStatus($salesInvoice, $soInvoice, $result);
            
            return $result;
            
        } catch (\Exception $e) {
            Log::error("InvoiceSyncValidation Error: " . $e->getMessage(), [
                'sales_invoice_id' => $salesInvoice->id,
                'trace' => $e->getTraceAsString(),
            ]);
            
            return $this->failResult($e->getMessage());
        }
    }
    
    /**
     * Validasi batch - semua SalesInvoiceHead yang belum divalidasi
     * 
     * @param int|null $userId Filter by user_id (optional)
     * @return array Array of validation results with status per invoice
     */
    public function validateAllPending(?int $userId = null): array
    {
        $query = SalesInvoiceHead::where(function ($q) {
            $q->whereNull('sync_validation_status')
              ->orWhere('sync_validation_status', 'PENDING');
        });
        
        if ($userId) {
            $query->where('user_id', $userId);
        }
        
        $pendingInvoices = $query->get();
        
        $results = [];
        
        foreach ($pendingInvoices as $invoice) {
            $validation = $this->validateSalesInvoice($invoice);
            
            $results[] = [
                'invoice_number' => $invoice->invoice_number,
                'status' => $invoice->sync_validation_status,
                'message' => $invoice->sync_validation_message,
                'so_number' => $validation['so_number'] ?? null,
            ];
        }
        
        return $results;
    }
    
    /**
     * Validasi header: retailer, total, dates
     */
    protected function validateHeader(SalesInvoiceHead $sales, SoInvoiceH $so): array
    {
        $issues = [];
        
        // 1. Cek retailer code
        if ($sales->retailer_code !== $so->retailer_code) {
            // Toleransi: kadang ada perbedaan format
            if (strtoupper($sales->retailer_code) !== strtoupper($so->retailer_code)) {
                $issues[] = "Retailer code berbeda: Vendor={$sales->retailer_code}, Kita={$so->retailer_code}";
            }
        }
        
        // 2. Cek jumlah line
        $salesLineCount = $sales->line_count ?? $sales->details()->count();
        $soLineCount = $so->total_items ?? SoInvoiceD::where('so_invoice_h_id', $so->id)->count();
        
        if ($salesLineCount != $soLineCount) {
            $issues[] = "Jumlah line berbeda: Vendor={$salesLineCount}, Kita={$soLineCount}";
        }
        
        // 3. Cek total nilai (dengan toleransi 1% untuk pembulatan)
        $salesTotalValue = (float) ($sales->net_value ?? 0);
        $soTotalValue = (float) ($so->grand_total ?? $so->total_amount ?? 0);
        
        if ($soTotalValue > 0) {
            $diff = abs($salesTotalValue - $soTotalValue);
            $tolerance = $soTotalValue * 0.01; // 1% tolerance
            
            if ($diff > $tolerance) {
                $issues[] = sprintf(
                    "Total nilai berbeda: Vendor=%.2f, Kita=%.2f (Selisih=%.2f)",
                    $salesTotalValue, $soTotalValue, $diff
                );
            }
        }
        
        return [
            'match' => empty($issues),
            'issues' => $issues,
            'comparison' => [
                'retailer' => [
                    'vendor' => $sales->retailer_code,
                    'ours' => $so->retailer_code,
                ],
                'line_count' => [
                    'vendor' => $salesLineCount,
                    'ours' => $soLineCount,
                ],
                'total_value' => [
                    'vendor' => $salesTotalValue,
                    'ours' => $soTotalValue,
                ],
            ],
        ];
    }
    
    /**
     * Validasi detail: SKU by SKU
     */
    protected function validateDetails(SalesInvoiceHead $sales, SoInvoiceH $so): array
    {
        $issues = [];
        $skuComparison = [];
        
        // Get details dari vendor
        $salesDetails = SalesInvoiceDetail::where('invoice_number', $sales->invoice_number)
            ->where('user_id', $sales->user_id)
            ->get()
            ->keyBy('distributor_stock_keeping_unit');
        
        // Get details dari kita
        $soDetails = SoInvoiceD::where('so_invoice_h_id', $so->id)
            ->get()
            ->keyBy(function($item) {
                return $item->principal_stock_keeping_unit ?? $item->sku;
            });
        
        // 1. Cek SKU yang ada di vendor tapi tidak ada di kita
        foreach ($salesDetails as $sku => $salesDetail) {
            if (!$soDetails->has($sku)) {
                $issues[] = "SKU {$sku} ada di vendor tapi tidak ada di SO kita";
                $skuComparison[$sku] = [
                    'status' => 'VENDOR_ONLY',
                    'vendor_qty' => $salesDetail->unit_quantity,
                    'our_qty' => null,
                ];
                continue;
            }
            
            $soDetail = $soDetails[$sku];
            
            // Bandingkan quantity
            $vendorQty = (float) ($salesDetail->unit_quantity ?? $salesDetail->eaches_quantity ?? 0);
            $ourQty = (float) ($soDetail->order_quantity ?? 0);
            
            if ($vendorQty != $ourQty) {
                $issues[] = "SKU {$sku}: Qty berbeda - Vendor={$vendorQty}, Kita={$ourQty}";
                $skuComparison[$sku] = [
                    'status' => 'QTY_MISMATCH',
                    'vendor_qty' => $vendorQty,
                    'our_qty' => $ourQty,
                ];
            } else {
                $skuComparison[$sku] = [
                    'status' => 'MATCH',
                    'vendor_qty' => $vendorQty,
                    'our_qty' => $ourQty,
                ];
            }
        }
        
        // 2. Cek SKU yang ada di kita tapi tidak ada di vendor
        foreach ($soDetails as $sku => $soDetail) {
            if (!$salesDetails->has($sku)) {
                $issues[] = "SKU {$sku} ada di SO kita tapi tidak ada di vendor";
                $skuComparison[$sku] = [
                    'status' => 'OURS_ONLY',
                    'vendor_qty' => null,
                    'our_qty' => $soDetail->order_quantity,
                ];
            }
        }
        
        return [
            'match' => empty($issues),
            'issues' => $issues,
            'sku_comparison' => $skuComparison,
            'vendor_sku_count' => $salesDetails->count(),
            'our_sku_count' => $soDetails->count(),
        ];
    }
    
    /**
     * Generate summary message
     */
    protected function generateSummary(array $headerValidation, array $detailValidation): string
    {
        $messages = [];
        
        if ($headerValidation['match'] && $detailValidation['match']) {
            $messages[] = "✅ Data MATCH - Siap sync ke SQL Server";
        } else {
            $messages[] = "⚠️ Data MISMATCH - Perlu review";
            
            if (!$headerValidation['match']) {
                $messages[] = "Header issues: " . implode('; ', $headerValidation['issues']);
            }
            
            if (!$detailValidation['match']) {
                $messages[] = "Detail issues: " . implode('; ', $detailValidation['issues']);
            }
        }
        
        return implode("\n", $messages);
    }
    
    /**
     * Update status validasi di database
     */
    protected function updateValidationStatus(SalesInvoiceHead $salesInvoice, SoInvoiceH $soInvoice, array $result): void
    {
        $status = $result['match'] ? 'MATCHED' : 'MISMATCH';
        
        // Update sales_invoice_heads
        $salesInvoice->update([
            'so_invoice_h_id' => $soInvoice->id,
            'sync_validation_status' => $status,
            'sync_validation_message' => $result['summary'],
            'validated_at' => now(),
        ]);
        
        // Update so_invoice_h
        $soInvoice->update([
            'sales_invoice_head_id' => $salesInvoice->id,
            'vendor_invoice_number' => $salesInvoice->invoice_number,
        ]);
    }
    
    /**
     * Helper untuk return fail result
     */
    protected function failResult(string $message, ?string $soNumber = null): array
    {
        return [
            'success' => false,
            'match' => false,
            'message' => $message,
            'so_number' => $soNumber,
        ];
    }
    
    /**
     * Cek apakah SalesInvoice sudah bisa di-sync ke SQL Server
     * Syarat: validation_status = MATCHED
     */
    public function canSyncToSqlServer(SalesInvoiceHead $salesInvoice): array
    {
        if ($salesInvoice->sync_validation_status !== 'MATCHED') {
            return [
                'can_sync' => false,
                'reason' => 'Invoice belum divalidasi atau tidak match dengan SO',
            ];
        }
        
        if ($salesInvoice->upload_status === 'sent') {
            return [
                'can_sync' => false,
                'reason' => 'Invoice sudah di-sync sebelumnya',
            ];
        }
        
        return [
            'can_sync' => true,
            'reason' => null,
        ];
    }
}
