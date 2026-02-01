<?php

namespace App\Jobs;

use App\Services\DirectStockQueryService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Background job to warm Stock Dashboard cache
 * This prevents slow dashboard loading by pre-populating cache
 */
class WarmStockDashboardCache implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Cache TTL in seconds (15 minutes)
    protected int $cacheTtl = 900;

    // Retry configuration
    public int $tries = 2; // Reduced from 3 to 2
    public int $backoff = 60; // Increased from 30 to 60 seconds between retries
    public int $timeout = 300; // 5 minutes max execution time
    public int $maxExceptions = 2; // Stop after 2 exceptions

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $warehouse = 'TGU SUNTER',
        public string $area = ''
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Log::info('WarmStockDashboardCache: Starting cache warm', [
            'warehouse' => $this->warehouse,
            'area' => $this->area
        ]);

        $service = new DirectStockQueryService();
        $warehouseCode = str_starts_with($this->warehouse, 'TGU') ? 'TGU' : $this->warehouse;
        $areaCode = $this->area ?: 'all';
        
        try {
            // 1. Cache Stats
            $this->warmStats($service, $warehouseCode, $areaCode);
            
            // 2. Cache Warehouse Stock
            $this->warmWarehouseStock($service, $warehouseCode, $areaCode);
            
            // 3. Cache Low Stock Items
            $this->warmLowStock($service, $warehouseCode, $areaCode);
            
            // 4. Cache Expiring Items
            $this->warmExpiring($service, $warehouseCode, $areaCode);
            
            // 5. Cache Stock Movements
            $this->warmStockMovements($service, $warehouseCode, $areaCode);
            
            // 6. Cache Top Stock Items
            $this->warmTopStock($service, $warehouseCode, $areaCode);
            
            Log::info('WarmStockDashboardCache: Cache warm completed successfully', [
                'warehouse' => $this->warehouse,
                'area' => $this->area
            ]);
            
        } catch (\Illuminate\Database\QueryException $e) {
            Log::error('WarmStockDashboardCache: Database query failed', [
                'warehouse' => $this->warehouse,
                'area' => $this->area,
                'error' => $e->getMessage(),
                'code' => $e->getCode()
            ]);
            
            // Don't retry on query timeout/connection errors
            if (str_contains($e->getMessage(), 'timeout') || str_contains($e->getMessage(), 'Protocol error')) {
                Log::warning('WarmStockDashboardCache: Skipping retry due to timeout/connection error');
                return; // Don't throw, just fail gracefully
            }
            
            throw $e; // Re-throw for other DB errors to trigger retry
            
        } catch (\Exception $e) {
            Log::error('WarmStockDashboardCache: Cache warm failed', [
                'warehouse' => $this->warehouse,
                'area' => $this->area,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Don't throw on general exceptions - fail gracefully
            // This prevents endless retries
            return;
        }
    }

    protected function warmStats(DirectStockQueryService $service, string $warehouse, string $area): void
    {
        try {
            $cacheKey = "stock_dashboard_stats_{$warehouse}_{$area}";
            
            // getDashboardStats only takes warehouse parameter
            $stats = $service->getDashboardStats($warehouse);
        
            if ($stats && is_array($stats)) {
                Cache::put($cacheKey, [
                    'total_stock' => $stats['total_stock'] ?? 0,
                    'total_sku' => $stats['total_sku'] ?? 0,
                    'low_stock_count' => $stats['low_stock_count'] ?? 0,
                    'expiring_soon_qty' => $stats['expiring_soon_qty'] ?? 0,
                    'total_warehouses' => $stats['total_warehouses'] ?? 0,
                ], $this->cacheTtl);
            }
        } catch (\Exception $e) {
            Log::warning('WarmStockDashboardCache: Failed to warm stats', ['error' => $e->getMessage()]);
            // Continue to next operation even if this fails
        }
    }

    protected function warmWarehouseStock(DirectStockQueryService $service, string $warehouse, string $area): void
    {
        $cacheKey = "stock_dashboard_warehouse_stock_{$warehouse}_{$area}";
        
        // getStockPerWarehouse takes no parameters
        $results = $service->getStockPerWarehouse();
        
        $formatted = array_map(function ($row) {
            return [
                'code' => $row->warehouse_code,
                'name' => $row->warehouse_code,
                'product_count' => $row->product_count,
                'total_stock' => $row->total_stock,
            ];
        }, $results);
        
        Cache::put($cacheKey, $formatted, $this->cacheTtl);
    }

    protected function warmLowStock(DirectStockQueryService $service, string $warehouse, string $area): void
    {
        $cacheKey = "stock_dashboard_low_stock_{$warehouse}_{$area}";
        
        // getLowStockItems(?string $warehouse, int $threshold = 100, int $limit = 10)
        $results = $service->getLowStockItems($warehouse, 100, 10);
        
        $formatted = array_map(function ($row) {
            return [
                'sku' => $row->sku,
                'product_name' => $row->product_name ?? $row->sku,
                'stock' => $row->stock,
                'warehouse' => $row->warehouse_code ?? '-',
            ];
        }, $results);
        
        Cache::put($cacheKey, $formatted, $this->cacheTtl);
    }

    protected function warmExpiring(DirectStockQueryService $service, string $warehouse, string $area): void
    {
        $cacheKey = "stock_dashboard_expiring_{$warehouse}_{$area}";
        
        // getExpiringItems(?string $warehouse, int $limit = 10)
        $results = $service->getExpiringItems($warehouse, 10);
        
        $formatted = array_map(function ($row) {
            return [
                'sku' => $row->sku,
                'product_name' => $row->product_name ?? $row->sku,
                'qty_expiring' => $row->qty_expiring ?? 0,
                'earliest_expiry' => $row->earliest_expiry ?? null,
                'warehouse' => $row->warehouse_code ?? '-',
            ];
        }, $results);
        
        Cache::put($cacheKey, $formatted, $this->cacheTtl);
    }

    protected function warmStockMovements(DirectStockQueryService $service, string $warehouse, string $area): void
    {
        $cacheKey = "stock_dashboard_movements_{$warehouse}_{$area}";
        
        // getMovementSummary(string $warehouse, ?string $startDate = null, ?string $endDate = null)
        $results = $service->getMovementSummary($this->warehouse);
        
        // Handle both Collection and array results
        if ($results instanceof \Illuminate\Support\Collection) {
            $formatted = $results->map(function ($row) {
                return [
                    'type' => $row->movement_type ?? 'UNKNOWN',
                    'count' => $row->transaction_count ?? 0,
                    'total_in' => $row->total_in ?? 0,
                    'total_out' => $row->total_out ?? 0,
                ];
            })->toArray();
        } else {
            $formatted = array_map(function ($row) {
                return [
                    'type' => $row->movement_type ?? 'UNKNOWN',
                    'count' => $row->transaction_count ?? 0,
                    'total_in' => $row->total_in ?? 0,
                    'total_out' => $row->total_out ?? 0,
                ];
            }, $results);
        }
        
        Cache::put($cacheKey, $formatted, $this->cacheTtl);
    }

    protected function warmTopStock(DirectStockQueryService $service, string $warehouse, string $area): void
    {
        $cacheKey = "stock_dashboard_top_stock_{$warehouse}_{$area}";
        
        // getTopStockWithProductNames($warehouse, $area, $limit)
        $areaParam = $area === 'all' ? null : $area;
        $results = $service->getTopStockWithProductNames($warehouse, $areaParam, 20);
        
        $formatted = array_map(function ($row) {
            return [
                'sku' => $row->sku,
                'product_name' => $row->product_name,
                'principal' => $row->principal,
                'stock' => $row->stock,
                'last_updated' => $row->last_updated,
            ];
        }, $results);
        
        Cache::put($cacheKey, $formatted, $this->cacheTtl);
    }

    /**
     * Static method to warm all common warehouse/area combinations
     * Can be called from a scheduled command
     */
    public static function warmAll(): void
    {
        $warehouses = ['TGU SUNTER', 'TGU CAKUNG', 'TGU TANGERANG'];
        
        foreach ($warehouses as $warehouse) {
            // Warm main warehouse (all areas)
            static::dispatch($warehouse, '');
        }
        
        Log::info('WarmStockDashboardCache: Queued cache warm for all warehouses');
    }
}
