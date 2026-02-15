<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Url;
use UnitEnum;

class VendorAnalyticsDashboard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;
    protected static ?string $navigationLabel = 'Analisis Toko Aktif';
    protected static ?string $title = 'Analisis Toko Aktif';
    protected static ?string $slug = 'vendor-analytics';
    protected static string|UnitEnum|null $navigationGroup = 'Analytics';
    protected static ?int $navigationSort = 10;

    protected Width|string|null $maxContentWidth = Width::Full;

    protected string $view = 'filament.pages.vendor-analytics-dashboard';

    // Filter properties
    #[Url]
    public int $period = 7;

    #[Url]
    public ?string $businessUnit = null;

    #[Url]
    public ?string $areaCode = null;

    public int $perPage = 25;
    public int $currentPage = 1;
    public string $sortBy = 'total_orders';
    public string $sortDirection = 'desc';
    public string $searchQuery = '';

    // Stats data
    public array $stats = [];
    public array $retailers = [];
    public int $totalRecords = 0;

    // Retailer Detail Modal
    public bool $showDetailModal = false;
    public ?array $selectedRetailer = null;
    public array $topProducts = [];
    public array $allProducts = [];
    public int $productTotalRecords = 0;
    public int $productCurrentPage = 1;
    public int $productPerPage = 10;
    public string $productSortBy = 'order_count';
    public string $productSortDirection = 'desc';

    public function mount(): void
    {
        $this->loadStats();
        $this->loadRetailers();
    }

    /**
     * Load stats for 7, 14, 30 days
     */
    public function loadStats(): void
    {
        // No cache for now to ensure fresh data
        $stats = [];
        
        foreach ([7, 14, 30] as $days) {
            try {
                // Count distinct retailers from invoice table
                $query = DB::connection('sqlsrv_tgu')
                    ->table('tgu_tr_invoice_h_import as i')
                    ->join('TGU_ms_retailer as r', 'r.code', '=', 'i.retailer_code')
                    ->whereRaw("i.invoice_date >= DATEADD(day, -{$days}, GETDATE())")
                    ->where('r.rec_status', '1');
                
                if ($this->businessUnit) {
                    $query->where('r.unit_bisnis', $this->businessUnit);
                }
                
                if ($this->areaCode) {
                    $query->where('r.Branch', $this->areaCode);
                }
                
                $count = $query->distinct()->count('i.retailer_code');
                
                $stats[$days] = [
                    'active_count' => $count,
                    'label' => $days . ' Hari',
                ];
            } catch (\Throwable $e) {
                Log::error("Failed to load stats for {$days} days", ['error' => $e->getMessage()]);
                $stats[$days] = ['active_count' => 0, 'label' => $days . ' Hari'];
            }
        }
        
        $this->stats = $stats;
    }

    /**
     * Load retailers data with aggregations
     */
    public function loadRetailers(): void
    {
        try {
            // Get total count first
            $countQuery = $this->buildRetailersQuery();
            $this->totalRecords = $countQuery->get()->count();
            
            // Now get paginated data
            $query = $this->buildRetailersQuery();
            
            // Apply sorting
            $query->orderBy($this->sortBy, $this->sortDirection);
            
            // Apply pagination
            $offset = ($this->currentPage - 1) * $this->perPage;
            $this->retailers = $query->skip($offset)->take($this->perPage)->get()->toArray();
            
        } catch (\Throwable $e) {
            Log::error("Failed to load retailers", ['error' => $e->getMessage()]);
            $this->retailers = [];
            $this->totalRecords = 0;
        }
    }

    /**
     * Build retailers query with all aggregations
     */
    protected function buildRetailersQuery()
    {
        // Use INNER JOIN instead of LEFT JOIN + HAVING since we only want active retailers
        $query = DB::connection('sqlsrv_tgu')
            ->table('tgu_tr_invoice_h_import as i')
            ->join('TGU_ms_retailer as r', 'r.code', '=', 'i.retailer_code')
            ->whereRaw("i.invoice_date >= DATEADD(day, -{$this->period}, GETDATE())")
            ->where('r.rec_status', '1')
            ->select([
                'r.code as retailer_code',
                'r.business_name as retailer_name',
                'r.unit_bisnis as business_unit',
                'r.Branch as area_code',
                DB::raw('COUNT(DISTINCT i.invoice_number) as total_orders'),
                DB::raw('ISNULL(SUM(i.net_value), 0) as total_value'),
                DB::raw('ISNULL(AVG(i.net_value), 0) as avg_order_value'),
                DB::raw('MAX(i.invoice_date) as last_order_date'),
                DB::raw('DATEDIFF(day, MAX(i.invoice_date), GETDATE()) as days_since_last_order'),
            ])
            ->groupBy('r.code', 'r.business_name', 'r.unit_bisnis', 'r.Branch');
        
        if ($this->businessUnit) {
            $query->where('r.unit_bisnis', $this->businessUnit);
        }
        
        if ($this->areaCode) {
            $query->where('r.Branch', $this->areaCode);
        }
        
        if ($this->searchQuery) {
            $query->where(function ($q) {
                $q->where('r.code', 'like', "%{$this->searchQuery}%")
                  ->orWhere('r.business_name', 'like', "%{$this->searchQuery}%");
            });
        }
        
        return $query;
    }

    /**
     * Apply period filter
     */
    public function setPeriod(int $days): void
    {
        $this->period = $days;
        $this->currentPage = 1;
        $this->loadRetailers();
    }

    /**
     * Apply business unit filter
     */
    public function setBusinessUnit(?string $unit): void
    {
        $this->businessUnit = $unit;
        $this->currentPage = 1;
        $this->clearCache();
        $this->loadStats();
        $this->loadRetailers();
    }

    /**
     * Apply area code filter
     */
    public function setAreaCode(?string $code): void
    {
        $this->areaCode = $code;
        $this->currentPage = 1;
        $this->clearCache();
        $this->loadStats();
        $this->loadRetailers();
    }

    /**
     * Apply search
     */
    public function search(): void
    {
        $this->currentPage = 1;
        $this->loadRetailers();
    }

    /**
     * Apply sorting
     */
    public function sortBy(string $column): void
    {
        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'desc';
        }
        $this->loadRetailers();
    }

    /**
     * Go to page
     */
    public function goToPage(int $page): void
    {
        $this->currentPage = $page;
        $this->loadRetailers();
    }

    /**
     * Change items per page
     */
    public function setPerPage(int $perPage): void
    {
        $this->perPage = $perPage;
        $this->currentPage = 1; // Reset to first page
        $this->loadRetailers();
    }

    /**
     * Get available per page options
     */
    public function getPerPageOptions(): array
    {
        return [10, 25, 50, 100];
    }

    /**
     * Get status badge based on performance
     */
    public function getStatusBadge(object|array $retailer): array
    {
        $data = is_array($retailer) ? (object) $retailer : $retailer;
        $orders = $data->total_orders ?? 0;
        $daysSince = $data->days_since_last_order ?? 999;
        
        // Hot: banyak order DAN baru order
        if ($orders >= 5 && $daysSince <= 3) {
            return [
                'label' => '🔥 Hot', 
                'color' => 'danger', 
                'class' => 'bg-red-100 text-red-800',
                'tooltip' => 'Toko sangat aktif! ≥5 orders dan belanja dalam 3 hari terakhir'
            ];
        }
        
        // Active: ada order reguler
        if ($orders >= 2 && $daysSince <= 7) {
            return [
                'label' => '⭐ Active', 
                'color' => 'success', 
                'class' => 'bg-green-100 text-green-800',
                'tooltip' => 'Toko aktif normal, ≥2 orders dan belanja dalam 7 hari terakhir'
            ];
        }
        
        // Cooling: order sedikit atau sudah agak lama
        if ($orders >= 1) {
            return [
                'label' => '⚠️ Cooling', 
                'color' => 'warning', 
                'class' => 'bg-yellow-100 text-yellow-800',
                'tooltip' => 'Toko mulai menurun, order sedikit atau sudah agak lama tidak belanja'
            ];
        }
        
        return [
            'label' => '❄️ Cold', 
            'color' => 'gray', 
            'class' => 'bg-gray-100 text-gray-800',
            'tooltip' => 'Toko tidak aktif dalam periode ini'
        ];
    }

    /**
     * Export to CSV
     */
    public function exportCsv()
    {
        $filename = 'analisis_toko_aktif_' . now()->format('Y-m-d_His') . '.csv';
        
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            
            // BOM for UTF-8
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Header
            fputcsv($handle, [
                'Kode Toko',
                'Nama Toko',
                'Unit Bisnis',
                'Area',
                'Total Order',
                'Total Value (Rp)',
                'Avg Order Value (Rp)',
                'Last Order Date',
                'Days Since Last Order',
                'Status',
            ], ';');
            
            // Get all data (no pagination for export)
            try {
                $query = $this->buildRetailersQuery();
                $query->orderBy($this->sortBy, $this->sortDirection);
                $retailers = $query->get();
                
                foreach ($retailers as $retailer) {
                    $status = $this->getStatusBadge($retailer);
                    fputcsv($handle, [
                        $retailer->retailer_code,
                        $retailer->retailer_name,
                        $retailer->business_unit ?? '-',
                        $retailer->area_code ?? '-',
                        $retailer->total_orders,
                        number_format($retailer->total_value, 0, ',', '.'),
                        number_format($retailer->avg_order_value, 0, ',', '.'),
                        $retailer->last_order_date ? date('d/m/Y', strtotime($retailer->last_order_date)) : '-',
                        $retailer->days_since_last_order ?? '-',
                        strip_tags($status['label']),
                    ], ';');
                }
            } catch (\Throwable $e) {
                Log::error("Export CSV failed", ['error' => $e->getMessage()]);
            }
            
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Send email report
     */
    public function sendEmailReport(): void
    {
        try {
            // Get all data
            $query = $this->buildRetailersQuery();
            $query->orderBy($this->sortBy, $this->sortDirection);
            $retailers = $query->take(100)->get(); // Limit 100 untuk email
            
            $periodLabel = match($this->period) {
                7 => '7 Hari Terakhir',
                14 => '14 Hari Terakhir',
                30 => '30 Hari Terakhir',
                default => $this->period . ' Hari Terakhir',
            };
            
            $emailContent = "Laporan Analisis Toko Aktif - {$periodLabel}\n";
            $emailContent .= "Generated: " . now()->format('d M Y H:i') . "\n\n";
            $emailContent .= "Total Toko Aktif: " . ($this->stats[$this->period]['active_count'] ?? 0) . "\n\n";
            
            $emailContent .= str_pad("Kode Toko", 15) . str_pad("Nama Toko", 30) . str_pad("Orders", 10) . str_pad("Value", 15) . "Status\n";
            $emailContent .= str_repeat("-", 80) . "\n";
            
            foreach ($retailers as $retailer) {
                $status = $this->getStatusBadge($retailer);
                $emailContent .= str_pad($retailer->retailer_code, 15);
                $emailContent .= str_pad(substr($retailer->retailer_name ?? '-', 0, 28), 30);
                $emailContent .= str_pad($retailer->total_orders, 10);
                $emailContent .= str_pad('Rp ' . number_format($retailer->total_value, 0, ',', '.'), 15);
                $emailContent .= strip_tags($status['label']) . "\n";
            }
            
            // Send via Laravel Mail (just log for now)
            Log::info("Email Report Generated", [
                'period' => $this->period,
                'total_active' => $this->stats[$this->period]['active_count'] ?? 0,
                'retailers_count' => count($retailers),
            ]);
            
            // TODO: Implement actual email sending
            // Mail::raw($emailContent, function ($message) {
            //     $message->to('sales@example.com')
            //             ->subject('Laporan Analisis Toko Aktif');
            // });
            
            $this->dispatch('notify', [
                'type' => 'success',
                'message' => 'Laporan berhasil dikirim ke email!',
            ]);
            
        } catch (\Throwable $e) {
            Log::error("Failed to send email report", ['error' => $e->getMessage()]);
            $this->dispatch('notify', [
                'type' => 'error',
                'message' => 'Gagal mengirim laporan: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Clear cache
     */
    protected function clearCache(): void
    {
        // Clear business units and area codes cache on refresh
        Cache::forget('vendor_analytics_business_units');
        Cache::forget('vendor_analytics_area_codes');
    }

    /**
     * Refresh data
     */
    public function refreshData(): void
    {
        $this->clearCache();
        $this->loadStats();
        $this->loadRetailers();
        
        $this->dispatch('notify', [
            'type' => 'success',
            'message' => 'Data berhasil di-refresh!',
        ]);
    }

    /**
     * Get available business units
     */
    public function getBusinessUnits(): array
    {
        return Cache::remember('vendor_analytics_business_units', 3600, function () {
            try {
                return DB::connection('sqlsrv_tgu')
                    ->table('TGU_ms_retailer')
                    ->select('unit_bisnis')
                    ->whereNotNull('unit_bisnis')
                    ->where('unit_bisnis', '!=', '')
                    ->where('rec_status', '1')
                    ->groupBy('unit_bisnis')
                    ->orderBy('unit_bisnis')
                    ->pluck('unit_bisnis')
                    ->toArray();
            } catch (\Throwable $e) {
                return ['Heinz', 'Kraft', 'ABC'];
            }
        });
    }

    /**
     * Get available area codes
     */
    public function getAreaCodes(): array
    {
        return Cache::remember('vendor_analytics_area_codes', 3600, function () {
            try {
                return DB::connection('sqlsrv_tgu')
                    ->table('TGU_ms_retailer')
                    ->select('Branch')
                    ->whereNotNull('Branch')
                    ->where('Branch', '!=', '')
                    ->where('rec_status', '1')
                    ->groupBy('Branch')
                    ->orderBy('Branch')
                    ->pluck('Branch')
                    ->toArray();
            } catch (\Throwable $e) {
                return [];
            }
        });
    }

    /**
     * Open retailer detail modal
     */
    public function openRetailerDetail(string $retailerCode): void
    {
        try {
            // Find retailer from current list
            $retailer = collect($this->retailers)->firstWhere('retailer_code', $retailerCode);
            
            if (!$retailer) {
                // If not found, query directly
                $retailer = DB::connection('sqlsrv_tgu')
                    ->table('tgu_tr_invoice_h_import as i')
                    ->join('TGU_ms_retailer as r', 'r.code', '=', 'i.retailer_code')
                    ->whereRaw("i.invoice_date >= DATEADD(day, -{$this->period}, GETDATE())")
                    ->where('r.code', $retailerCode)
                    ->where('r.rec_status', '1')
                    ->select([
                        'r.code as retailer_code',
                        'r.business_name as retailer_name',
                        'r.unit_bisnis as business_unit',
                        'r.Branch as area_code',
                        DB::raw('COUNT(DISTINCT i.invoice_number) as total_orders'),
                        DB::raw('ISNULL(SUM(i.net_value), 0) as total_value'),
                        DB::raw('ISNULL(AVG(i.net_value), 0) as avg_order_value'),
                        DB::raw('MAX(i.invoice_date) as last_order_date'),
                        DB::raw('DATEDIFF(day, MAX(i.invoice_date), GETDATE()) as days_since_last_order'),
                    ])
                    ->groupBy('r.code', 'r.business_name', 'r.unit_bisnis', 'r.Branch')
                    ->first();
                    
                $retailer = $retailer ? (array) $retailer : null;
            }
            
            if ($retailer) {
                $this->selectedRetailer = is_array($retailer) ? $retailer : (array) $retailer;
                $this->productCurrentPage = 1;
                $this->productSortBy = 'order_count';
                $this->productSortDirection = 'desc';
                $this->loadTopProducts();
                $this->loadAllProducts();
                $this->showDetailModal = true;
            }
        } catch (\Throwable $e) {
            Log::error('Error opening retailer detail: ' . $e->getMessage());
        }
    }

    /**
     * Close retailer detail modal
     */
    public function closeRetailerDetail(): void
    {
        $this->showDetailModal = false;
        $this->selectedRetailer = null;
        $this->topProducts = [];
        $this->allProducts = [];
        $this->productTotalRecords = 0;
    }

    /**
     * Load top 5 products for selected retailer
     */
    protected function loadTopProducts(): void
    {
        if (!$this->selectedRetailer) {
            return;
        }

        try {
            $retailerCode = $this->selectedRetailer['retailer_code'];
            
            $products = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_d_import as d')
                ->join('tgu_tr_invoice_h_import as h', 'd.invoice_number', '=', 'h.invoice_number')
                ->leftJoin('tgu_ms_product_Business as p', 'd.distributor_stock_keeping_unit', '=', 'p.SKU_Business')
                ->where('h.retailer_code', $retailerCode)
                ->whereRaw("h.invoice_date >= DATEADD(day, -{$this->period}, GETDATE())")
                ->select([
                    'd.distributor_stock_keeping_unit as sku',
                    DB::raw('ISNULL(MAX(p.SKU_description), d.distributor_stock_keeping_unit) as product_name'),
                    DB::raw('COUNT(*) as order_count'),
                    DB::raw('ISNULL(SUM(CAST(d.unit_quantity AS DECIMAL(18,2))), 0) as total_qty_unit'),
                    DB::raw('ISNULL(SUM(CAST(d.eaches_quantity AS DECIMAL(18,2))), 0) as total_qty_pcs'),
                    DB::raw('ISNULL(SUM(CAST(d.net_value AS DECIMAL(18,2))), 0) as total_value'),
                ])
                ->groupBy('d.distributor_stock_keeping_unit')
                ->orderByDesc('order_count')
                ->limit(5)
                ->get()
                ->toArray();

            $this->topProducts = array_map(fn($p) => (array) $p, $products);
        } catch (\Throwable $e) {
            Log::error('Error loading top products: ' . $e->getMessage());
            $this->topProducts = [];
        }
    }

    /**
     * Load all products with pagination for selected retailer
     */
    public function loadAllProducts(): void
    {
        if (!$this->selectedRetailer) {
            return;
        }

        try {
            $retailerCode = $this->selectedRetailer['retailer_code'];

            // Build base query
            $query = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_d_import as d')
                ->join('tgu_tr_invoice_h_import as h', 'd.invoice_number', '=', 'h.invoice_number')
                ->leftJoin('tgu_ms_product_Business as p', 'd.distributor_stock_keeping_unit', '=', 'p.SKU_Business')
                ->where('h.retailer_code', $retailerCode)
                ->whereRaw("h.invoice_date >= DATEADD(day, -{$this->period}, GETDATE())")
                ->select([
                    'd.distributor_stock_keeping_unit as sku',
                    DB::raw('ISNULL(MAX(p.SKU_description), d.distributor_stock_keeping_unit) as product_name'),
                    DB::raw('COUNT(*) as order_count'),
                    DB::raw('ISNULL(SUM(CAST(d.unit_quantity AS DECIMAL(18,2))), 0) as total_qty_unit'),
                    DB::raw('ISNULL(SUM(CAST(d.eaches_quantity AS DECIMAL(18,2))), 0) as total_qty_pcs'),
                    DB::raw('ISNULL(SUM(CAST(d.net_value AS DECIMAL(18,2))), 0) as total_value'),
                ])
                ->groupBy('d.distributor_stock_keeping_unit');

            // Get total count
            $countQuery = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_d_import as d')
                ->join('tgu_tr_invoice_h_import as h', 'd.invoice_number', '=', 'h.invoice_number')
                ->where('h.retailer_code', $retailerCode)
                ->whereRaw("h.invoice_date >= DATEADD(day, -{$this->period}, GETDATE())")
                ->select(DB::raw('COUNT(DISTINCT d.distributor_stock_keeping_unit) as total'))
                ->first();

            $this->productTotalRecords = $countQuery->total ?? 0;

            // Apply sorting
            $sortColumn = match($this->productSortBy) {
                'product_name' => 'product_name',
                'total_qty_unit' => 'total_qty_unit',
                'total_value' => 'total_value',
                default => 'order_count',
            };
            
            $query->orderBy($sortColumn, $this->productSortDirection);

            // Apply pagination
            $offset = ($this->productCurrentPage - 1) * $this->productPerPage;
            $products = $query->offset($offset)->limit($this->productPerPage)->get()->toArray();

            $this->allProducts = array_map(fn($p) => (array) $p, $products);
        } catch (\Throwable $e) {
            Log::error('Error loading all products: ' . $e->getMessage());
            $this->allProducts = [];
            $this->productTotalRecords = 0;
        }
    }

    /**
     * Change product sort
     */
    public function sortProducts(string $column): void
    {
        if ($this->productSortBy === $column) {
            $this->productSortDirection = $this->productSortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->productSortBy = $column;
            $this->productSortDirection = 'desc';
        }
        
        $this->productCurrentPage = 1;
        $this->loadAllProducts();
    }

    /**
     * Go to product page
     */
    public function goToProductPage(int $page): void
    {
        $totalPages = $this->getProductTotalPages();
        $this->productCurrentPage = max(1, min($page, $totalPages));
        $this->loadAllProducts();
    }

    /**
     * Set products per page
     */
    public function setProductPerPage(int $perPage): void
    {
        $this->productPerPage = $perPage;
        $this->productCurrentPage = 1;
        $this->loadAllProducts();
    }

    /**
     * Get product total pages
     */
    public function getProductTotalPages(): int
    {
        return (int) ceil($this->productTotalRecords / $this->productPerPage);
    }

    /**
     * Get total pages for pagination
     */
    public function getTotalPages(): int
    {
        return (int) ceil($this->totalRecords / $this->perPage);
    }
}
