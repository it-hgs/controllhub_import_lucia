<?php

namespace App\Services;

use App\Models\SoHead;
use App\Models\SoApproval;
use App\Models\SqlServer\OrdertakeSalesH;
use App\Models\SqlServer\OrdertakeSalesD;
use App\Models\SqlServer\OrdertakeProdD;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;

class SoSyncService
{
    /**
     * Validate SO before sync
     * 
     * @param SoHead $soHead
     * @param Collection|null $allRowsInSo All rows with same so_number (for credit check)
     * @return array ['valid' => bool, 'errors' => array]
     */
    public function validateBeforeSync(SoHead $soHead, ?Collection $allRowsInSo = null): array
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
        
        // 3. Validasi Business Unit - Auto-set ke Heinz jika masih kosong
        if (empty($soHead->preferred_unit_bisnis)) {
            $soHead->update(['preferred_unit_bisnis' => 'Heinz']);
            Log::info("Auto-set unit bisnis ke Heinz untuk SO: {$soHead->so_number}");
        }
        
        // 4. Validasi Duplicate SO Number - Cek apakah SO sudah pernah dikirim ke RCM
        try {
            $existingSO = OrdertakeSalesH::where('so_number', $soHead->so_number)
                ->where('rec_status', '1')
                ->first();
            
            if ($existingSO) {
                $errors[] = "SO Number {$soHead->so_number} sudah pernah dikirim ke RCM (Order Code: {$existingSO->order_code_h})";
            }
        } catch (\Throwable $e) {
            Log::warning("Failed to check duplicate SO: " . $e->getMessage());
        }
        
        // 5. Validasi Minimum Order Value - Total SO harus minimal Rp 55.000
        // Validasi ini dilakukan per SO (bukan per detail), jadi hanya validasi sekali per SO
        if ($allRowsInSo && $allRowsInSo->isNotEmpty()) {
            $soTotalAmount = $allRowsInSo->sum('order_amt');
            
            // Only add error once (check if this is the first row being validated)
            $firstRowId = $allRowsInSo->first()->id ?? null;
            $currentRowId = $soHead->id ?? null;
            
            if ($firstRowId === $currentRowId && $soTotalAmount < 55000) {
                $errors[] = 'Total nilai SO minimal Rp 55.000 (saat ini: Rp ' . number_format($soTotalAmount, 0, ',', '.') . ')';
            }
        }
        
        // 6. Validasi Price & Amount - Amount tidak boleh 0 atau negatif (per detail)
        $orderAmount = (float) ($soHead->order_amt ?? 0);
        
        // Validasi order_amt harus positif jika ada quantity
        if ($orderQty > 0 && $orderAmount <= 0) {
            $skuDisplay = $soHead->principal_stock_keeping_unit ?? $soHead->description ?? 'unknown';
            $errors[] = 'Order amount tidak valid (Rp 0 atau negatif) untuk SKU ' . $skuDisplay;
        }
        
        // 7. Validasi Credit Limit - Cek apakah SO melebihi credit limit
        // Validasi ini dilakukan per SO (bukan per detail), jadi hanya validasi sekali per SO
        if ($allRowsInSo && $allRowsInSo->isNotEmpty()) {
            try {
                // Only validate once per SO (check if this is the first row being validated)
                $firstRowId = $allRowsInSo->first()->id ?? null;
                $currentRowId = $soHead->id ?? null;
                
                if ($firstRowId === $currentRowId) {
                    $retailerCode = $soHead->retailer_code;
                    
                    // Get credit info
                    $creditInfo = $this->getRetailerCreditInfo($retailerCode);
                    $creditLimit = $creditInfo['credit_limit'];
                    $currentAr = $creditInfo['current_ar'];
                    $availableLimit = $creditInfo['available_limit'];
                    
                    // Calculate total SO value from all rows
                    $soTotalValue = $allRowsInSo->sum('order_amt');
                    
                    // Check if SO exceeds available credit
                    if ($soTotalValue > $availableLimit) {
                        $overLimitAmount = $soTotalValue - $availableLimit;
                        $errors[] = sprintf(
                            'SO melebihi credit limit (Nilai SO: Rp %s, Limit Tersedia: Rp %s, Kelebihan: Rp %s). SO tidak bisa dikirim ke RCM tanpa approval.',
                            number_format($soTotalValue, 0, ',', '.'),
                            number_format($availableLimit, 0, ',', '.'),
                            number_format($overLimitAmount, 0, ',', '.')
                        );
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("Failed to check credit limit for SO {$soHead->so_number}: " . $e->getMessage());
                // Don't block sync if credit check fails - just log warning
            }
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
     * IMPORTANT: Validasi SEMUA SO terlebih dahulu sebelum kirim ke SQL Server
     * Hanya kirim jika SEMUA validasi lulus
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
            
            // Group by so_number for validation and sync
            $groupedBySoNumber = $soHeads->groupBy('so_number');
            
            // ===================================================================
            // STEP 1: VALIDASI SEMUA SO TERLEBIH DAHULU
            // Jika ada error, STOP dan tidak kirim ke SQL Server sama sekali
            // ===================================================================
            
            $validationResults = [];
            $hasAnyError = false;
            
            foreach ($groupedBySoNumber as $soNumber => $rows) {
                $soValidation = [
                    'so_number' => $soNumber,
                    'rows' => $rows,
                    'valid' => true,
                    'errors' => [],
                ];
                
                // Validate all rows in this SO group
                foreach ($rows as $row) {
                    $validation = $this->validateBeforeSync($row, $rows);
                    if (!$validation['valid']) {
                        $soValidation['valid'] = false;
                        $soValidation['errors'] = array_merge($soValidation['errors'], $validation['errors']);
                        $hasAnyError = true;
                    }
                }
                
                // Validate 1 SO = 1 retailer rule
                $uniqueRetailers = $rows->pluck('retailer_code')->unique();
                if ($uniqueRetailers->count() > 1) {
                    $soValidation['valid'] = false;
                    $soValidation['errors'][] = 'SO harus hanya memiliki 1 retailer. Ditemukan: ' . $uniqueRetailers->implode(', ');
                    $hasAnyError = true;
                }
                
                $validationResults[$soNumber] = $soValidation;
            }
            
            // Jika ada error pada validasi, mark all as failed dan STOP
            if ($hasAnyError) {
                foreach ($validationResults as $soNumber => $soValidation) {
                    if (!$soValidation['valid']) {
                        $errorMessage = 'Validasi gagal: ' . implode('; ', $soValidation['errors']);
                        
                        // Mark all rows as failed
                        foreach ($soValidation['rows'] as $row) {
                            $row->update([
                                'upload_status' => 'failed',
                                'upload_message' => $errorMessage,
                            ]);
                        }
                        
                        $results['failed'] += count($soValidation['rows']);
                        $results['errors'][] = [
                            'so_number' => $soNumber,
                            'error' => implode('; ', $soValidation['errors']),
                        ];
                    }
                }
                
                return [
                    'success' => false,
                    'error' => 'Validasi gagal untuk ' . count(array_filter($validationResults, fn($v) => !$v['valid'])) . ' SO. Tidak ada data yang dikirim ke SQL Server.',
                ] + $results;
            }
            
            // ===================================================================
            // STEP 2: SEMUA VALIDASI LULUS - MULAI SYNC KE SQL SERVER
            // ===================================================================
            
            // Generate import_batch code: BATCH-YYMMDD-XXXX
            $importBatch = $this->generateImportBatch();
            
            foreach ($groupedBySoNumber as $soNumber => $rows) {
                try {
                    // Get first row for HEAD data
                    $firstRow = $rows->first();
                    
                    // Get the single retailer code for this SO (already validated)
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
                        Log::info("SO Sync - Updating existing HEAD", [
                            'so_number' => $soNumber,
                            'order_code_h' => $orderCodeH,
                            'total_order_amt' => $totalOrderAmt,
                        ]);
                        $existingHead->update([
                            'rec_userupdate' => $username,
                            'rec_dateupdate' => $now,
                            'order_total_call' => $totalOrderAmt,
                        ]);
                    } else {
                        // Create HEAD record in SQL Server
                        $headData = [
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
                            'import_batch' => $importBatch,
                        ];
                        Log::info("SO Sync - Creating HEAD", $headData);
                        OrdertakeSalesH::create($headData);
                        $results['heads_created']++;
                    }
                    
                    // Group rows by preferred_unit_bisnis to create 1 DETAIL per business unit
                    $rowsByBusinessUnit = $rows->groupBy('preferred_unit_bisnis');
                    $detailIndex = $this->getNextDetailIndex($forcedAreaCode, $orderCodeH);
                    
                    // Get latitude, longitude from tgu_ms_retailer (once for all DETAILs)
                    // Payment method sudah di-cache di so_heads.payment_method (format: 0=Cash, 12=Credit)
                    $latitude = '0';
                    $longitude = '0';
                    $paymentMethod = $firstRow->payment_method ?? 0; // Ambil dari so_heads, default Cash (0=Cash, 12=Credit)
                    
                    if (!empty($retailerCode)) {
                        try {
                            $retailer = \App\Models\SqlServer\Retailer::where('code', $retailerCode)->first();
                            if ($retailer) {
                                $latitude = $retailer->latitude ?? '0';
                                $longitude = $retailer->longitude ?? '0';
                                
                                // Jika payment_method belum di-set di so_heads, ambil dari retailer
                                if (empty($firstRow->payment_method)) {
                                    $storeType = $retailer->store_type ?? 'Cash';
                                    $paymentMethod = ($storeType === 'Credit') ? 12 : 0; // 0=Cash, 12=Credit (terms)
                                }
                            }
                        } catch (\Throwable $e) {
                            // Use default values
                            Log::warning("SO Sync - Failed to get retailer data: " . $e->getMessage());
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
                                Log::info("SO Sync - Using existing DETAIL", [
                                    'so_number' => $soNumber,
                                    'order_code_h' => $orderCodeH,
                                    'order_code_d' => $orderCodeD,
                                    'business_unit' => $businessUnitStr,
                                ]);
                            } else {
                                // Create new DETAIL for this business unit in SQL Server
                                $orderCodeD = $this->generateOrderCodeD($forcedAreaCode, $orderCodeH, $detailIndex);
                                $detailData = [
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
                                    'order_payment_method' => $paymentMethod, // 0 = Cash, 12 = Credit (terms)
                                    'order_business_unit' => $businessUnitStr,
                                ];
                                Log::info("SO Sync - Creating DETAIL", $detailData);
                                OrdertakeSalesD::create($detailData);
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
                                        // Get price from TGU_ms_product_price based on SKU and Branch
                                        $skuCode = $row->principal_stock_keeping_unit ?? '';
                                        $orderQty = (int) ($row->order_quantity ?? 0);
                                        
                                        // Debug: Log qty value
                                        \Illuminate\Support\Facades\Log::info("Product sync - SKU: {$skuCode}, order_quantity from CSV: " . ($row->order_quantity ?? 'NULL') . ", parsed orderQty: {$orderQty}");
                                        
                                        // Lookup price from ProductPrice (latest by rec_dateupdate)
                                        $pricePerPcs = 0;
                                        try {
                                            // Log lookup attempt
                                            \Illuminate\Support\Facades\Log::info("Price lookup for SKU: {$skuCode}, Branch: {$forcedAreaCode}");
                                            
                                            // Get latest price by rec_dateupdate for SKU + Branch
                                            $productPrice = \App\Models\SqlServer\ProductPrice::getLatestPrice($skuCode, $forcedAreaCode);
                                            
                                            if ($productPrice) {
                                                $pricePerPcs = (float) ($productPrice->Price_pcs ?? 0);
                                                \Illuminate\Support\Facades\Log::info("Price found: {$pricePerPcs}");
                                            } else {
                                                \Illuminate\Support\Facades\Log::warning("No price found for SKU: {$skuCode}, Branch: {$forcedAreaCode}");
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
                                        
                                        // Create PRODUCT record in SQL Server
                                        $productData = [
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
                                            'order_price_crd' => $pricePerPcs, // Sama dengan order_price
                                            'order_ms_status_order' => '1',
                                            'order_total_value_after_disc_ppn' => $totalAfterDiscPpn,
                                            'discount_percent' => $discountPercent,
                                            'ppn_value' => $ppnPercent,
                                            'discount_val' => $discountVal,
                                            'ppn_val' => $ppnVal,
                                        ];
                                        Log::info("SO Sync - Creating PRODUCT", $productData);
                                        OrdertakeProdD::create($productData);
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
            
            // Process approval check for successfully synced rows
            $syncedRows = $soHeads->filter(fn($row) => $row->upload_status === 'sent');
            if ($syncedRows->isNotEmpty()) {
                $approvalStats = $this->processApprovalAfterSync($syncedRows);
                $results['approval_stats'] = $approvalStats;
                
                Log::info('Approval processing completed', $approvalStats);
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
     * Format: TransOrder-{rec_areacode}-{YYMMDD}-{head_number}-{Number}
     * Example: TransOrder-TGU0011-260126-0027-0002
     */
    protected function generateOrderCodeD(string $areaCode, string $orderCodeH, int $index): string
    {
        $yearMonthDay = now()->format('ymd'); // YYMMDD format
        
        // Extract head number from order_code_h (e.g., TGU0008-TOr-202602-0001 -> 0001)
        $headParts = explode('-', $orderCodeH);
        $headNumber = end($headParts);
        
        return "TransOrder-{$areaCode}-{$yearMonthDay}-{$headNumber}-" . str_pad($index, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Get next detail index for generating order_code_d
     */
    protected function getNextDetailIndex(string $areaCode, string $orderCodeH): int
    {
        $yearMonthDay = now()->format('ymd'); // YYMMDD format
        
        // Extract head number from order_code_h
        $headParts = explode('-', $orderCodeH);
        $headNumber = end($headParts);
        
        $prefix = "TransOrder-{$areaCode}-{$yearMonthDay}-{$headNumber}-";
        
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
     * Generate unique import_batch code
     * Format: BATCH-YYMMDD-XXXX
     */
    protected function generateImportBatch(): string
    {
        $dateCode = now()->format('ymd');
        $prefix = "BATCH-{$dateCode}-";
        
        // Find last batch number for today
        $lastBatch = OrdertakeSalesH::where('import_batch', 'like', $prefix . '%')
            ->orderBy('import_batch', 'desc')
            ->first();
        
        if ($lastBatch && $lastBatch->import_batch) {
            $parts = explode('-', $lastBatch->import_batch);
            $lastNumber = (int) end($parts);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }
        
        return $prefix . str_pad($newNumber, 4, '0', STR_PAD_LEFT);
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

    /**
     * Process approval check after successful sync
     * 
     * @param Collection $syncedRows Collection of SoHead records
     * @return array Stats about approvals created
     */
    public function processApprovalAfterSync(Collection $syncedRows): array
    {
        $stats = [
            'total_so' => 0,
            'needs_approval' => 0,
            'auto_approved' => 0,
            'approvals_created' => 0,
            'errors' => [],
        ];

        if ($syncedRows->isEmpty()) {
            return $stats;
        }

        // Group by so_number untuk process per SO
        $bySoNumber = $syncedRows->groupBy('so_number');
        $stats['total_so'] = $bySoNumber->count();

        $approvalService = app(SoApprovalService::class);

        foreach ($bySoNumber as $soNumber => $rows) {
            try {
                $firstRow = $rows->first();
                $retailerCode = $firstRow->retailer_code;
                
                // Get credit info from retailer
                $creditInfo = $this->getRetailerCreditInfo($retailerCode);
                
                // Build SO data for approval (so_value will be calculated from RCM prices)
                $soData = [
                    'so_number' => $soNumber,
                    'so_code' => $soNumber,
                    'so_date' => $firstRow->so_date,
                    'retailer_code' => $retailerCode,
                    'retailer_name' => $firstRow->business_name ?? $firstRow->name ?? 'Unknown',
                    'area_code' => $firstRow->rec_areacode,
                    'branch_code' => $firstRow->rec_areacode,
                    'so_value' => 0, // Will be calculated from RCM prices below
                    'credit_limit' => $creditInfo['credit_limit'],
                    'current_ar' => $creditInfo['current_ar'],
                    'source_system' => SoApproval::SOURCE_SO_IMPORT,
                ];
                
                // ALL SOs need approval - no auto-approve
                $stats['needs_approval']++;
                
                // Build items array with prices from SQL Server (same as sync to RCM)
                $items = [];
                $totalValueFromRcm = 0;
                
                foreach ($rows as $idx => $row) {
                    $skuCode = $row->principal_stock_keeping_unit ?? '';
                    $orderQty = (int) ($row->order_quantity ?? 0);
                    $discountPercent = (float) ($row->invoice_discount ?? 0);
                    
                    // Get price from SQL Server ProductPrice (same as sync logic)
                    $pricePerPcs = 0;
                    try {
                        $productPrice = \App\Models\SqlServer\ProductPrice::getLatestPrice($skuCode, $firstRow->rec_areacode ?? '');
                        if ($productPrice) {
                            $pricePerPcs = (float) ($productPrice->Price_pcs ?? 0);
                        }
                    } catch (\Throwable $e) {
                        // Fallback to CSV price if SQL Server unavailable
                        $pricePerPcs = $orderQty > 0 ? ($row->order_amt ?? 0) / $orderQty : 0;
                        Log::warning("Price lookup failed for SKU {$skuCode}, using CSV price: {$pricePerPcs}");
                    }
                    
                    // Calculate line value (same formula as sync)
                    $orderPrice = $pricePerPcs * $orderQty;
                    $discountVal = $orderPrice * ($discountPercent / 100);
                    $lineValue = $orderPrice - $discountVal;
                    
                    $totalValueFromRcm += $lineValue;
                    
                    $items[] = [
                        'line_number' => $idx + 1,
                        'sku_code' => $skuCode,
                        'sku_name' => $row->description ?? '',
                        'uom' => 'PCS',
                        'qty_order' => $orderQty,
                        'unit_price' => $pricePerPcs,
                        'discount_percent' => $discountPercent,
                        'line_total' => $lineValue,
                    ];
                }
                
                // Update so_value with calculated value from RCM prices
                $soData['so_value'] = $totalValueFromRcm;
                
                // Check credit limit info AFTER calculating real price
                $approvalCheck = $approvalService->checkSoRequiresApproval($soData);
                $isOverCredit = $approvalCheck && $approvalCheck['requires_approval'];
                try {
                    $approval = $approvalService->createApprovalFromSoAlways($soData, $items, $isOverCredit);
                    $stats['approvals_created']++;
                    
                    // Update so_heads with approval info
                    $rows->each(function ($row) use ($approval) {
                        $row->update([
                            'approval_status' => SoHead::APPROVAL_PENDING_APPROVAL,
                            'so_approval_id' => $approval->id,
                        ]);
                    });
                    
                    Log::info("SO {$soNumber} sent to approval queue", [
                        'approval_code' => $approval->approval_code,
                        'is_over_credit' => $isOverCredit,
                        'over_limit_percent' => $approvalCheck['over_limit_percent'] ?? 0,
                    ]);
                    
                } catch (\Exception $e) {
                    // If approval creation fails, mark as sent but log error
                    $stats['errors'][] = [
                        'so_number' => $soNumber,
                        'error' => 'Failed to create approval: ' . $e->getMessage(),
                    ];
                    
                    // Mark as pending_approval even if record creation failed
                    $rows->each(function ($row) {
                        $row->update([
                            'approval_status' => SoHead::APPROVAL_PENDING_APPROVAL,
                        ]);
                    });
                    
                    Log::error("Failed to create approval for SO {$soNumber}: " . $e->getMessage());
                }
                
            } catch (\Exception $e) {
                $stats['errors'][] = [
                    'so_number' => $soNumber,
                    'error' => $e->getMessage(),
                ];
                
                Log::error("Error processing approval for SO {$soNumber}: " . $e->getMessage());
            }
        }

        return $stats;
    }

    /**
     * Get credit information for retailer
     */
    protected function getRetailerCreditInfo(string $retailerCode): array
    {
        $creditLimit = 0;
        $currentAr = 0;
        
        try {
            // Get credit_limit from tgu_ms_retailer
            $retailer = \App\Models\SqlServer\Retailer::where('code', $retailerCode)->first();
            
            if ($retailer) {
                $creditLimit = (float) ($retailer->credit_limit ?? 0);
            }
            
            // Get current AR (outstanding) from tgu_tr_invoice_d
            // EXCLUDE invoice yang sudah lunas di tabel TGU_tr_invoice_d_driver (inv_remarks contains 'lunas')
            $invoices = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_d')
                ->where('inv_retailer_code', $retailerCode)
                ->where('inv_statuspay', '01')
                ->whereRaw('(inv_value - ISNULL(inv_valuepay, 0)) > 0')
                ->select(['inv_code', 'inv_value', 'inv_valuepay'])
                ->get();
            
            // Filter out invoices that are marked "lunas" in Driver table
            $totalOutstanding = 0;
            foreach ($invoices as $inv) {
                // Check if invoice is marked "lunas" in TGU_tr_invoice_d_driver table
                $driver = DB::connection('sqlsrv_tgu')
                    ->table('TGU_tr_invoice_d_driver')
                    ->where('inv_code', $inv->inv_code)
                    ->select('inv_remarks')
                    ->first();
                
                // Skip if marked as "lunas" in Driver
                if ($driver && $driver->inv_remarks && stripos($driver->inv_remarks, 'lunas') !== false) {
                    continue;
                }
                
                $totalOutstanding += ($inv->inv_value - ($inv->inv_valuepay ?? 0));
            }
            
            $currentAr = $totalOutstanding;
            
        } catch (\Exception $e) {
            Log::warning("Failed to get credit info for retailer {$retailerCode}: " . $e->getMessage());
        }
        
        return [
            'credit_limit' => $creditLimit,
            'current_ar' => $currentAr,
            'available_limit' => max(0, $creditLimit - $currentAr),
        ];
    }
}