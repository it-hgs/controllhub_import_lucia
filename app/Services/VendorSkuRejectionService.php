<?php

namespace App\Services;

use App\Models\VendorSalesOrderD;
use App\Models\VendorSalesOrderDRejected;
use App\Models\VendorSalesOrderH;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service untuk handle rejection/pemisahan SKU bermasalah
 */
class VendorSkuRejectionService
{
    /**
     * Pindahkan SKU ke tabel rejected
     * 
     * @param VendorSalesOrderD $detail
     * @param string $rejectionType (invalid_sku, stock_empty, duplicate_sku, user_manual)
     * @param string|null $rejectionReason
     * @return VendorSalesOrderDRejected
     */
    public function rejectSku(
        VendorSalesOrderD $detail,
        string $rejectionType,
        ?string $rejectionReason = null
    ): VendorSalesOrderDRejected {
        
        DB::beginTransaction();
        try {
            $header = $detail->header;
            
            // Create rejected record
            $rejected = VendorSalesOrderDRejected::create([
                // Relasi
                'vendor_sales_order_h_id' => $detail->vendor_sales_order_h_id,
                
                // Copy data dari detail original
                'site_code' => $detail->site_code,
                'sales_order_number' => $detail->sales_order_number,
                'type' => $detail->type,
                'line_number' => $detail->line_number,
                'stock_keeping_unit' => $detail->stock_keeping_unit,
                'unit_quantity' => $detail->unit_quantity,
                'unit' => $detail->unit,
                'eaches_quantity' => $detail->eaches_quantity,
                'unit_price' => $detail->unit_price,
                'gross_value' => $detail->gross_value,
                'discount_percentage' => $detail->discount_percentage,
                'line_net_value' => $detail->line_net_value,
                'vendor_last_updated_at' => $detail->vendor_last_updated_at,
                
                // Product info
                'product_name_from_master' => $detail->product_name_from_master,
                
                // Validation data
                'is_sku_valid' => $detail->is_sku_valid,
                'is_stock_available' => $detail->is_stock_available,
                'available_stock' => $detail->available_stock,
                'validation_message' => $detail->validation_message,
                
                // Duplicate info
                'is_duplicate_sku_by_name' => $detail->is_duplicate_sku_by_name ?? false,
                'suggested_correct_sku' => $detail->suggested_correct_sku,
                
                // Rejection info
                'rejection_type' => $rejectionType,
                'rejection_reason' => $rejectionReason ?? $this->getDefaultRejectionReason($rejectionType, $detail),
                'rejected_by' => Auth::id(),
                'rejected_at' => now(),
                
                // Retailer info untuk evaluasi
                'retailer_code' => $header?->rec_comcode,
                'retailer_name' => $header?->rcm_business_name,
                'area_code' => $header?->rec_areacode,
                'unit_bisnis' => $header?->preferred_unit_bisnis,
            ]);
            
            // Delete dari tabel detail (hard delete karena sudah dipindah)
            $detail->forceDelete();
            
            // Update counter di header
            $this->updateHeaderCounters($header);
            
            DB::commit();
            
            Log::info("SKU rejected and moved", [
                'detail_id' => $detail->id,
                'rejected_id' => $rejected->id,
                'sku' => $detail->stock_keeping_unit,
                'rejection_type' => $rejectionType,
                'user_id' => Auth::id(),
            ]);
            
            return $rejected;
            
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Failed to reject SKU", [
                'detail_id' => $detail->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
    
    /**
     * Bulk reject multiple SKUs
     * 
     * @param array $detailIds
     * @param string $rejectionType
     * @param string|null $rejectionReason
     * @return array ['success' => int, 'failed' => int]
     */
    public function bulkRejectSkus(
        array $detailIds,
        string $rejectionType,
        ?string $rejectionReason = null
    ): array {
        $success = 0;
        $failed = 0;
        
        foreach ($detailIds as $id) {
            try {
                $detail = VendorSalesOrderD::find($id);
                if ($detail) {
                    $this->rejectSku($detail, $rejectionType, $rejectionReason);
                    $success++;
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::warning("Failed to reject SKU in bulk", [
                    'detail_id' => $id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
        
        return [
            'success' => $success,
            'failed' => $failed,
            'total' => count($detailIds),
        ];
    }
    
    /**
     * Update counters di header setelah reject SKU
     */
    private function updateHeaderCounters(VendorSalesOrderH $header): void
    {
        $validCount = $header->details()->where('is_sku_valid', true)->count();
        $invalidCount = $header->details()->where('is_sku_valid', false)->count();
        
        $header->update([
            'valid_sku_count' => $validCount,
            'invalid_sku_count' => $invalidCount,
        ]);
    }
    
    /**
     * Get default rejection reason based on type and detail data
     */
    private function getDefaultRejectionReason(string $rejectionType, VendorSalesOrderD $detail): string
    {
        return match($rejectionType) {
            'invalid_sku' => "SKU {$detail->stock_keeping_unit} tidak ditemukan di master produk",
            'stock_empty' => "Stock tidak tersedia untuk SKU {$detail->stock_keeping_unit}. Available: " . ($detail->available_stock ?? 0) . ", Required: {$detail->unit_quantity}",
            'duplicate_sku' => "SKU duplicate untuk produk: {$detail->product_name_from_master}. Disarankan gunakan SKU: {$detail->suggested_correct_sku}",
            'user_manual' => "Manual rejection oleh user",
            default => "SKU ditolak: {$rejectionType}",
        };
    }
    
    /**
     * Restore rejected SKU kembali ke detail (jika perlu)
     * 
     * @param VendorSalesOrderDRejected $rejected
     * @return VendorSalesOrderD
     */
    public function restoreRejectedSku(VendorSalesOrderDRejected $rejected): VendorSalesOrderD
    {
        DB::beginTransaction();
        try {
            // Recreate detail record
            $detail = VendorSalesOrderD::create([
                'vendor_sales_order_h_id' => $rejected->vendor_sales_order_h_id,
                'site_code' => $rejected->site_code,
                'sales_order_number' => $rejected->sales_order_number,
                'type' => $rejected->type,
                'line_number' => $rejected->line_number,
                'stock_keeping_unit' => $rejected->stock_keeping_unit,
                'unit_quantity' => $rejected->unit_quantity,
                'unit' => $rejected->unit,
                'eaches_quantity' => $rejected->eaches_quantity,
                'unit_price' => $rejected->unit_price,
                'gross_value' => $rejected->gross_value,
                'discount_percentage' => $rejected->discount_percentage,
                'line_net_value' => $rejected->line_net_value,
                'vendor_last_updated_at' => $rejected->vendor_last_updated_at,
                'product_name_from_master' => $rejected->product_name_from_master,
                'is_sku_valid' => $rejected->is_sku_valid,
                'is_stock_available' => $rejected->is_stock_available,
                'available_stock' => $rejected->available_stock,
                'validation_message' => $rejected->validation_message,
                'is_duplicate_sku_by_name' => $rejected->is_duplicate_sku_by_name,
                'suggested_correct_sku' => $rejected->suggested_correct_sku,
            ]);
            
            // Delete rejected record
            $rejected->forceDelete();
            
            // Update header counters
            if ($rejected->header) {
                $this->updateHeaderCounters($rejected->header);
            }
            
            DB::commit();
            
            return $detail;
            
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
