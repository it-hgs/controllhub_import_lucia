<?php

namespace App\Services;

use App\Models\SqlServer\DomeLuciaImportDraftH;
use App\Models\SqlServer\DomeLuciaImportDraftD;
use App\Models\SqlServer\Retailer;
use App\Models\SqlServer\ProductBusiness;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * Service untuk validasi Lucia Draft Import di SQL Server
 * 
 * Validasi yang dilakukan:
 * 1. Retailer valid - cek di tgu_ms_retailer
 * 2. SKU valid - cek di tgu_ms_product_Business
 * 3. Stock tersedia - cek di temp_stock_sku
 * 4. Duplicate SO - cek di TGU_tr_ordertake_sales_h
 * 5. Gantungan AR - cek invoice yang belum dibayar
 * 
 * @see \App\Services\VendorSoValidationService Referensi validasi MySQL
 */
class LuciaDraftValidationService
{
    /**
     * Cache TTL in seconds
     */
    protected const CACHE_TTL = 300; // 5 minutes

    /**
     * Minimum order value in Rupiah
     */
    protected const MIN_ORDER_VALUE = 55000;

    /**
     * Validate a single Lucia Draft SO
     */
    public function validateSingle(DomeLuciaImportDraftH $draft): array
    {
        $errors = [];
        $warnings = [];
        $updates = [];

        // 1. Validate Retailer
        $retailerResult = $this->validateRetailer($draft);
        $updates = array_merge($updates, $retailerResult['updates']);
        if (!empty($retailerResult['errors'])) {
            $errors = array_merge($errors, $retailerResult['errors']);
        }

        // 2. Validate Duplicate SO
        $duplicateResult = $this->validateDuplicateSO($draft);
        $updates = array_merge($updates, $duplicateResult['updates']);
        if (!empty($duplicateResult['errors'])) {
            $errors = array_merge($errors, $duplicateResult['errors']);
        }

        // 3. Validate Gantungan (AR) - only if retailer valid
        if ($retailerResult['updates']['is_retailer_valid'] ?? false) {
            $gantunganResult = $this->validateGantungan($draft);
            $updates = array_merge($updates, $gantunganResult['updates']);
            if ($gantunganResult['updates']['has_gantungan'] ?? false) {
                $warnings[] = "Toko memiliki gantungan AR: Rp " . number_format($gantunganResult['updates']['gantungan_amount'] ?? 0);
            }
        }

        // 4. Validate SKU & Stock - only if area is set
        if ($draft->rec_areacode) {
            $stockResult = $this->validateSkuAndStock($draft);
            $updates = array_merge($updates, $stockResult['updates']);
            if (!empty($stockResult['errors'])) {
                $errors = array_merge($errors, $stockResult['errors']);
            }
            if (!empty($stockResult['warnings'])) {
                $warnings = array_merge($warnings, $stockResult['warnings']);
            }
        } else {
            $updates['is_sku_valid'] = null;
            $updates['is_stock_valid'] = null;
            $updates['is_stock_sufficient'] = null;
            $warnings[] = "Area belum dipilih - validasi SKU/Stock dilewati";
        }

        // 5. Validate Minimum Order Value
        $minOrderResult = $this->validateMinimumOrder($draft);
        if (!empty($minOrderResult['errors'])) {
            $errors = array_merge($errors, $minOrderResult['errors']);
        }

        // Set validation timestamp and message
        $updates['validated_at'] = now();
        $updates['validation_message'] = empty($errors) 
            ? (empty($warnings) ? null : implode('; ', array_unique($warnings)))
            : implode('; ', array_unique($errors));

        // Update the record directly via SQL Server connection
        try {
            DomeLuciaImportDraftH::where('id', $draft->id)->update($updates);
            $draft->refresh();
        } catch (\Throwable $e) {
            Log::error('LuciaDraftValidation: Failed to update draft', [
                'draft_id' => $draft->id,
                'error' => $e->getMessage(),
            ]);
        }

        return [
            'success' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings,
            'updates' => $updates,
        ];
    }

    /**
     * Validate batch of Lucia Draft SOs
     */
    public function validateBatch(array $ids): array
    {
        $success = 0;
        $failed = 0;
        $warnings = 0;
        $errors = [];

        $records = DomeLuciaImportDraftH::whereIn('id', $ids)->get();

        foreach ($records as $draft) {
            $result = $this->validateSingle($draft);
            if ($result['success']) {
                $success++;
                if (!empty($result['warnings'])) {
                    $warnings++;
                }
            } else {
                $failed++;
                $errors[$draft->sales_order_number] = $result['errors'];
            }
        }

        return [
            'total' => count($ids),
            'success' => $success,
            'failed' => $failed,
            'with_warnings' => $warnings,
            'errors' => $errors,
        ];
    }

    /**
     * Validate all pending drafts by import batch
     */
    public function validateByBatch(string $importBatch): array
    {
        $ids = DomeLuciaImportDraftH::where('import_batch', $importBatch)
            ->whereNull('validated_at')
            ->pluck('id')
            ->toArray();

        return $this->validateBatch($ids);
    }

    /**
     * Validate all pending drafts by user
     */
    public function validateByUser(int $userId): array
    {
        $ids = DomeLuciaImportDraftH::where('import_user_id', $userId)
            ->whereNull('validated_at')
            ->pluck('id')
            ->toArray();

        return $this->validateBatch($ids);
    }

    /**
     * Validate retailer code exists in RCM
     */
    protected function validateRetailer(DomeLuciaImportDraftH $draft): array
    {
        $updates = [];
        $errors = [];

        if (empty($draft->retailer_code)) {
            $updates['is_retailer_valid'] = false;
            $updates['is_business_name_valid'] = false;
            $errors[] = "Retailer code kosong";
            return ['updates' => $updates, 'errors' => $errors];
        }

        try {
            // Cache retailer lookup
            $cacheKey = "lucia_retailer_" . md5($draft->retailer_code);
            $retailer = Cache::remember($cacheKey, self::CACHE_TTL, function () use ($draft) {
                return Retailer::where('code', $draft->retailer_code)->first();
            });

            if (!$retailer) {
                $updates['is_retailer_valid'] = false;
                $updates['is_business_name_valid'] = false;
                $updates['rcm_business_name'] = null;
                $errors[] = "Retailer code {$draft->retailer_code} tidak ditemukan di RCM";
            } else {
                $updates['is_retailer_valid'] = true;
                
                // Store RCM business name for reference
                $rcmName = $retailer->business_name ?? $retailer->name ?? '';
                $updates['rcm_business_name'] = $rcmName;
                
                // Business name comparison is just a warning, not blocking
                $updates['is_business_name_valid'] = true;
            }
        } catch (\Throwable $e) {
            Log::error("LuciaDraftValidation: Retailer check failed", [
                'draft_id' => $draft->id,
                'error' => $e->getMessage(),
            ]);
            $errors[] = "Gagal cek retailer: " . $e->getMessage();
        }

        return ['updates' => $updates, 'errors' => $errors];
    }

    /**
     * Validate SO is not duplicate in RCM ordertake
     */
    protected function validateDuplicateSO(DomeLuciaImportDraftH $draft): array
    {
        $updates = ['is_duplicate' => false];
        $errors = [];

        if (empty($draft->sales_order_number)) {
            return ['updates' => $updates, 'errors' => $errors];
        }

        try {
            // Check in TGU_tr_ordertake_sales_h
            $existsInRcm = DB::connection('sqlsrv_tgu')
                ->table('TGU_tr_ordertake_sales_h')
                ->where('so_number', $draft->sales_order_number)
                ->exists();

            if ($existsInRcm) {
                $updates['is_duplicate'] = true;
                $errors[] = "SO {$draft->sales_order_number} sudah ada di RCM (duplikat)";
            }

            // Also check in other drafts with same SO number (excluding self)
            $existsInDraft = DomeLuciaImportDraftH::where('sales_order_number', $draft->sales_order_number)
                ->where('id', '!=', $draft->id)
                ->where('sync_status', '!=', 'synced')
                ->exists();

            if ($existsInDraft && !$updates['is_duplicate']) {
                $updates['is_duplicate'] = true;
                $errors[] = "SO {$draft->sales_order_number} duplikat dalam draft lain";
            }

        } catch (\Throwable $e) {
            Log::error("LuciaDraftValidation: Duplicate check failed", [
                'draft_id' => $draft->id,
                'error' => $e->getMessage(),
            ]);
        }

        return ['updates' => $updates, 'errors' => $errors];
    }

    /**
     * Validate gantungan (AR/outstanding invoices)
     * Invoice ada di tgu_tr_invoice_h_import tapi TIDAK ada di TGU_tr_invoice_d_driver
     */
    protected function validateGantungan(DomeLuciaImportDraftH $draft): array
    {
        $updates = [
            'has_gantungan' => false,
            'gantungan_amount' => 0,
        ];

        if (empty($draft->retailer_code)) {
            return ['updates' => $updates, 'errors' => []];
        }

        try {
            // Cache gantungan lookup per retailer
            $cacheKey = "lucia_gantungan_" . md5($draft->retailer_code);
            
            $gantunganData = Cache::remember($cacheKey, self::CACHE_TTL, function () use ($draft) {
                return $this->getRetailerGantungan($draft->retailer_code);
            });

            $updates['has_gantungan'] = $gantunganData['has_gantungan'];
            $updates['gantungan_amount'] = $gantunganData['total'];

        } catch (\Throwable $e) {
            Log::error("LuciaDraftValidation: Gantungan check failed", [
                'draft_id' => $draft->id,
                'error' => $e->getMessage(),
            ]);
        }

        return ['updates' => $updates, 'errors' => []];
    }

    /**
     * Get retailer gantungan from SQL Server
     */
    protected function getRetailerGantungan(string $retailerCode): array
    {
        try {
            // Optimized query with NOT EXISTS (lebih cepat dari LEFT JOIN + NULL)
            $oneYearAgo = now()->subYear()->format('Y-m-d');
            
            $total = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_h_import as h')
                ->where('h.retailer_code', $retailerCode)
                ->where('h.invoice_date', '>=', $oneYearAgo)
                ->whereRaw('NOT EXISTS (
                    SELECT 1 FROM TGU_tr_invoice_d_driver d 
                    WHERE d.inv_invoice_number = h.invoice_number
                )')
                ->sum('h.net_value');

            return [
                'has_gantungan' => $total > 0,
                'total' => (float) $total,
            ];
        } catch (\Throwable $e) {
            Log::error('LuciaDraftValidation: getRetailerGantungan failed: ' . $e->getMessage());
            return [
                'has_gantungan' => false,
                'total' => 0,
            ];
        }
    }

    /**
     * Validate SKU and Stock for all detail items
     */
    protected function validateSkuAndStock(DomeLuciaImportDraftH $draft): array
    {
        $updates = [
            'is_sku_valid' => true,
            'is_stock_valid' => true,
            'is_stock_sufficient' => true,
            'valid_sku_count' => 0,
            'invalid_sku_count' => 0,
            'available_stock' => 0,
            'total_qty_ordered' => 0,
        ];
        $errors = [];
        $warnings = [];

        if (!$draft->rec_areacode) {
            $updates['is_sku_valid'] = null;
            $updates['is_stock_valid'] = null;
            $updates['is_stock_sufficient'] = null;
            return ['updates' => $updates, 'errors' => [], 'warnings' => ['Area belum dipilih']];
        }

        // Get all detail items
        $details = DomeLuciaImportDraftD::where('dome_lucia_import_draft_h_id', $draft->id)->get();

        if ($details->isEmpty()) {
            $updates['is_sku_valid'] = null;
            return ['updates' => $updates, 'errors' => [], 'warnings' => []];
        }

        try {
            // Get unique SKUs
            $skuCodes = $details->pluck('stock_keeping_unit')->unique()->filter();

            if ($skuCodes->isEmpty()) {
                return ['updates' => $updates, 'errors' => [], 'warnings' => []];
            }

            $areaCode = $draft->rec_areacode;
            $unitBisnis = $draft->preferred_unit_bisnis ?? 'Heinz';

            // 1. Check SKU existence from ProductBusiness (master data)
            $validSkusInMaster = $this->getValidSkusFromMaster($skuCodes, $unitBisnis);

            // 2. Get stock data
            $stockData = $this->getStockData($skuCodes, $areaCode, $unitBisnis);

            $validCount = 0;
            $invalidCount = 0;
            $totalStock = 0;
            $totalQtyOrdered = 0;
            $insufficientCount = 0;
            $invalidSkus = [];
            $insufficientSkus = [];

            // Update each detail record
            foreach ($details as $detail) {
                $sku = strtolower(trim($detail->stock_keeping_unit ?? ''));
                $qtyOrdered = (float) ($detail->unit_quantity ?? 0);
                $totalQtyOrdered += $qtyOrdered;

                if (empty($sku)) {
                    $detail->update([
                        'is_sku_valid' => null,
                        'is_stock_available' => null,
                        'available_stock' => null,
                    ]);
                    continue;
                }

                // Check if SKU exists in master
                $existsInMaster = $validSkusInMaster->has($sku);
                
                // Get stock
                $stockRecord = $stockData->get($sku);
                $stock = $stockRecord ? (float) $stockRecord->stock_akhir : 0;
                $totalStock += $stock;

                $isSkuValid = $existsInMaster;
                $isStockSufficient = $stock >= $qtyOrdered;

                // Build validation message
                $validationMessage = null;
                if (!$isSkuValid) {
                    $validationMessage = "SKU tidak ditemukan di master produk";
                } elseif (!$isStockSufficient) {
                    $validationMessage = "Stok kurang: {$stock} < {$qtyOrdered}";
                }

                $detail->update([
                    'is_sku_valid' => $isSkuValid,
                    'is_stock_available' => $isStockSufficient,
                    'available_stock' => $stock,
                    'validation_message' => $validationMessage,
                ]);

                if ($isSkuValid) {
                    $validCount++;
                    if (!$isStockSufficient) {
                        $insufficientCount++;
                        $insufficientSkus[] = "{$detail->stock_keeping_unit} ({$stock}/{$qtyOrdered})";
                    }
                } else {
                    $invalidCount++;
                    $invalidSkus[] = $detail->stock_keeping_unit;
                }
            }

            $updates['valid_sku_count'] = $validCount;
            $updates['invalid_sku_count'] = $invalidCount;
            $updates['available_stock'] = $totalStock;
            $updates['total_qty_ordered'] = $totalQtyOrdered;
            $updates['is_sku_valid'] = $invalidCount === 0;
            $updates['is_stock_valid'] = $insufficientCount === 0;
            $updates['is_stock_sufficient'] = $insufficientCount === 0 && $totalStock >= $totalQtyOrdered;

            if ($invalidCount > 0) {
                $errors[] = "SKU tidak valid: " . implode(', ', array_slice($invalidSkus, 0, 5));
                if (count($invalidSkus) > 5) {
                    $errors[count($errors) - 1] .= " (+". (count($invalidSkus) - 5) ." lainnya)";
                }
            }
            if ($insufficientCount > 0) {
                $warnings[] = "Stok kurang: " . implode(', ', array_slice($insufficientSkus, 0, 5));
                if (count($insufficientSkus) > 5) {
                    $warnings[count($warnings) - 1] .= " (+". (count($insufficientSkus) - 5) ." lainnya)";
                }
            }

        } catch (\Throwable $e) {
            Log::error("LuciaDraftValidation: SKU/Stock check failed", [
                'draft_id' => $draft->id,
                'error' => $e->getMessage(),
            ]);
            $errors[] = "Gagal cek SKU/Stock: " . $e->getMessage();
            $updates['is_sku_valid'] = null;
            $updates['is_stock_valid'] = null;
            $updates['is_stock_sufficient'] = null;
        }

        return ['updates' => $updates, 'errors' => $errors, 'warnings' => $warnings];
    }

    /**
     * Get valid SKUs from master ProductBusiness
     */
    protected function getValidSkusFromMaster(Collection $skuCodes, string $unitBisnis): Collection
    {
        try {
            $query = DB::connection('sqlsrv_tgu')
                ->table('tgu_ms_product_Business')
                ->whereIn('SKU_Business', $skuCodes);
            
            if ($unitBisnis) {
                $query->where('Business', $unitBisnis);
            }
            
            return collect($query->pluck('SKU_Business'))
                ->map(fn($v) => strtolower(trim($v)))
                ->keyBy(fn($v) => $v);
        } catch (\Throwable $e) {
            Log::error('LuciaDraftValidation: getValidSkusFromMaster failed: ' . $e->getMessage());
            return collect();
        }
    }

    /**
     * Get stock data from temp_stock_sku
     */
    protected function getStockData(Collection $skuCodes, string $areaCode, string $unitBisnis): Collection
    {
        try {
            $skuList = $skuCodes->map(fn($v) => "'" . str_replace("'", "''", $v) . "'")->implode(',');
            $unitBisnisEscaped = str_replace("'", "''", $unitBisnis);
            
            $sql = "
                SELECT 
                    sku_order,
                    stock_akhir
                FROM (
                    SELECT 
                        sku_order,
                        stock_akhir,
                        ROW_NUMBER() OVER (
                            PARTITION BY sku_order, areacode, bisnis
                            ORDER BY created_at DESC
                        ) AS RN
                    FROM temp_stock_sku WITH (NOLOCK)
                    WHERE sku_order IN ({$skuList})
                      AND areacode = '{$areaCode}'
                      AND bisnis = '{$unitBisnisEscaped}'
                ) sub
                WHERE sub.RN = 1
            ";

            return collect(DB::connection('sqlsrv_tgu')->select($sql))
                ->keyBy(fn($item) => strtolower(trim($item->sku_order)));
        } catch (\Throwable $e) {
            Log::error('LuciaDraftValidation: getStockData failed: ' . $e->getMessage());
            return collect();
        }
    }

    /**
     * Validate minimum order value
     */
    protected function validateMinimumOrder(DomeLuciaImportDraftH $draft): array
    {
        $errors = [];

        $netValue = (float) ($draft->net_value ?? 0);

        if ($netValue > 0 && $netValue < self::MIN_ORDER_VALUE) {
            $errors[] = "Net value Rp " . number_format($netValue) . " di bawah minimum Rp " . number_format(self::MIN_ORDER_VALUE);
        }

        return ['errors' => $errors];
    }

    /**
     * Get validation summary for a batch
     */
    public function getValidationSummary(string $importBatch): array
    {
        $drafts = DomeLuciaImportDraftH::where('import_batch', $importBatch)->get();

        $summary = [
            'total' => $drafts->count(),
            'validated' => $drafts->whereNotNull('validated_at')->count(),
            'pending' => $drafts->whereNull('validated_at')->count(),
            'retailer_valid' => $drafts->where('is_retailer_valid', true)->count(),
            'retailer_invalid' => $drafts->where('is_retailer_valid', false)->count(),
            'sku_valid' => $drafts->where('is_sku_valid', true)->count(),
            'sku_invalid' => $drafts->where('is_sku_valid', false)->count(),
            'stock_sufficient' => $drafts->where('is_stock_sufficient', true)->count(),
            'stock_insufficient' => $drafts->where('is_stock_sufficient', false)->count(),
            'duplicates' => $drafts->where('is_duplicate', true)->count(),
            'with_gantungan' => $drafts->where('has_gantungan', true)->count(),
            'ready_to_sync' => $drafts->where('is_retailer_valid', true)
                ->where('is_sku_valid', true)
                ->where('is_duplicate', false)
                ->count(),
        ];

        return $summary;
    }
}
