<?php

namespace App\Services;

use App\Models\VendorSalesOrderH;
use App\Models\VendorSalesOrderD;
use App\Models\SqlServer\Retailer;
use App\Models\SqlServer\MsCabang;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

/**
 * Service untuk validasi Vendor Sales Order
 * Mengecek: Retailer, Business Name, Stock, Gantungan (AR)
 */
class VendorSoValidationService
{
    /**
     * Cache TTL in seconds
     */
    protected const CACHE_TTL = 300; // 5 minutes

    /**
     * Validate a single Vendor SO
     */
    public function validateSingle(VendorSalesOrderH $so): array
    {
        $errors = [];
        $updates = [];

        // 1. Validate Retailer
        $retailerResult = $this->validateRetailer($so);
        $updates = array_merge($updates, $retailerResult['updates']);
        if (!empty($retailerResult['errors'])) {
            $errors = array_merge($errors, $retailerResult['errors']);
        }

        // 2. Validate Gantungan (AR) - only if retailer valid
        if ($retailerResult['updates']['is_retailer_valid'] ?? false) {
            $gantunganResult = $this->validateGantungan($so);
            $updates = array_merge($updates, $gantunganResult['updates']);
        }

        // 3. Validate Stock - only if area is set
        if ($so->rec_areacode) {
            $stockResult = $this->validateStock($so);
            $updates = array_merge($updates, $stockResult['updates']);
            if (!empty($stockResult['errors'])) {
                $errors = array_merge($errors, $stockResult['errors']);
            }
        }
        
        // 4. Validate Duplicate SKU by Product Name
        $duplicateSkuResult = $this->validateDuplicateSku($so);
        $updates = array_merge($updates, $duplicateSkuResult['updates']);
        // Note: Duplicate SKU is warning, not error - tidak block generate invoice

        // 5. Validate Deprecated SKU (dari master SKU Replacement)
        $deprecatedSkuResult = $this->validateDeprecatedSku($so);
        $updates = array_merge($updates, $deprecatedSkuResult['updates']);
        // Note: Deprecated SKU is warning with suggestion, not blocking error

        // Set validation timestamp
        $updates['validated_at'] = now();
        $updates['validation_message'] = empty($errors) ? null : implode('; ', array_unique($errors));

        // Update the record
        $so->update($updates);

        return [
            'success' => empty($errors),
            'errors' => $errors,
            'updates' => $updates,
        ];
    }

    /**
     * Validate batch of Vendor SOs
     */
    public function validateBatch(array $ids): array
    {
        $success = 0;
        $failed = 0;
        $errors = [];

        $records = VendorSalesOrderH::whereIn('id', $ids)->get();

        foreach ($records as $so) {
            $result = $this->validateSingle($so);
            if ($result['success']) {
                $success++;
            } else {
                $failed++;
                $errors[$so->sales_order_number] = $result['errors'];
            }
        }

        return [
            'total' => count($ids),
            'success' => $success,
            'failed' => $failed,
            'errors' => $errors,
        ];
    }

    /**
     * Validate all pending SOs for a user
     */
    public function validateAllPending(int $userId): array
    {
        $ids = VendorSalesOrderH::where('user_id', $userId)
            ->whereNull('validated_at')
            ->pluck('id')
            ->toArray();

        return $this->validateBatch($ids);
    }

    /**
     * Validate retailer code and business name
     */
    protected function validateRetailer(VendorSalesOrderH $so): array
    {
        $updates = [];
        $errors = [];

        if (empty($so->retailer_code)) {
            $updates['is_retailer_valid'] = false;
            $updates['is_business_name_valid'] = false;
            $errors[] = "Retailer code kosong";
            return ['updates' => $updates, 'errors' => $errors];
        }

        try {
            // Cache retailer lookup
            $cacheKey = "retailer_" . md5($so->retailer_code);
            $retailer = Cache::remember($cacheKey, self::CACHE_TTL, function () use ($so) {
                return Retailer::where('code', $so->retailer_code)->first();
            });

            if (!$retailer) {
                $updates['is_retailer_valid'] = false;
                $updates['is_business_name_valid'] = false;
                $updates['rcm_business_name'] = null;
                $errors[] = "Retailer code {$so->retailer_code} tidak ditemukan di RCM";
            } else {
                $updates['is_retailer_valid'] = true;
                
                // Validate business name
                $rcmName = $retailer->business_name ?? $retailer->name ?? '';
                $updates['rcm_business_name'] = $rcmName;
                
                $csvName = strtolower(trim($so->business_name ?? ''));
                $rcmNameLower = strtolower(trim($rcmName));
                
                if ($csvName !== $rcmNameLower) {
                    $updates['is_business_name_valid'] = false;
                    // Not a critical error, just a warning
                } else {
                    $updates['is_business_name_valid'] = true;
                }
            }
        } catch (\Throwable $e) {
            Log::error("VendorSoValidation: Retailer check failed", [
                'so_id' => $so->id,
                'error' => $e->getMessage(),
            ]);
            $errors[] = "Gagal cek retailer: " . $e->getMessage();
        }

        return ['updates' => $updates, 'errors' => $errors];
    }

    /**
     * Validate gantungan (AR/outstanding debt)
     * Logic: Invoice ada di tgu_tr_invoice_h_import tapi TIDAK ada di TGU_tr_invoice_d_driver
     */
    protected function validateGantungan(VendorSalesOrderH $so): array
    {
        $updates = [
            'has_gantungan' => false,
            'gantungan_amount' => 0,
        ];

        if (empty($so->retailer_code)) {
            return ['updates' => $updates, 'errors' => []];
        }

        try {
            // Cache gantungan lookup
            $cacheKey = "gantungan_" . md5($so->retailer_code . '_' . ($so->rec_areacode ?? ''));
            
            $gantunganData = Cache::remember($cacheKey, self::CACHE_TTL, function () use ($so) {
                return $this->getRetailerGantungan($so->retailer_code, $so->rec_areacode);
            });

            $updates['has_gantungan'] = $gantunganData['has_gantungan'];
            $updates['gantungan_amount'] = $gantunganData['total'];

        } catch (\Throwable $e) {
            Log::error("VendorSoValidation: Gantungan check failed", [
                'so_id' => $so->id,
                'error' => $e->getMessage(),
            ]);
        }

        return ['updates' => $updates, 'errors' => []];
    }

    /**
     * Get retailer gantungan from SQL Server
     */
    protected function getRetailerGantungan(string $retailerCode, ?string $branchCode = null): array
    {
        try {
            // Query invoice dari h_import yang tidak ada di driver (gantungan)
            $query = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_h_import as h')
                ->leftJoin('TGU_tr_invoice_d_driver as d', 'h.invoice_number', '=', 'd.inv_invoice_number')
                ->where('h.retailer_code', $retailerCode)
                ->where('h.invoice_date', '>=', '2022-01-01')
                ->whereNull('d.inv_invoice_number'); // Tidak ada di driver = GANTUNGAN

            // Filter berdasarkan branch jika parameter ada
            if ($branchCode) {
                $query->where('h.rec_areacode', $branchCode);
            }

            $total = $query->sum('h.net_value');

            return [
                'has_gantungan' => $total > 0,
                'total' => (float) $total,
            ];
        } catch (\Throwable $e) {
            Log::error('getRetailerGantungan failed: ' . $e->getMessage());
            return [
                'has_gantungan' => false,
                'total' => 0,
            ];
        }
    }

    /**
     * Validate stock for all detail items
     * Updates each detail record with stock info and returns summary for header
     */
    protected function validateStock(VendorSalesOrderH $so): array
    {
        $updates = [
            'is_sku_valid' => true,
            'is_stock_sufficient' => true,
            'valid_sku_count' => 0,
            'invalid_sku_count' => 0,
            'available_stock' => 0,
            'total_qty_ordered' => 0,
        ];
        $errors = [];

        if (!$so->rec_areacode) {
            $updates['is_sku_valid'] = null;
            $updates['is_stock_sufficient'] = null;
            return ['updates' => $updates, 'errors' => ['Area belum dipilih']];
        }

        // Get all detail items
        $details = $so->details()->get();

        if ($details->isEmpty()) {
            $updates['is_sku_valid'] = null;
            return ['updates' => $updates, 'errors' => []];
        }
        
        $totalQtyOrdered = $details->sum(fn($d) => (float) ($d->unit_quantity ?? 0));
        // Klo 0 ga kena validasi cihuy
        if ($totalQtyOrdered == 0) {
            $updates['is_sku_valid'] = null;
            $updates['is_stock_sufficient'] = null;
            $updates['total_qty_ordered'] = 0;
        
            return [
                'updates' => $updates,
                'errors' => []
            ];
        }

       

        try {
            // Get unique SKUs
            $skuCodes = $details->pluck('stock_keeping_unit')->unique()->filter();

            if ($skuCodes->isEmpty()) {
                return ['updates' => $updates, 'errors' => []];
            }

            // Build SKU list for query
            $skuList = $skuCodes->map(fn($v) => "'" . str_replace("'", "''", $v) . "'")->implode(',');
            $areaCode = $so->rec_areacode;
            $unitBisnis = $so->preferred_unit_bisnis ?? 'Heinz'; // Default ke Heinz jika null

            // 1. Check SKU existence from ProductBusiness (master data)
            // Filter berdasarkan kolom Business untuk memastikan SKU sesuai dengan unit bisnis yang dipilih
            $query = DB::connection('sqlsrv_tgu')
                ->table('tgu_ms_product_Business')
                ->whereIn('SKU_Business', $skuCodes);
            
            // Filter berdasarkan unit bisnis jika tersedia
            if ($unitBisnis) {
                $query->where('Business', $unitBisnis);
            }
            
            $validSkusInMaster = collect($query->pluck('SKU_Business'))
                ->map(fn($v) => strtolower(trim($v)))
                ->keyBy(fn($v) => $v);

            // 2. Query stock dari temp_stock_sku - ambil record terbaru per SKU
            // Filter berdasarkan unit bisnis yang dipilih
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

            $stockData = collect(DB::connection('sqlsrv_tgu')->select($sql))
                ->keyBy(fn($item) => strtolower(trim($item->sku_order)));

            $validCount = 0;
            $invalidCount = 0;
            $totalStock = 0;
            $totalQtyOrdered = 0;
            $insufficientCount = 0;
            $invalidSkus = [];
            $insufficientSkus = [];

            // Update each detail record with stock info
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

                // Check if SKU exists in master (ProductBusiness)
                $existsInMaster = $validSkusInMaster->has($sku);
                
                // Get stock data from temp_stock_sku
                $stockRecord = $stockData->get($sku);
                $stock = $stockRecord ? (float) $stockRecord->stock_akhir : 0;
                $totalStock += $stock;

                // SKU valid HANYA jika ada di master ProductBusiness
                $isSkuValid = $existsInMaster;
                
                // Stock sufficient jika stock >= qty ordered
                $isStockSufficient = $stock >= $qtyOrdered;

                // Update detail record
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
            $updates['is_stock_sufficient'] = $insufficientCount === 0 && $totalStock >= $totalQtyOrdered;
            $updates['is_stock_valid'] = $updates['is_stock_sufficient'];

            if ($invalidCount > 0 && $totalQtyOrdered == 0) {
                $errors[] = "SKU tidak ditemukan di master produk: " . implode(', ', array_slice($invalidSkus, 0, 5));
            }
            if ($insufficientCount > 0) {
                $errors[] = "Stok kurang: " . implode(', ', array_slice($insufficientSkus, 0, 5));
            }

        } catch (\Throwable $e) {
            Log::error("VendorSoValidation: Stock check failed", [
                'so_id' => $so->id,
                'error' => $e->getMessage(),
            ]);
            $errors[] = "Gagal cek stock: " . $e->getMessage();
            $updates['is_sku_valid'] = null;
            $updates['is_stock_sufficient'] = null;
        }

        return ['updates' => $updates, 'errors' => $errors];
    }

    /**
     * Validate Duplicate SKU by Product Name
     * 
     * Deteksi jika ada multiple SKU dengan nama produk yang sama dalam satu SO.
     * Contoh:
     * - SKU 100234 → "INDOMIE GORENG" (SKU lama dari vendor)
     * - SKU 100999 → "INDOMIE GORENG" (SKU baru di master)
     * 
     * Sistem akan flag bahwa ada potential duplicate dan sarankan SKU yang benar.
     */
    public function validateDuplicateSku(VendorSalesOrderH $so): array
    {
        $updates = [];
        $duplicates = [];
        
        try {
            // Get preferred unit bisnis for filtering
            $preferredUnitBisnis = $so->preferred_unit_bisnis ?? 'Heinz';
            
            // Get all details for this SO
            $details = VendorSalesOrderD::where('vendor_sales_order_h_id', $so->id)->get();
            
            if ($details->isEmpty()) {
                return [
                    'updates' => [
                        'has_duplicate_sku_by_name' => false,
                        'duplicate_sku_count' => 0,
                        'duplicate_sku_details' => null,
                    ]
                ];
            }

            $totalQtyOrdered = $details->sum(fn($d) => (float) ($d->unit_quantity ?? 0));

            if ($totalQtyOrdered == 0) {
                return [
                    'updates' => [
                        'has_duplicate_sku_by_name' => false,
                        'duplicate_sku_count' => 0,
                        'duplicate_sku_details' => null,
                    ]
                ];
            }
            
            
            // Build map: SKU => Product Name dari master ProductBusiness
            $skuToProductMap = [];
            $productNameToSkus = [];
            
            foreach ($details as $detail) {
                $sku = $detail->stock_keeping_unit;
                $cacheKey = "product_name_sku_business_" . md5($sku . '_' . $preferredUnitBisnis);
                
                // Get product name from master dengan cache dan filter Business
                $productName = Cache::remember($cacheKey, self::CACHE_TTL, function () use ($sku, $preferredUnitBisnis) {
                    try {
                        $product = \App\Models\SqlServer\ProductBusiness::where('SKU_Business', $sku)
                            ->where('Business', $preferredUnitBisnis)
                            ->first();
                        return $product ? trim($product->SKU_description) : null;
                    } catch (\Throwable $e) {
                        Log::warning("Failed to lookup product for SKU: {$sku}", ['error' => $e->getMessage()]);
                        return null;
                    }
                });
                
                // Store product name in detail for later reference
                $detail->update(['product_name_from_master' => $productName]);
                
                if ($productName) {
                    $skuToProductMap[$sku] = $productName;
                    
                    // Group SKUs by product name
                    if (!isset($productNameToSkus[$productName])) {
                        $productNameToSkus[$productName] = [];
                    }
                    $productNameToSkus[$productName][] = [
                        'sku' => $sku,
                        'detail_id' => $detail->id,
                        'qty' => $detail->unit_quantity,
                    ];
                }
            }
            
            // Detect duplicates: product name yang punya > 1 SKU
            foreach ($productNameToSkus as $productName => $skus) {
                if (count($skus) > 1) {
                    // Ada duplicate! Multiple SKU untuk produk yang sama
                    
                    // Tentukan SKU mana yang "benar" (ambil yang paling banyak dipakai atau yang pertama)
                    $mostUsedSku = collect($skus)->sortByDesc('qty')->first();
                    $suggestedSku = $mostUsedSku['sku'];
                    
                    // Flag semua SKU lain sebagai duplicate
                    foreach ($skus as $skuInfo) {
                        $duplicates[] = [
                            'sku' => $skuInfo['sku'],
                            'product_name' => $productName,
                            'suggested_correct_sku' => $suggestedSku,
                            'qty' => $skuInfo['qty'],
                            'is_suggested' => $skuInfo['sku'] === $suggestedSku,
                        ];
                        
                        // Update detail record
                        if ($skuInfo['sku'] !== $suggestedSku) {
                            VendorSalesOrderD::where('id', $skuInfo['detail_id'])->update([
                                'is_duplicate_sku_by_name' => true,
                                'suggested_correct_sku' => $suggestedSku,
                            ]);
                        }
                    }
                }
            }
            
            // Update header
            $updates['has_duplicate_sku_by_name'] = !empty($duplicates);
            $updates['duplicate_sku_count'] = count($duplicates);
            $updates['duplicate_sku_details'] = !empty($duplicates) ? json_encode($duplicates) : null;
            
        } catch (\Throwable $e) {
            Log::error("Failed to validate duplicate SKU for SO: {$so->sales_order_number}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            $updates['has_duplicate_sku_by_name'] = false;
            $updates['duplicate_sku_count'] = 0;
            $updates['duplicate_sku_details'] = null;
        }
        
        return ['updates' => $updates];
    }

    /**
     * Validate Deprecated SKU
     * 
     * Cek apakah SKU dalam SO termasuk SKU yang sudah tidak aktif/deprecated.
     * Jika deprecated dan ada replacement, berikan saran SKU pengganti.
     */
    public function validateDeprecatedSku(VendorSalesOrderH $so): array
    {
        $updates = [];
        $deprecatedSkus = [];
        
        try {
            // Get preferred unit bisnis for filtering
            $preferredUnitBisnis = $so->preferred_unit_bisnis ?? 'Heinz';
            
            // Get all details for this SO
            $details = VendorSalesOrderD::where('vendor_sales_order_h_id', $so->id)->get();

            if ($details->isEmpty()) {
                return [
                    'updates' => [
                        'has_deprecated_sku' => false,
                        'deprecated_sku_count' => 0,
                        'deprecated_sku_details' => null,
                    ]
                ];
            }

            $totalQtyOrdered = $details->sum(fn($d) => (float) ($d->unit_quantity ?? 0));

            if ($totalQtyOrdered == 0) {
                return [
                    'updates' => [
                        'has_deprecated_sku' => false,
                        'deprecated_sku_count' => 0,
                        'deprecated_sku_details' => null,
                    ]
                ];
            }
            
         
            
            // Get all deprecated SKUs for this business from master
            $deprecatedSkuMap = \App\Models\SkuReplacement::active()
                ->forBusiness($preferredUnitBisnis)
                ->get()
                ->keyBy(fn($item) => strtolower(trim($item->old_sku)));
            
            // Check each detail SKU
            foreach ($details as $detail) {
                $sku = strtolower(trim($detail->stock_keeping_unit ?? ''));
                
                if (empty($sku)) {
                    continue;
                }
                
                // Check if this SKU is deprecated
                if ($deprecatedSkuMap->has($sku)) {
                    $replacement = $deprecatedSkuMap->get($sku);
                    
                    // Get actual product description from ProductBusiness for replacement SKU
                    $replacementDescription = $replacement->new_sku_description;
                    if ($replacement->new_sku) {
                        try {
                            $replacementProduct = \App\Models\SqlServer\ProductBusiness::where('SKU_Business', $replacement->new_sku)
                                ->where('Business', $preferredUnitBisnis)
                                ->first();
                            if ($replacementProduct) {
                                $replacementDescription = $replacementProduct->SKU_description;
                            }
                        } catch (\Throwable $e) {
                            // Use description from SkuReplacement if ProductBusiness lookup fails
                        }
                    }
                    
                    $deprecatedSkus[] = [
                        'sku' => $detail->stock_keeping_unit,
                        'sku_description' => $replacement->old_sku_description,
                        'status' => $replacement->status,
                        'replacement_sku' => $replacement->new_sku,
                        'replacement_description' => $replacementDescription,
                        'reason' => $replacement->reason,
                        'detail_id' => $detail->id,
                    ];
                    
                    // Build validation message
                    $statusLabel = match($replacement->status) {
                        'replaced' => 'digantikan',
                        'discontinued' => 'dihentikan',
                        default => 'tidak aktif'
                    };
                    
                    $validationMessage = "SKU sudah {$statusLabel}";
                    if ($replacement->new_sku) {
                        $validationMessage .= ". Gunakan SKU: {$replacement->new_sku}";
                        if ($replacementDescription) {
                            $validationMessage .= " ({$replacementDescription})";
                        }
                    }
                    
                    // Update detail record
                    $detail->update([
                        'is_deprecated_sku' => true,
                        'replacement_sku' => $replacement->new_sku,
                        'deprecated_sku_message' => $validationMessage,
                    ]);
                } else {
                    // Reset deprecated flag if SKU is not deprecated
                    $detail->update([
                        'is_deprecated_sku' => false,
                        'replacement_sku' => null,
                        'deprecated_sku_message' => null,
                    ]);
                }
            }
            
            // Update header
            $updates['has_deprecated_sku'] = !empty($deprecatedSkus);
            $updates['deprecated_sku_count'] = count($deprecatedSkus);
            $updates['deprecated_sku_details'] = !empty($deprecatedSkus) ? json_encode($deprecatedSkus) : null;
            
        } catch (\Throwable $e) {
            Log::error("Failed to validate deprecated SKU for SO: {$so->sales_order_number}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            $updates['has_deprecated_sku'] = false;
            $updates['deprecated_sku_count'] = 0;
            $updates['deprecated_sku_details'] = null;
        }
        
        return ['updates' => $updates];
    }

    /**
     * Clear validation cache for a retailer
     */
    public function clearCache(string $retailerCode): void
    {
        Cache::forget("retailer_" . md5($retailerCode));
        Cache::forget("gantungan_" . md5($retailerCode . '_'));
    }
}
