<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockSummary;
use App\Models\StockSyncLog;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StockSyncService
{
    protected ?StockSyncLog $currentLog = null;
    protected array $warehouseMapping = [];
    protected array $productMapping = [];

    /**
     * Run a full sync from RCM.
     */
    public function fullSync(string $triggeredBy = 'scheduler'): StockSyncLog
    {
        // Check if sync is already running
        if (StockSyncLog::isSyncRunning()) {
            throw new \RuntimeException('A sync is already in progress');
        }

        // Start log
        $this->currentLog = StockSyncLog::startSync('full', $triggeredBy);

        try {
            // Load mappings
            $this->loadMappings();

            // Sync products first
            $this->syncProducts();

            // Sync stock
            $this->syncStock();

            Log::info('Stock sync completed successfully', [
                'log_id' => $this->currentLog->id,
            ]);

            return $this->currentLog;
        } catch (\Exception $e) {
            $this->currentLog->markFailed($e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            Log::error('Stock sync failed', [
                'log_id' => $this->currentLog->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Load warehouse and product mappings.
     */
    protected function loadMappings(): void
    {
        // Load warehouse mapping (RCM code => warehouse_id)
        $this->warehouseMapping = Warehouse::getRcmCodeMapping();

        // Load existing products (sku_code => product_id)
        $this->productMapping = Product::pluck('id', 'sku_code')->toArray();
    }

    /**
     * Sync products from RCM.
     */
    protected function syncProducts(): void
    {
        Log::info('Starting product sync...');

        $products = DB::connection('sqlsrv_tgu')
            ->select("
                SELECT 
                    SKU_Business as sku_code,
                    SKU_description,
                    SKU_Hargajual_pcs as price_pcs,
                    SKU_Hargajual_ctn as price_ctn,
                    SKU_convertpcs as pcs_per_ctn,
                    rec_status
                FROM tgu_ms_product_Business
                WHERE rec_status = '1'
                  AND SKU_Business IS NOT NULL
                  AND SKU_Business != ''
            ");

        $created = 0;
        $updated = 0;

        foreach ($products as $product) {
            $existing = Product::where('sku_code', $product->sku_code)->first();
            
            // Parse pcs_per_ctn from text like "24 PC / CTN"
            $pcsPerCtn = 1;
            if ($product->pcs_per_ctn) {
                if (preg_match('/(\d+)/', $product->pcs_per_ctn, $matches)) {
                    $pcsPerCtn = (int) $matches[1];
                }
            }

            if ($existing) {
                $existing->update([
                    'sku_description' => $product->SKU_description,
                    'price_pcs' => $product->price_pcs ?? 0,
                    'price_ctn' => $product->price_ctn ?? 0,
                    'pcs_per_ctn' => $pcsPerCtn,
                    'is_active' => $product->rec_status === '1',
                    'last_sync_at' => now(),
                    'rcm_rec_status' => $product->rec_status,
                ]);
                $updated++;
            } else {
                Product::create([
                    'sku_code' => $product->sku_code,
                    'sku_description' => $product->SKU_description,
                    'price_pcs' => $product->price_pcs ?? 0,
                    'price_ctn' => $product->price_ctn ?? 0,
                    'pcs_per_ctn' => $pcsPerCtn,
                    'is_active' => $product->rec_status === '1',
                    'last_sync_at' => now(),
                    'rcm_rec_status' => $product->rec_status,
                ]);
                $created++;
            }

            // Update mapping
            if (!$existing) {
                $this->productMapping[$product->sku_code] = Product::where('sku_code', $product->sku_code)->value('id');
            }
        }

        Log::info("Product sync completed: {$created} created, {$updated} updated");

        $this->currentLog->addMetadata([
            'products_created' => $created,
            'products_updated' => $updated,
        ]);
    }

    /**
     * Sync stock from RCM.
     * Uses Stock_akhir from latest record per rack (same method as DirectStockQueryService)
     */
    protected function syncStock(): void
    {
        Log::info('Starting stock sync...');

        // Fetch aggregated stock from RCM using Stock_akhir method
        // GROUP BY rec_areacode (1 SKU per area_code)
        // JOIN ms_cabang to get area name
        $stockData = DB::connection('sqlsrv_tgu')
            ->select("
                SELECT 
                    sub.ms_product_business_order_code as sku_code,
                    sub.rec_areacode as area_code,
                    MAX(ISNULL(cab.cab_desc, sub.rec_areacode)) as area_name,
                    MAX(sub.rec_comcode) as rec_comcode,
                    SUM(sub.Stock_akhir) as current_stock,
                    SUM(sub.qty_expired) as qty_expired,
                    SUM(sub.qty_expiring_soon) as qty_expiring_soon
                FROM (
                    SELECT
                        rack.ms_product_business_order_code,
                        rack.rec_areacode,
                        rack.rec_comcode,
                        rack.ms_rack_code,
                        rack.Stock_akhir,
                        CASE WHEN rack.exp_date_in < GETDATE() AND rack.Stock_akhir > 0
                            THEN rack.Stock_akhir ELSE 0 END as qty_expired,
                        CASE WHEN rack.exp_date_in BETWEEN GETDATE() AND DATEADD(month, 3, GETDATE()) AND rack.Stock_akhir > 0
                            THEN rack.Stock_akhir ELSE 0 END as qty_expiring_soon,
                        ROW_NUMBER() OVER (
                            PARTITION BY rack.ms_product_business_order_code, rack.rec_areacode, rack.ms_rack_code
                            ORDER BY rack.rec_dateupdate DESC
                        ) AS RN
                    FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                    WHERE rack.rec_status = '1'
                      AND rack.ms_product_business_order_code IS NOT NULL
                      AND rack.ms_product_business_order_code != ''
                      AND rack.ms_product_business_order_code NOT IN ('0', 'NONE', 'NULL', '-')
                      AND LTRIM(RTRIM(rack.ms_product_business_order_code)) != ''
                      AND rack.ms_rack_code NOT LIKE '%Transit%'
                ) sub
                LEFT JOIN ms_cabang cab ON sub.rec_areacode = cab.cab_code
                WHERE sub.RN = 1 AND sub.Stock_akhir > 0
                GROUP BY sub.ms_product_business_order_code, sub.rec_areacode
            ");

        $this->currentLog->markRunning(count($stockData));

        $created = 0;
        $updated = 0;
        $skipped = 0;

        foreach ($stockData as $stock) {
            // Find warehouse_id from mapping using rec_comcode
            $warehouseId = $this->warehouseMapping[$stock->rec_comcode] ?? null;
            if (!$warehouseId) {
                $skipped++;
                continue;
            }

            // Find or create product (using SKU Business)
            $productId = $this->productMapping[$stock->sku_code] ?? null;
            if (!$productId) {
                // Use firstOrCreate to handle duplicate SKU gracefully
                $product = Product::firstOrCreate(
                    ['sku_code' => $stock->sku_code],
                    [
                        'sku_description' => 'Unknown - from stock sync',
                        'is_active' => true,
                        'last_sync_at' => now(),
                    ]
                );
                $productId = $product->id;
                $this->productMapping[$stock->sku_code] = $productId;
            }

            // Find warehouse code for denormalization
            $warehouse = Warehouse::find($warehouseId);
            $warehouseCode = $warehouse?->code ?? $stock->rec_comcode;

            // Upsert stock summary - key by product_id + area_code
            $existing = StockSummary::where('product_id', $productId)
                ->where('area_code', $stock->area_code)
                ->first();

            if ($existing) {
                $existing->update([
                    'warehouse_id' => $warehouseId,
                    'warehouse_code' => $warehouseCode,
                    'area_name' => $stock->area_name,
                    'current_stock' => $stock->current_stock ?? 0,
                    'qty_expired' => $stock->qty_expired ?? 0,
                    'qty_expiring_soon' => $stock->qty_expiring_soon ?? 0,
                    'last_sync_at' => now(),
                ]);
                $updated++;
            } else {
                StockSummary::create([
                    'product_id' => $productId,
                    'warehouse_id' => $warehouseId,
                    'product_code' => $stock->sku_code,
                    'warehouse_code' => $warehouseCode,
                    'area_code' => $stock->area_code,
                    'area_name' => $stock->area_name,
                    'current_stock' => $stock->current_stock ?? 0,
                    'reserved_stock' => 0,
                    'qty_expired' => $stock->qty_expired ?? 0,
                    'qty_expiring_soon' => $stock->qty_expiring_soon ?? 0,
                    'last_sync_at' => now(),
                    'sync_source' => 'rcm',
                ]);
                $created++;
            }
        }

        $this->currentLog->markCompleted($created, $updated, $skipped);

        Log::info("Stock sync completed: {$created} created, {$updated} updated, {$skipped} skipped");
    }

    /**
     * Get stock for SO validation.
     * This is the main method that SO Approval will use.
     */
    public static function getStockForValidation(array $productCodes, string $warehouseCode): array
    {
        return StockSummary::whereIn('product_code', $productCodes)
            ->where('warehouse_code', $warehouseCode)
            ->get()
            ->mapWithKeys(function ($stock) {
                return [
                    $stock->product_code => [
                        'current_stock' => (float) $stock->current_stock,
                        'reserved_stock' => (float) $stock->reserved_stock,
                        'available_stock' => (float) $stock->available_stock,
                        'is_low_stock' => $stock->is_low_stock,
                        'last_sync_at' => $stock->last_sync_at?->toIso8601String(),
                    ],
                ];
            })
            ->toArray();
    }

    /**
     * Check if single product has enough stock.
     */
    public static function hasAvailableStock(string $productCode, string $warehouseCode, float $quantity): bool
    {
        $stock = StockSummary::where('product_code', $productCode)
            ->where('warehouse_code', $warehouseCode)
            ->first();

        if (!$stock) {
            return false;
        }

        return $stock->available_stock >= $quantity;
    }

    /**
     * Reserve stock for pending SO.
     */
    public static function reserveStock(string $productCode, string $warehouseCode, float $quantity): bool
    {
        $stock = StockSummary::where('product_code', $productCode)
            ->where('warehouse_code', $warehouseCode)
            ->first();

        if (!$stock) {
            return false;
        }

        return $stock->reserveStock($quantity);
    }

    /**
     * Release reserved stock.
     */
    public static function releaseReservedStock(string $productCode, string $warehouseCode, float $quantity): void
    {
        $stock = StockSummary::where('product_code', $productCode)
            ->where('warehouse_code', $warehouseCode)
            ->first();

        $stock?->releaseReservedStock($quantity);
    }

    /**
     * Get last sync info.
     */
    public static function getLastSyncInfo(): array
    {
        $lastSync = StockSyncLog::getLastSuccessfulSync();

        return [
            'last_sync_at' => $lastSync?->completed_at?->toIso8601String(),
            'last_sync_ago' => $lastSync?->completed_at?->diffForHumans(),
            'records_synced' => $lastSync?->records_updated + $lastSync?->records_created,
            'duration' => $lastSync?->formatted_duration,
            'is_stale' => $lastSync ? $lastSync->completed_at->lt(now()->subHours(1)) : true,
        ];
    }
}
