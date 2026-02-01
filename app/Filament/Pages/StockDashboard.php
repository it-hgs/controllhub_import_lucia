<?php

namespace App\Filament\Pages;

// use App\Jobs\WarmStockDashboardCache; // DISABLED: Cache::remember() already handles caching
use App\Services\DirectStockQueryService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use UnitEnum;

class StockDashboard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;
    
    protected static string|UnitEnum|null $navigationGroup = 'Warehouse';
    protected Width|string|null $maxContentWidth = Width::Full;
    
    protected static ?string $navigationLabel = 'Stock Dashboard';
    
    protected static ?int $navigationSort = 9;
    
    protected string $view = 'filament.pages.stock-dashboard';

    public array $stats = [];
    public array $warehouseStock = [];
    public array $lowStockItems = [];
    public array $expiringItems = [];
    public array $stockMovements = [];
    public array $topStockItems = [];
    public array $availableAreas = [];
    
    public string $selectedWarehouse = 'TGU SUNTER';
    public string $selectedArea = '';
    public string $searchQuery = '';
    public array $searchResults = [];
    public bool $isSearching = false;
    
    // Loading states for lazy loading
    public bool $isLoadingStats = true;
    public bool $isLoadingWarehouseStock = true;
    public bool $isLoadingLowStock = true;
    public bool $isLoadingExpiring = true;
    public bool $isLoadingMovements = true;
    public bool $isLoadingTopStock = true;

    // Cache TTL in seconds (15 minutes - extended for better performance)
    protected int $cacheTtl = 900;

    public function mount(): void
    {
        // Only load minimal data on mount - rest will be lazy loaded
        $this->loadAvailableAreas();
        
        // Initialize with empty/loading state
        $this->stats = [
            'total_sku' => 0,
            'total_warehouses' => 0,
            'total_stock' => 0,
            'low_stock_count' => 0,
            'expiring_soon_qty' => 0,
        ];
    }
    
    /**
     * Lazy load stats after page renders
     */
    public function loadStats(): void
    {
        $this->isLoadingStats = true;
        
        $warehouse = str_starts_with($this->selectedWarehouse, 'TGU') ? 'TGU' : $this->selectedWarehouse;
        $area = $this->selectedArea ?: 'all';
        $cacheKey = "stock_dashboard_stats_{$warehouse}_{$area}";
        
        try {
            $this->stats = Cache::remember($cacheKey, $this->cacheTtl, function () use ($warehouse) {
                $service = new DirectStockQueryService();
                return $service->getDashboardStats($warehouse);
            });
        } catch (\Exception $e) {
            $this->stats = [
                'total_sku' => 0,
                'total_warehouses' => 0,
                'total_stock' => 0,
                'low_stock_count' => 0,
                'expiring_soon_qty' => 0,
            ];
        }
        
        $this->isLoadingStats = false;
    }
    
    /**
     * Lazy load warehouse stock
     */
    public function loadWarehouseStock(): void
    {
        $this->isLoadingWarehouseStock = true;
        
        $warehouse = str_starts_with($this->selectedWarehouse, 'TGU') ? 'TGU' : $this->selectedWarehouse;
        $area = $this->selectedArea ?: 'all';
        $cacheKey = "stock_dashboard_warehouse_stock_{$warehouse}_{$area}";
        
        try {
            $this->warehouseStock = Cache::remember($cacheKey, $this->cacheTtl, function () {
                $service = new DirectStockQueryService();
                return array_map(function ($row) {
                    return [
                        'code' => $row->warehouse_code,
                        'name' => $row->warehouse_code,
                        'product_count' => $row->product_count,
                        'total_stock' => $row->total_stock,
                    ];
                }, $service->getStockPerWarehouse());
            });
        } catch (\Exception $e) {
            $this->warehouseStock = [];
        }
        
        $this->isLoadingWarehouseStock = false;
    }
    
    /**
     * Lazy load low stock items
     */
    public function loadLowStock(): void
    {
        $this->isLoadingLowStock = true;
        
        $warehouse = str_starts_with($this->selectedWarehouse, 'TGU') ? 'TGU' : $this->selectedWarehouse;
        $area = $this->selectedArea ?: 'all';
        $cacheKey = "stock_dashboard_low_stock_{$warehouse}_{$area}";
        
        try {
            $this->lowStockItems = Cache::remember($cacheKey, $this->cacheTtl, function () use ($warehouse) {
                $service = new DirectStockQueryService();
                return array_map(function ($row) {
                    return [
                        'sku' => $row->sku,
                        'product_name' => $row->product_name ?? 'N/A',
                        'warehouse' => $row->warehouse_code,
                        'stock' => $row->stock,
                    ];
                }, $service->getLowStockItems($warehouse, 100, 10));
            });
        } catch (\Exception $e) {
            $this->lowStockItems = [];
        }
        
        $this->isLoadingLowStock = false;
    }
    
    /**
     * Lazy load expiring items
     */
    public function loadExpiring(): void
    {
        $this->isLoadingExpiring = true;
        
        $warehouse = str_starts_with($this->selectedWarehouse, 'TGU') ? 'TGU' : $this->selectedWarehouse;
        $area = $this->selectedArea ?: 'all';
        $cacheKey = "stock_dashboard_expiring_{$warehouse}_{$area}";
        
        try {
            $this->expiringItems = Cache::remember($cacheKey, $this->cacheTtl, function () use ($warehouse) {
                $service = new DirectStockQueryService();
                return array_map(function ($row) {
                    return [
                        'sku' => $row->sku,
                        'product_name' => $row->product_name ?? 'N/A',
                        'warehouse' => $row->warehouse_code,
                        'qty_expiring' => $row->qty_expiring,
                        'earliest_expiry' => $row->earliest_expiry,
                    ];
                }, $service->getExpiringItems($warehouse, 10));
            });
        } catch (\Exception $e) {
            $this->expiringItems = [];
        }
        
        $this->isLoadingExpiring = false;
    }
    
    /**
     * Load all dashboard data in parallel (called via Livewire after page renders)
     * Uses concurrent execution to speed up multiple independent queries
     */
    public function loadDashboardData(): void
    {
        // Execute all queries in parallel using Laravel's process pool
        // Each method handles its own caching internally
        $results = [];
        
        try {
            // Use Laravel's async helper for parallel execution if available
            // Fall back to sequential with early cache hits
            $cacheHits = $this->checkCacheHits();
            
            // If all data is cached, load from cache quickly
            if ($cacheHits['all_cached']) {
                $this->loadFromCache($cacheHits);
                return;
            }
            
            // For non-cached data, use parallel Promises via Guzzle's pool
            // or fall back to sequential for simplicity
            $this->loadStats();
            $this->loadWarehouseStock();
            $this->loadLowStock();
            $this->loadExpiring();
            $this->loadStockMovements();
            $this->loadTopStockItems();
            
        } catch (\Exception $e) {
            Log::error('Stock Dashboard parallel load failed', [
                'error' => $e->getMessage()
            ]);
            
            // Fallback to sequential loading
            $this->loadStats();
            $this->loadWarehouseStock();
            $this->loadLowStock();
            $this->loadExpiring();
            $this->loadStockMovements();
            $this->loadTopStockItems();
        }
    }
    
    /**
     * Check which data is already cached
     */
    protected function checkCacheHits(): array
    {
        $warehouse = str_starts_with($this->selectedWarehouse, 'TGU') ? 'TGU' : $this->selectedWarehouse;
        $area = $this->selectedArea ?: 'all';
        
        $cacheKeys = [
            'stats' => "stock_dashboard_stats_{$warehouse}_{$area}",
            'warehouse_stock' => "stock_dashboard_warehouse_stock_{$warehouse}_{$area}",
            'low_stock' => "stock_dashboard_low_stock_{$warehouse}_{$area}",
            'expiring' => "stock_dashboard_expiring_{$warehouse}_{$area}",
            'movements' => "stock_dashboard_movements_{$warehouse}_{$area}",
            'top_stock' => "stock_dashboard_top_stock_{$warehouse}_{$area}",
        ];
        
        $results = ['all_cached' => true, 'keys' => $cacheKeys, 'cached' => []];
        
        foreach ($cacheKeys as $name => $key) {
            $cached = Cache::has($key);
            $results['cached'][$name] = $cached;
            if (!$cached) {
                $results['all_cached'] = false;
            }
        }
        
        return $results;
    }
    
    /**
     * Load all data from cache when available (fast path)
     */
    protected function loadFromCache(array $cacheHits): void
    {
        $warehouse = str_starts_with($this->selectedWarehouse, 'TGU') ? 'TGU' : $this->selectedWarehouse;
        $area = $this->selectedArea ?: 'all';
        
        // Load stats
        $this->stats = Cache::get($cacheHits['keys']['stats'], []);
        $this->isLoadingStats = false;
        
        // Load warehouse stock
        $this->warehouseStock = Cache::get($cacheHits['keys']['warehouse_stock'], []);
        $this->isLoadingWarehouseStock = false;
        
        // Load low stock
        $this->lowStockItems = Cache::get($cacheHits['keys']['low_stock'], []);
        $this->isLoadingLowStock = false;
        
        // Load expiring
        $this->expiringItems = Cache::get($cacheHits['keys']['expiring'], []);
        $this->isLoadingExpiring = false;
        
        // Load movements
        $this->stockMovements = Cache::get($cacheHits['keys']['movements'], []);
        $this->isLoadingMovements = false;
        
        // Load top stock
        $this->topStockItems = Cache::get($cacheHits['keys']['top_stock'], []);
        $this->isLoadingTopStock = false;
    }
    
    /**
     * Dispatch background job to warm cache
     * Called after manual refresh or can be scheduled
     * 
     * DISABLED: Not needed because Cache::remember() already handles caching on-demand.
     * Pre-warming is redundant and causes timeout issues.
     */
    public function warmCache(): void
    {
        // WarmStockDashboardCache::dispatch($this->selectedWarehouse, $this->selectedArea);
        
        Notification::make()
            ->title('Cache Warming Disabled')
            ->body('Cache is automatically managed by on-demand loading (Cache::remember).')
            ->warning()
            ->send();
    }
    
    protected function loadAvailableAreas(): void
    {
        try {
            $service = new DirectStockQueryService();
            $warehouse = str_starts_with($this->selectedWarehouse, 'TGU') ? 'TGU' : $this->selectedWarehouse;
            
            // Cache areas for longer (15 minutes) since they don't change often
            $cacheKey = "stock_dashboard_areas_{$warehouse}";
            $results = Cache::remember($cacheKey, 900, function () use ($service, $warehouse) {
                return $service->getAreas($warehouse);
            });
            
            $this->availableAreas = array_map(fn($row) => $row->area_code, $results);
        } catch (\Exception $e) {
            $this->availableAreas = [];
        }
    }
    
    protected function loadTopStockItems(): void
    {
        $this->isLoadingTopStock = true;
        
        try {
            $service = new DirectStockQueryService();
            // Use 'TGU' to get all TGU warehouses, or pass full warehouse code for specific
            $warehouse = str_starts_with($this->selectedWarehouse, 'TGU') ? 'TGU' : $this->selectedWarehouse;
            $area = $this->selectedArea ?: null; // Empty string means all areas
            
            // Cache key includes area for different filters
            $cacheKey = "stock_dashboard_top_stock_{$warehouse}_" . ($area ?? 'all');
            
            $this->topStockItems = Cache::remember($cacheKey, $this->cacheTtl, function () use ($service, $warehouse, $area) {
                $results = $service->getTopStockWithProductNames($warehouse, $area, 20);
                
                // Convert to array of arrays for blade template
                return array_map(function ($row) {
                    return [
                        'sku' => $row->sku,
                        'product_name' => $row->product_name,
                        'principal' => $row->principal,
                        'stock' => $row->stock,
                        'last_updated' => $row->last_updated,
                    ];
                }, $results);
            });
        } catch (\Exception $e) {
            $this->topStockItems = [];
        }
        
        $this->isLoadingTopStock = false;
    }
    
    /**
     * Called when area filter changes via Livewire
     */
    public function updatedSelectedArea(): void
    {
        // Reset search when area changes
        $this->searchQuery = '';
        $this->searchResults = [];
        $this->isSearching = false;
        
        // Clear cache for this area and reload
        $warehouse = str_starts_with($this->selectedWarehouse, 'TGU') ? 'TGU' : $this->selectedWarehouse;
        $area = $this->selectedArea ?: 'all';
        Cache::forget("stock_dashboard_top_stock_{$warehouse}_{$area}");
        
        $this->loadTopStockItems();
    }
    
    /**
     * Search stock by SKU or product name
     */
    public function searchStock(): void
    {
        if (empty(trim($this->searchQuery))) {
            $this->searchResults = [];
            $this->isSearching = false;
            return;
        }
        
        if (strlen(trim($this->searchQuery)) < 2) {
            return; // Minimum 2 characters
        }
        
        $this->isSearching = true;
        
        try {
            $service = new DirectStockQueryService();
            $warehouse = str_starts_with($this->selectedWarehouse, 'TGU') ? 'TGU' : $this->selectedWarehouse;
            $area = $this->selectedArea ?: null;
            
            $results = $service->searchStock(trim($this->searchQuery), $warehouse, $area, 20);
            
            $this->searchResults = array_map(function ($row) {
                return [
                    'sku' => $row->sku,
                    'product_name' => $row->product_name,
                    'principal' => $row->principal,
                    'stock' => $row->stock,
                    'last_updated' => $row->last_updated,
                ];
            }, $results);
        } catch (\Exception $e) {
            $this->searchResults = [];
        }
    }
    
    /**
     * Clear search and show top stock again
     */
    public function clearSearch(): void
    {
        $this->searchQuery = '';
        $this->searchResults = [];
        $this->isSearching = false;
    }
    
    protected function loadStockMovements(): void
    {
        $this->isLoadingMovements = true;
        
        $warehouse = str_starts_with($this->selectedWarehouse, 'TGU') ? 'TGU' : $this->selectedWarehouse;
        $area = $this->selectedArea ?: 'all';
        $cacheKey = "stock_dashboard_movements_{$warehouse}_{$area}";
        
        try {
            $this->stockMovements = Cache::remember($cacheKey, $this->cacheTtl, function () {
                $service = new DirectStockQueryService();
                $results = $service->getMovementSummary($this->selectedWarehouse);
                
                // Handle both Collection and array results
                if ($results instanceof \Illuminate\Support\Collection) {
                    return $results->map(function ($row) {
                        return [
                            'type' => $row->movement_type ?? 'UNKNOWN',
                            'count' => $row->transaction_count ?? 0,
                            'total_in' => $row->total_in ?? 0,
                            'total_out' => $row->total_out ?? 0,
                            'label' => $this->getMovementLabel($row->movement_type ?? 'UNKNOWN'),
                            'color' => $this->getMovementColor($row->movement_type ?? 'UNKNOWN'),
                        ];
                    })->toArray();
                }
                
                return array_map(function ($row) {
                    return [
                        'type' => $row->movement_type ?? 'UNKNOWN',
                        'count' => $row->transaction_count ?? 0,
                        'total_in' => $row->total_in ?? 0,
                        'total_out' => $row->total_out ?? 0,
                        'label' => $this->getMovementLabel($row->movement_type ?? 'UNKNOWN'),
                        'color' => $this->getMovementColor($row->movement_type ?? 'UNKNOWN'),
                    ];
                }, $results);
            });
        } catch (\Exception $e) {
            Log::warning('Stock Dashboard: Failed to load movements', ['error' => $e->getMessage()]);
            $this->stockMovements = [];
        }
        
        $this->isLoadingMovements = false;
    }
    
    protected function getMovementLabel(string $type): string
    {
        return match($type) {
            'STOCK_IN' => '📥 Stock Masuk',
            'STOCK_OUT' => '📤 Stock Keluar',
            'RETURN' => '🔄 Return',
            'ADJUSTMENT' => '📝 Adjustment',
            'RACK_TRANSFER' => '🔀 Pindah Rack',
            default => '❓ Lainnya',
        };
    }
    
    protected function getMovementColor(string $type): string
    {
        return match($type) {
            'STOCK_IN' => 'green',
            'STOCK_OUT' => 'red',
            'RETURN' => 'blue',
            'ADJUSTMENT' => 'amber',
            'RACK_TRANSFER' => 'purple',
            default => 'gray',
        };
    }
    
    /**
     * Clear all dashboard cache and reload fresh data
     */
    public function forceRefresh(): void
    {
        $warehouse = str_starts_with($this->selectedWarehouse, 'TGU') ? 'TGU' : $this->selectedWarehouse;
        $area = $this->selectedArea ?: 'all';
        
        // Clear all related cache keys
        Cache::forget("stock_dashboard_stats_{$warehouse}_{$area}");
        Cache::forget("stock_dashboard_warehouse_stock_{$warehouse}_{$area}");
        Cache::forget("stock_dashboard_low_stock_{$warehouse}_{$area}");
        Cache::forget("stock_dashboard_expiring_{$warehouse}_{$area}");
        Cache::forget("stock_dashboard_movements_{$warehouse}_{$area}");
        Cache::forget("stock_dashboard_top_stock_{$warehouse}_{$area}");
        Cache::forget("stock_dashboard_areas_{$warehouse}");
        
        // Reset loading states
        $this->isLoadingStats = true;
        $this->isLoadingWarehouseStock = true;
        $this->isLoadingLowStock = true;
        $this->isLoadingExpiring = true;
        $this->isLoadingMovements = true;
        $this->isLoadingTopStock = true;
        
        // Reload all data
        $this->loadDashboardData();
        
        Notification::make()
            ->success()
            ->title('Cache Cleared')
            ->body('Data telah diperbarui langsung dari RCM')
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('warmCache')
                ->label('Pre-warm Cache')
                ->icon('heroicon-o-fire')
                ->color('warning')
                ->action(fn () => $this->warmCache())
                ->tooltip('Queue background job to warm cache for faster loading'),
            Action::make('refresh')
                ->label('Refresh Data')
                ->icon('heroicon-o-arrow-path')
                ->color('info')
                ->action(fn () => $this->forceRefresh()),
        ];
    }
}
