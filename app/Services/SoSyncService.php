<?php

namespace App\Services;

use App\Models\SoHead;
use App\Models\SqlServer\OrdertakeSalesH;
use App\Models\SqlServer\OrdertakeSalesD;
use App\Models\SqlServer\OrdertakeProdD;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Collection;

class SoSyncService
{
    /**
     * Validate SO before sync
     * 
     * @param SoHead $soHead
     * @return array ['valid' => bool, 'errors' => array]
     */
    public function validateBeforeSync(SoHead $soHead): array
    {
        $errors = [];
        
        // 1. Validasi SKU
        if (!$soHead->is_sku_valid) {
            $errors[] = 'SKU belum divalidasi atau tidak valid';
        }
        
        // 2. Validasi Stock - Cek apakah available_stock >= order_quantity
        $orderQty = (int) ($soHead->order_quantity ?? 0);
        $availableStock = (int) ($soHead->available_stock ?? 0);
        
        if ($orderQty > 0 && $availableStock < $orderQty) {
            $errors[] = "Stok tidak mencukupi (Order: {$orderQty}, Tersedia: {$availableStock})";
        }
        
        if ($availableStock <= 0) {
            $errors[] = 'Stok kosong';
        }
        
        // 3. Validasi Business Unit - Harus sudah diset
        if (empty($soHead->preferred_unit_bisnis)) {
            $errors[] = 'Business Unit belum diset. Gunakan tombol "Set Heinz" atau "Set Heinz Project".';
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Sync SO data to RCM database (HEAD + DETAIL)
     * Groups by so_number: 1 HEAD per unique so_number, multiple DETAILs per row
     * 
     * @param array $soHeadIds IDs of SoHead records to sync
     * @param string $forcedAreaCode Area code selected by user
     * @param string|null $businessUnit Business unit for DETAIL records
     * @return array
     */
    public function syncToRcmWithDetails(array $soHeadIds, string $forcedAreaCode, ?string $businessUnit = null): array
    {
        $results = [
            'heads_created' => 0,
            'details_created' => 0,
            'products_created' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        try {
            $user = Auth::user();
            $username = $user ? $user->name : 'system';
            $now = now();
            
            // Get rec_comcode from MsCabang
            $finalComCode = $this->getComCodeFromArea($forcedAreaCode);
            
            // Get all SoHead records
            $soHeads = SoHead::whereIn('id', $soHeadIds)->get();
            
            if ($soHeads->isEmpty()) {
                return [
                    'success' => false,
                    'error' => 'Tidak ada SO yang dipilih',
                ] + $results;
            }
            
            // Group by so_number for HEAD creation
            $groupedBySoNumber = $soHeads->groupBy('so_number');
            
            foreach ($groupedBySoNumber as $soNumber => $rows) {
                try {
                    // Validate all rows in this group
                    $hasErrors = false;
                    foreach ($rows as $row) {
                        $validation = $this->validateBeforeSync($row);
                        if (!$validation['valid']) {
                            $hasErrors = true;
                            $results['failed'] += count($rows);
                            $results['errors'][] = [
                                'so_number' => $soNumber,
                                'error' => implode('; ', $validation['errors']),
                            ];
                            
                            // Mark all rows in this group as failed
                            foreach ($rows as $r) {
                                $r->update([
                                    'upload_status' => 'failed',
                                    'upload_message' => 'Validasi gagal: ' . implode('; ', $validation['errors']),
                                ]);
                            }
                            break;
                        }
                    }
                    
                    if ($hasErrors) {
                        continue;
                    }
                    
                    // Get first row for HEAD data
                    $firstRow = $rows->first();
                    
                    // NEW RULE: Validate 1 SO = 1 retailer
                    $uniqueRetailers = $rows->pluck('retailer_code')->unique();
                    if ($uniqueRetailers->count() > 1) {
                        $results['failed'] += count($rows);
                        $results['errors'][] = [
                            'so_number' => $soNumber,
                            'error' => 'SO harus hanya memiliki 1 retailer. Ditemukan: ' . $uniqueRetailers->implode(', '),
                        ];
                        foreach ($rows as $r) {
                            $r->update([
                                'upload_status' => 'failed',
                                'upload_message' => 'Validasi gagal: SO harus hanya memiliki 1 retailer',
                            ]);
                        }
                        continue;
                    }
                    
                    // Get the single retailer code for this SO
                    $retailerCode = (string) ($firstRow->retailer_code ?? '');
                    
                    // Calculate total order_amt for this SO
                    $totalOrderAmt = $rows->sum('order_amt');
                    
                    // Generate order_code_h
                    $orderCodeH = $this->generateOrderCodeH($forcedAreaCode);
                    
                    // Check if HEAD already exists
                    $existingHead = OrdertakeSalesH::where('so_number', $soNumber)->first();
                    
                    if ($existingHead) {
                        $orderCodeH = $existingHead->order_code_h;
                        // Update existing HEAD
                        $existingHead->update([
                            'rec_userupdate' => $username,
                            'rec_dateupdate' => $now,
                            'order_total_call' => $totalOrderAmt,
                        ]);
                    } else {
                        // Create HEAD record
                        OrdertakeSalesH::create([
                            'rec_usercreated' => $username,
                            'rec_userupdate' => $username,
                            'rec_datecreated' => $now,
                            'rec_dateupdate' => $now,
                            'rec_status' => '1',
                            'rec_comcode' => $finalComCode,
                            'rec_areacode' => $forcedAreaCode,
                            'order_code_h' => $orderCodeH,
                            'order_total_call' => $totalOrderAmt,
                            'order_time_open' => $now,
                            'order_time_close' => null,
                            'so_date' => $firstRow->so_date,
                            'so_number' => $soNumber,
                        ]);
                        $results['heads_created']++;
                    }
                    
                    // Group rows by preferred_unit_bisnis to create 1 DETAIL per business unit
                    $rowsByBusinessUnit = $rows->groupBy('preferred_unit_bisnis');
                    $detailIndex = $this->getNextDetailIndex($forcedAreaCode);
                    
                    // Get latitude and longitude from tgu_ms_retailer (once for all DETAILs)
                    $latitude = '0';
                    $longitude = '0';
                    if (!empty($retailerCode)) {
                        try {
                            $retailer = \App\Models\SqlServer\Retailer::where('code', $retailerCode)->first();
                            if ($retailer) {
                                $latitude = $retailer->latitude ?? '0';
                                $longitude = $retailer->longitude ?? '0';
                            }
                        } catch (\Throwable $e) {
                            // Use default values
                        }
                    }
                    
                    foreach ($rowsByBusinessUnit as $businessUnit => $businessUnitRows) {
                        try {
                            $businessUnitStr = (string) ($businessUnit ?? '');
                            $firstBusinessUnitRow = $businessUnitRows->first();
                            
                            // Check if DETAIL already exists for this SO + business unit
                            $existingDetail = OrdertakeSalesD::where('order_code_h', $orderCodeH)
                                ->where('order_outlet_code', $retailerCode)
                                ->where('order_business_unit', $businessUnitStr)
                                ->first();
                            
                            if ($existingDetail) {
                                $orderCodeD = $existingDetail->order_code_d;
                            } else {
                                // Create new DETAIL for this business unit
                                $orderCodeD = $this->generateOrderCodeD($forcedAreaCode, $detailIndex);
                                OrdertakeSalesD::create([
                                    'rec_usercreated' => $username,
                                    'rec_userupdate' => $username,
                                    'rec_datecreated' => $now,
                                    'rec_dateupdate' => $now,
                                    'rec_comcode' => $finalComCode,
                                    'rec_areacode' => $forcedAreaCode,
                                    'rec_status' => '1',
                                    'order_code_h' => $orderCodeH,
                                    'order_code_d' => $orderCodeD,
                                    'order_outlet_code' => $retailerCode,
                                    'order_latitude' => $latitude,
                                    'order_longtitude' => $longitude,
                                    'order_time' => $now,
                                    'order_sales_code' => $firstBusinessUnitRow->sr_code ?? '',
                                    'order_sales_name' => $firstBusinessUnitRow->sr_name ?? '',
                                    'order_payment_method' => '0',
                                    'order_business_unit' => $businessUnitStr,
                                ]);
                                $results['details_created']++;
                                $detailIndex++;
                            }
                            
                            // Create PRODUCT records for each row (SKU) in this business unit
                            foreach ($businessUnitRows as $row) {
                                try {
                                    // Check if PRODUCT already exists
                                    $existingProduct = OrdertakeProdD::where('order_code_h', $orderCodeH)
                                        ->where('order_code_d', $orderCodeD)
                                        ->where('order_prod_code', $row->principal_stock_keeping_unit ?? '')
                                        ->first();
                                    
                                    if (!$existingProduct) {
                                        // Get price from tgu_ms_product_Business based on SKU and Business
                                        $skuCode = $row->principal_stock_keeping_unit ?? '';
                                        $orderQty = (int) ($row->order_quantity ?? 0);
                                        
                                        // Debug: Log qty value
                                        \Illuminate\Support\Facades\Log::info("Product sync - SKU: {$skuCode}, order_quantity from CSV: " . ($row->order_quantity ?? 'NULL') . ", parsed orderQty: {$orderQty}");
                                        
                                        // Lookup price from ProductBusiness
                                        $pricePerPcs = 0;
                                        try {
                                            // Log lookup attempt
                                            \Illuminate\Support\Facades\Log::info("Price lookup for SKU: {$skuCode}, Business: {$businessUnitStr}");
                                            
                                            // Case-insensitive comparison for Business
                                            $productBusiness = \App\Models\SqlServer\ProductBusiness::where('SKU_Business', $skuCode)
                                                ->whereRaw('UPPER(Business) = ?', [strtoupper($businessUnitStr)])
                                                ->first();
                                            
                                            if ($productBusiness) {
                                                $pricePerPcs = (float) ($productBusiness->SKU_Hargajual_pcs ?? 0);
                                                \Illuminate\Support\Facades\Log::info("Price found: {$pricePerPcs}");
                                            } else {
                                                \Illuminate\Support\Facades\Log::warning("No price found for SKU: {$skuCode}, Business: {$businessUnitStr}");
                                            }
                                        } catch (\Throwable $e) {
                                            \Illuminate\Support\Facades\Log::error("Price lookup error: " . $e->getMessage());
                                        }
                                        
                                        // Calculate values
                                        $orderPrice = $pricePerPcs * $orderQty; // Total price before discount
                                        $discountPercent = (float) ($row->invoice_discount ?? 0); // From CSV
                                        $discountVal = $orderPrice * ($discountPercent / 100); // Calculate discount value
                                        $ppnPercent = 11; // PPN 11%
                                        $priceAfterDiscount = $orderPrice - $discountVal;
                                        $ppnVal = $priceAfterDiscount * ($ppnPercent / 100);
                                        $totalAfterDiscPpn = $priceAfterDiscount + $ppnVal;
                                        
                                        OrdertakeProdD::create([
                                            'rec_usercreated' => $username,
                                            'rec_userupdate' => $username,
                                            'rec_datecreated' => $now,
                                            'rec_dateupdate' => $now,
                                            'rec_status' => '1',
                                            'order_code_h' => $orderCodeH,
                                            'order_code_d' => $orderCodeD,
                                            'order_prod_code' => $skuCode,
                                            'order_ms_prod' => '',
                                            'order_qty_pcs' => $orderQty,
                                            'order_qty_crd' => 0,
                                            'order_price' => $pricePerPcs, // Harga per pcs
                                            'order_price_crd' => 0,
                                            'order_ms_status_order' => '',
                                            'order_total_value_after_disc_ppn' => $totalAfterDiscPpn,
                                            'discount_percent' => $discountPercent,
                                            'ppn_value' => $ppnPercent,
                                            'discount_val' => $discountVal,
                                            'ppn_val' => $ppnVal,
                                        ]);
                                        $results['products_created']++;
                                    }
                                    
                                    // Mark row as sent
                                    $row->update([
                                        'upload_status' => 'sent',
                                        'uploaded_at' => $now,
                                        'upload_message' => "Sent to RCM (HEAD: {$orderCodeH}, DETAIL: {$orderCodeD}, BU: {$businessUnitStr})",
                                    ]);
                                    
                                } catch (\Throwable $productError) {
                                    \Illuminate\Support\Facades\Log::error("PRODUCT sync error for SO {$soNumber}: " . $productError->getMessage());
                                    $row->update([
                                        'upload_status' => 'failed',
                                        'upload_message' => "PRODUCT Error: " . $productError->getMessage(),
                                    ]);
                                    $results['failed']++;
                                }
                            }
                            
                        } catch (\Throwable $detailError) {
                            \Illuminate\Support\Facades\Log::error("DETAIL sync error for SO {$soNumber}: " . $detailError->getMessage());
                            foreach ($businessUnitRows as $row) {
                                $row->update([
                                    'upload_status' => 'failed',
                                    'upload_message' => "DETAIL Error: " . $detailError->getMessage(),
                                ]);
                            }
                            $results['failed'] += count($businessUnitRows);
                            $results['errors'][] = [
                                'so_number' => $soNumber,
                                'error' => 'DETAIL: ' . $detailError->getMessage(),
                            ];
                        }
                    }
                    
                } catch (\Throwable $e) {
                    $results['failed'] += count($rows);
                    $results['errors'][] = [
                        'so_number' => $soNumber,
                        'error' => $e->getMessage(),
                    ];
                    
                    // Mark all rows as failed
                    foreach ($rows as $r) {
                        $r->update([
                            'upload_status' => 'failed',
                            'upload_message' => 'Error: ' . $e->getMessage(),
                        ]);
                    }
                }
            }
            
            return [
                'success' => true,
            ] + $results;
            
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ] + $results;
        }
    }

    /**
     * Get rec_comcode from MsCabang based on area code
     */
    protected function getComCodeFromArea(string $areaCode): string
    {
        $comCode = 'TGU';
        if (!empty($areaCode)) {
            try {
                $cabang = \App\Models\SqlServer\MsCabang::where('cab_code', $areaCode)->first();
                if ($cabang && !empty($cabang->cab_desc)) {
                    $comCode = $cabang->cab_desc;
                }
            } catch (\Throwable $e) {
                // Use default
            }
        }
        return $comCode;
    }

    /**
     * Generate unique order_code_h
     * Format: {rec_areacode}-TOr-{YYYYMM}-{Number}
     */
    protected function generateOrderCodeH(string $areaCode): string
    {
        $yearMonth = now()->format('Ym');
        $prefix = "{$areaCode}-TOr-{$yearMonth}-";
        
        $lastOrder = OrdertakeSalesH::where('order_code_h', 'like', $prefix . '%')
            ->orderBy('order_code_h', 'desc')
            ->first();
        
        if ($lastOrder) {
            $parts = explode('-', $lastOrder->order_code_h);
            $lastNumber = (int) end($parts);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate unique order_code_d
     * Format: TransOrder-{rec_areacode}-{YYYYMMDD}-{Number}
     */
    protected function generateOrderCodeD(string $areaCode, int $index): string
    {
        $yearMonthDay = now()->format('Ymd');
        return "TransOrder-{$areaCode}-{$yearMonthDay}-" . str_pad($index, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get next detail index for generating order_code_d
     */
    protected function getNextDetailIndex(string $areaCode): int
    {
        $yearMonthDay = now()->format('Ymd');
        $prefix = "TransOrder-{$areaCode}-{$yearMonthDay}-";
        
        $lastDetail = OrdertakeSalesD::where('order_code_d', 'like', $prefix . '%')
            ->orderBy('order_code_d', 'desc')
            ->first();
        
        if ($lastDetail) {
            $parts = explode('-', $lastDetail->order_code_d);
            return ((int) end($parts)) + 1;
        }
        
        return 1;
    }

    /**
     * Legacy method for backward compatibility
     */
    public function syncMultiple(array $soHeadIds, ?string $forcedAreaCode = null, ?string $forcedComCode = null, ?string $businessUnit = null): array
    {
        if (empty($forcedAreaCode)) {
            return [
                'success' => 0,
                'failed' => count($soHeadIds),
                'errors' => [['error' => 'Area code is required']],
            ];
        }
        
        $result = $this->syncToRcmWithDetails($soHeadIds, $forcedAreaCode, $businessUnit);
        
        return [
            'success' => $result['heads_created'] + $result['details_created'] + $result['products_created'],
            'failed' => $result['failed'],
            'errors' => $result['errors'],
        ];
    }

    /**
     * Legacy method for single sync
     */
    public function syncToRcm(SoHead $soHead, bool $skipValidation = false, ?string $forcedAreaCode = null, ?string $forcedComCode = null, ?string $businessUnit = null): array
    {
        if (empty($forcedAreaCode)) {
            return [
                'success' => false,
                'error' => 'Area code is required',
            ];
        }
        
        $result = $this->syncToRcmWithDetails([$soHead->id], $forcedAreaCode, $businessUnit);
        
        return [
            'success' => $result['success'] && $result['failed'] === 0,
            'action' => $result['heads_created'] > 0 ? 'created' : 'updated',
            'order_code_h' => '', // Will be set by the sync
            'error' => $result['errors'][0]['error'] ?? null,
        ];
    }
}

