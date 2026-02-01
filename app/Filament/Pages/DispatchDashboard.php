<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\On;
use UnitEnum;

class DispatchDashboard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;
    
    protected static string|UnitEnum|null $navigationGroup = 'Warehouse';
    protected Width|string|null $maxContentWidth = Width::Full;
    
    protected static ?string $navigationLabel = 'Dispatch Dashboard';
    
    protected static ?int $navigationSort = 10;
    
    protected string $view = 'filament.pages.dispatch-dashboard';

    // Stats
    public array $stats = [];
    
    // Trips data
    public array $todayTrips = [];
    public array $recentTrips = [];
    
    // Vehicle summary
    public array $vehicleSummary = [];
    
    // Driver performance
    public array $driverPerformance = [];
    
    // Status distribution
    public array $statusDistribution = [];
    
    // Chart data
    public array $dailyTrendData = [];
    public array $hourlyDistribution = [];
    public array $warehouseComparison = [];
    
    // Additional metrics
    public array $deliveryMetrics = [];
    public array $typeDistribution = [];
    
    // Modal data
    public bool $showInvoiceModal = false;
    public string $selectedTripCode = '';
    public array $selectedTripInvoices = [];
    public array $selectedTripInfo = [];
    
    // Filters
    public string $selectedArea = '';
    public string $selectedDate = '';
    public array $availableAreas = [];

    public function mount(): void
    {
        $this->selectedDate = now()->format('Y-m-d');
        $this->loadDashboardData();
    }

    protected function loadDashboardData(): void
    {
        $this->loadStats();
        $this->loadAvailableAreas();
        $this->loadTodayTrips();
        $this->loadVehicleSummary();
        $this->loadDriverPerformance();
        $this->loadStatusDistribution();
        $this->loadDailyTrendData();
        $this->loadHourlyDistribution();
        $this->loadWarehouseComparison();
        $this->loadDeliveryMetrics();
        $this->loadTypeDistribution();
    }

    protected function loadStats(): void
    {
        try {
            $date = $this->selectedDate ?: now()->format('Y-m-d');
            $areaCondition = $this->selectedArea ? "AND rec_areacode = '{$this->selectedArea}'" : "";
            
            // Today's stats
            $todayStats = DB::connection('sqlsrv_tgu')->selectOne("
                SELECT 
                    COUNT(*) as total_trips,
                    SUM(CASE WHEN Dpch_status = 'Close' THEN 1 ELSE 0 END) as completed_trips,
                    SUM(CASE WHEN Dpch_status = 'Open' THEN 1 ELSE 0 END) as active_trips,
                    SUM(CASE WHEN Dpch_status = 'PLANING' THEN 1 ELSE 0 END) as planned_trips,
                    SUM(CAST(Dpch_value as decimal(18,2))) as total_value,
                    SUM(ISNULL(Dpch_dispach_inv_total, 0)) as total_invoices
                FROM TGU_dispatch_main WITH (NOLOCK)
                WHERE CAST(Dptch_date as DATE) = ?
                    AND rec_status = '1'
                    {$areaCondition}
            ", [$date]);

            // This month stats
            $monthStats = DB::connection('sqlsrv_tgu')->selectOne("
                SELECT 
                    COUNT(*) as total_trips,
                    SUM(CAST(Dpch_value as decimal(18,2))) as total_value
                FROM TGU_dispatch_main WITH (NOLOCK)
                WHERE YEAR(Dptch_date) = YEAR(GETDATE())
                    AND MONTH(Dptch_date) = MONTH(GETDATE())
                    AND rec_status = '1'
                    {$areaCondition}
            ");

            $this->stats = [
                'today_trips' => $todayStats->total_trips ?? 0,
                'today_completed' => $todayStats->completed_trips ?? 0,
                'today_active' => $todayStats->active_trips ?? 0,
                'today_planned' => $todayStats->planned_trips ?? 0,
                'today_value' => $todayStats->total_value ?? 0,
                'today_invoices' => $todayStats->total_invoices ?? 0,
                'month_trips' => $monthStats->total_trips ?? 0,
                'month_value' => $monthStats->total_value ?? 0,
            ];
        } catch (\Exception $e) {
            $this->stats = [
                'today_trips' => 0,
                'today_completed' => 0,
                'today_active' => 0,
                'today_planned' => 0,
                'today_value' => 0,
                'today_invoices' => 0,
                'month_trips' => 0,
                'month_value' => 0,
            ];
        }
    }

    protected function loadAvailableAreas(): void
    {
        try {
            $areas = DB::connection('sqlsrv_tgu')->select("
                SELECT DISTINCT rec_areacode, rec_comcode
                FROM TGU_dispatch_main WITH (NOLOCK)
                WHERE rec_status = '1'
                    AND rec_areacode IS NOT NULL
                ORDER BY rec_comcode
            ");
            
            $this->availableAreas = collect($areas)->map(fn($a) => [
                'code' => $a->rec_areacode,
                'name' => $a->rec_comcode,
            ])->toArray();
        } catch (\Exception $e) {
            $this->availableAreas = [];
        }
    }

    protected function loadTodayTrips(): void
    {
        try {
            $date = $this->selectedDate ?: now()->format('Y-m-d');
            $areaCondition = $this->selectedArea ? "AND m.rec_areacode = '{$this->selectedArea}'" : "";
            
            $trips = DB::connection('sqlsrv_tgu')->select("
                SELECT TOP 50
                    m.Dpcth_code_h as trip_code,
                    m.rec_comcode as warehouse,
                    m.Dpcth_Vhcl_code as vehicle,
                    m.Dpcth_Drv_code as driver,
                    m.Dptch_date as trip_date,
                    m.Dpch_status as status,
                    m.Dpch_type as trip_type,
                    CAST(m.Dpch_value as decimal(18,2)) as total_value,
                    ISNULL(m.Dpch_dispach_inv_total, 0) as invoice_count,
                    ISNULL(m.Dpch_dispach_inv_cash, 0) as cash_count,
                    ISNULL(m.Dpch_dispach_inv_cancel, 0) as cancel_count,
                    ISNULL(m.Dpch_dispach_inv_partial, 0) as partial_count,
                    m.Dpch_KM_Awal as km_start,
                    m.Dpch_KM_Akhir as km_end,
                    m.rec_datecreated as created_at
                FROM TGU_dispatch_main m WITH (NOLOCK)
                WHERE CAST(m.Dptch_date as DATE) = ?
                    AND m.rec_status = '1'
                    {$areaCondition}
                ORDER BY m.rec_datecreated DESC
            ", [$date]);

            $this->todayTrips = collect($trips)->map(fn($t) => (array) $t)->toArray();
        } catch (\Exception $e) {
            $this->todayTrips = [];
        }
    }

    protected function loadVehicleSummary(): void
    {
        try {
            $areaCondition = $this->selectedArea ? "AND rec_areacode = '{$this->selectedArea}'" : "";
            
            $vehicles = DB::connection('sqlsrv_tgu')->select("
                SELECT TOP 20
                    Dpcth_Vhcl_code as vehicle,
                    COUNT(*) as trip_count,
                    SUM(ISNULL(Dpch_dispach_inv_total, 0)) as total_invoices,
                    SUM(CAST(Dpch_value as decimal(18,2))) as total_value,
                    SUM(CASE WHEN Dpch_status = 'Close' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN Dpch_status = 'Open' THEN 1 ELSE 0 END) as active,
                    MAX(ISNULL(Dpch_KM_Akhir, 0) - ISNULL(Dpch_KM_Awal, 0)) as max_km_trip
                FROM TGU_dispatch_main WITH (NOLOCK)
                WHERE rec_datecreated >= DATEADD(day, -30, GETDATE())
                    AND rec_status = '1'
                    AND Dpcth_Vhcl_code IS NOT NULL
                    AND Dpcth_Vhcl_code != ''
                    {$areaCondition}
                GROUP BY Dpcth_Vhcl_code
                ORDER BY trip_count DESC
            ");

            $this->vehicleSummary = collect($vehicles)->map(fn($v) => (array) $v)->toArray();
        } catch (\Exception $e) {
            $this->vehicleSummary = [];
        }
    }

    protected function loadDriverPerformance(): void
    {
        try {
            $areaCondition = $this->selectedArea ? "AND rec_areacode = '{$this->selectedArea}'" : "";
            
            $drivers = DB::connection('sqlsrv_tgu')->select("
                SELECT TOP 20
                    Dpcth_Drv_code as driver,
                    COUNT(*) as trip_count,
                    SUM(ISNULL(Dpch_dispach_inv_total, 0)) as total_invoices,
                    SUM(CAST(Dpch_value as decimal(18,2))) as total_value,
                    SUM(CASE WHEN Dpch_status = 'Close' THEN 1 ELSE 0 END) as completed,
                    AVG(CAST(ISNULL(Dpch_dispach_inv_total, 0) as float)) as avg_invoices_per_trip
                FROM TGU_dispatch_main WITH (NOLOCK)
                WHERE rec_datecreated >= DATEADD(day, -30, GETDATE())
                    AND rec_status = '1'
                    AND Dpcth_Drv_code IS NOT NULL
                    AND Dpcth_Drv_code != ''
                    {$areaCondition}
                GROUP BY Dpcth_Drv_code
                ORDER BY trip_count DESC
            ");

            $this->driverPerformance = collect($drivers)->map(fn($d) => (array) $d)->toArray();
        } catch (\Exception $e) {
            $this->driverPerformance = [];
        }
    }

    protected function loadStatusDistribution(): void
    {
        try {
            $areaCondition = $this->selectedArea ? "AND rec_areacode = '{$this->selectedArea}'" : "";
            
            $statuses = DB::connection('sqlsrv_tgu')->select("
                SELECT 
                    Dpch_status as status,
                    COUNT(*) as count,
                    SUM(CAST(Dpch_value as decimal(18,2))) as total_value
                FROM TGU_dispatch_main WITH (NOLOCK)
                WHERE rec_datecreated >= DATEADD(day, -30, GETDATE())
                    AND rec_status = '1'
                    {$areaCondition}
                GROUP BY Dpch_status
                ORDER BY count DESC
            ");

            $this->statusDistribution = collect($statuses)->map(fn($s) => (array) $s)->toArray();
        } catch (\Exception $e) {
            $this->statusDistribution = [];
        }
    }

    /**
     * Get invoices for a specific trip
     */
    public function getTripInvoices(string $tripCode): array
    {
        try {
            $invoices = DB::connection('sqlsrv_tgu')->select("
                SELECT 
                    Dpcth_SO as invoice_no,
                    Dpch_retail as retailer,
                    Dpch_salesresentatip as sales,
                    CAST(ISNULL(Dpch_value, 0) as decimal(18,2)) as value,
                    Dpch_status as status,
                    pod_drv_time,
                    driver_delivery_time
                FROM TGU_dispatch_h WITH (NOLOCK)
                WHERE Dpcth_code_h = ?
                ORDER BY Dpcth_SO
            ", [$tripCode]);

            return collect($invoices)->map(fn($i) => (array) $i)->toArray();
        } catch (\Exception $e) {
            \Log::error('Error getTripInvoices: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Open invoice detail modal for a trip
     */
    public function openInvoiceModal(string $tripCode): void
    {
        \Log::info('openInvoiceModal called with tripCode: ' . $tripCode);
        
        $this->selectedTripCode = $tripCode;
        
        // Get trip info
        try {
            $tripInfo = DB::connection('sqlsrv_tgu')->selectOne("
                SELECT 
                    Dpcth_code_h as trip_code,
                    rec_comcode as warehouse,
                    Dpcth_Vhcl_code as vehicle,
                    Dpcth_Drv_code as driver,
                    Dptch_date as trip_date,
                    Dpch_status as status,
                    Dpch_type as trip_type,
                    CAST(Dpch_value as decimal(18,2)) as total_value,
                    ISNULL(Dpch_dispach_inv_total, 0) as invoice_count,
                    ISNULL(Dpch_dispach_inv_cash, 0) as cash_count,
                    ISNULL(Dpch_dispach_inv_cancel, 0) as cancel_count,
                    ISNULL(Dpch_dispach_inv_partial, 0) as partial_count,
                    Dpch_KM_Awal as km_start,
                    Dpch_KM_Akhir as km_end
                FROM TGU_dispatch_main WITH (NOLOCK)
                WHERE Dpcth_code_h = ?
            ", [$tripCode]);
            
            $this->selectedTripInfo = $tripInfo ? (array) $tripInfo : [];
        } catch (\Exception $e) {
            $this->selectedTripInfo = [];
        }
        
        // Get invoices
        $this->selectedTripInvoices = $this->getTripInvoices($tripCode);
        
        $this->showInvoiceModal = true;
    }

    /**
     * Close invoice modal
     */
    public function closeInvoiceModal(): void
    {
        $this->showInvoiceModal = false;
        $this->selectedTripCode = '';
        $this->selectedTripInvoices = [];
        $this->selectedTripInfo = [];
    }

    /**
     * Load daily trend data for chart (last 14 days)
     */
    protected function loadDailyTrendData(): void
    {
        try {
            $areaCondition = $this->selectedArea ? "AND rec_areacode = '{$this->selectedArea}'" : "";
            
            $data = DB::connection('sqlsrv_tgu')->select("
                SELECT 
                    CAST(Dptch_date as DATE) as trip_date,
                    COUNT(*) as total_trips,
                    SUM(CASE WHEN Dpch_status = 'Close' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN Dpch_status = 'Open' THEN 1 ELSE 0 END) as active,
                    SUM(ISNULL(Dpch_dispach_inv_total, 0)) as total_invoices,
                    SUM(CAST(Dpch_value as decimal(18,2))) as total_value
                FROM TGU_dispatch_main WITH (NOLOCK)
                WHERE Dptch_date >= DATEADD(day, -14, GETDATE())
                    AND rec_status = '1'
                    {$areaCondition}
                GROUP BY CAST(Dptch_date as DATE)
                ORDER BY trip_date ASC
            ");

            $this->dailyTrendData = collect($data)->map(fn($d) => (array) $d)->toArray();
        } catch (\Exception $e) {
            $this->dailyTrendData = [];
        }
    }

    /**
     * Load hourly distribution for selected date
     */
    protected function loadHourlyDistribution(): void
    {
        try {
            $date = $this->selectedDate ?: now()->format('Y-m-d');
            $areaCondition = $this->selectedArea ? "AND rec_areacode = '{$this->selectedArea}'" : "";
            
            $data = DB::connection('sqlsrv_tgu')->select("
                SELECT 
                    DATEPART(hour, rec_datecreated) as hour,
                    COUNT(*) as count
                FROM TGU_dispatch_main WITH (NOLOCK)
                WHERE CAST(Dptch_date as DATE) = ?
                    AND rec_status = '1'
                    {$areaCondition}
                GROUP BY DATEPART(hour, rec_datecreated)
                ORDER BY hour
            ", [$date]);

            $this->hourlyDistribution = collect($data)->map(fn($d) => (array) $d)->toArray();
        } catch (\Exception $e) {
            $this->hourlyDistribution = [];
        }
    }

    /**
     * Load warehouse comparison data
     */
    protected function loadWarehouseComparison(): void
    {
        try {
            $data = DB::connection('sqlsrv_tgu')->select("
                SELECT TOP 10
                    rec_comcode as warehouse,
                    COUNT(*) as total_trips,
                    SUM(ISNULL(Dpch_dispach_inv_total, 0)) as total_invoices,
                    SUM(CAST(Dpch_value as decimal(18,2))) as total_value,
                    AVG(CAST(ISNULL(Dpch_dispach_inv_total, 0) as float)) as avg_invoices
                FROM TGU_dispatch_main WITH (NOLOCK)
                WHERE rec_datecreated >= DATEADD(day, -30, GETDATE())
                    AND rec_status = '1'
                GROUP BY rec_comcode
                ORDER BY total_trips DESC
            ");

            $this->warehouseComparison = collect($data)->map(fn($d) => (array) $d)->toArray();
        } catch (\Exception $e) {
            $this->warehouseComparison = [];
        }
    }

    /**
     * Load delivery metrics
     */
    protected function loadDeliveryMetrics(): void
    {
        try {
            $areaCondition = $this->selectedArea ? "AND rec_areacode = '{$this->selectedArea}'" : "";
            
            $metrics = DB::connection('sqlsrv_tgu')->selectOne("
                SELECT 
                    COUNT(*) as total_trips,
                    SUM(CASE WHEN Dpch_status = 'Close' THEN 1 ELSE 0 END) as completed_trips,
                    SUM(ISNULL(Dpch_dispach_inv_total, 0)) as total_invoices,
                    SUM(ISNULL(Dpch_dispach_inv_cash, 0)) as cash_invoices,
                    SUM(ISNULL(Dpch_dispach_inv_cancel, 0)) as cancel_invoices,
                    SUM(ISNULL(Dpch_dispach_inv_partial, 0)) as partial_invoices,
                    SUM(ISNULL(Dpch_dispach_inv_reschedule, 0)) as reschedule_invoices,
                    AVG(CAST(ISNULL(Dpch_dispach_inv_total, 0) as float)) as avg_invoices_per_trip,
                    AVG(CAST(Dpch_value as float)) as avg_trip_value,
                    COUNT(DISTINCT Dpcth_Vhcl_code) as unique_vehicles,
                    COUNT(DISTINCT Dpcth_Drv_code) as unique_drivers
                FROM TGU_dispatch_main WITH (NOLOCK)
                WHERE rec_datecreated >= DATEADD(day, -30, GETDATE())
                    AND rec_status = '1'
                    {$areaCondition}
            ");

            $completionRate = $metrics->total_trips > 0 
                ? round(($metrics->completed_trips / $metrics->total_trips) * 100, 1) 
                : 0;
            
            $cancelRate = $metrics->total_invoices > 0 
                ? round(($metrics->cancel_invoices / $metrics->total_invoices) * 100, 1) 
                : 0;

            $this->deliveryMetrics = [
                'total_trips' => $metrics->total_trips ?? 0,
                'completion_rate' => $completionRate,
                'total_invoices' => $metrics->total_invoices ?? 0,
                'cash_invoices' => $metrics->cash_invoices ?? 0,
                'cancel_invoices' => $metrics->cancel_invoices ?? 0,
                'cancel_rate' => $cancelRate,
                'partial_invoices' => $metrics->partial_invoices ?? 0,
                'reschedule_invoices' => $metrics->reschedule_invoices ?? 0,
                'avg_invoices_per_trip' => round($metrics->avg_invoices_per_trip ?? 0, 1),
                'avg_trip_value' => $metrics->avg_trip_value ?? 0,
                'unique_vehicles' => $metrics->unique_vehicles ?? 0,
                'unique_drivers' => $metrics->unique_drivers ?? 0,
            ];
        } catch (\Exception $e) {
            $this->deliveryMetrics = [];
        }
    }

    /**
     * Load dispatch type distribution
     */
    protected function loadTypeDistribution(): void
    {
        try {
            $areaCondition = $this->selectedArea ? "AND rec_areacode = '{$this->selectedArea}'" : "";
            
            $data = DB::connection('sqlsrv_tgu')->select("
                SELECT 
                    ISNULL(Dpch_type, 'Unknown') as type,
                    COUNT(*) as count,
                    SUM(CAST(Dpch_value as decimal(18,2))) as total_value
                FROM TGU_dispatch_main WITH (NOLOCK)
                WHERE rec_datecreated >= DATEADD(day, -30, GETDATE())
                    AND rec_status = '1'
                    {$areaCondition}
                GROUP BY Dpch_type
                ORDER BY count DESC
            ");

            $this->typeDistribution = collect($data)->map(fn($d) => (array) $d)->toArray();
        } catch (\Exception $e) {
            $this->typeDistribution = [];
        }
    }

    /**
     * Called when area filter changes
     */
    public function updatedSelectedArea(): void
    {
        $this->loadDashboardData();
    }

    /**
     * Called when date filter changes
     */
    public function updatedSelectedDate(): void
    {
        $this->loadDashboardData();
    }

    /**
     * Refresh dashboard data
     */
    public function refreshData(): void
    {
        $this->loadDashboardData();
    }
}
