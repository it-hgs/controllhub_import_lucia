<?php

namespace App\Filament\Pages;

use App\Models\InvoiceReadyH;
use App\Models\VendorSalesOrderDRejected;
use App\Models\VendorSalesOrderH;
use Carbon\Carbon;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Auth;

class VendorSoDashboard extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-chart-bar-square';
    protected static ?string $navigationLabel = 'Import Dashboard';
    protected static ?string $title = 'Vendor SO Import Dashboard';
    protected static string|\UnitEnum|null $navigationGroup = 'Vendor SO & Draft Ready';
    protected static ?int $navigationSort = -7;

    protected Width|string|null $maxContentWidth = Width::Full;

    protected string $view = 'filament.pages.vendor-so-dashboard';

    // Public Livewire properties
    public array $stats = [];
    public array $pipeline = [];
    public array $dailyImports = [];
    public array $recentValidations = [];
    public array $rejectionTypes = [];
    public array $topRejectedSkus = [];
    public array $topRejectedStores = [];
    public array $importSummary = [];
    public bool $isLoading = true;
    public ?string $filterDate = null;
    public ?string $filterDateEnd = null;

    public function mount(): void
    {
        $this->stats = [
            'total_imported' => 0, 'total_imported_value' => 0,
            'total_clean' => 0, 'total_pending' => 0,
            'total_ready' => 0, 'total_ready_value' => 0,
            'total_sent' => 0, 'total_sent_value' => 0,
            'total_rejected' => 0,
        ];
    }

    public function updatedFilterDate(): void
    {
        $this->isLoading = true;
        $this->loadDashboardData();
    }

    public function updatedFilterDateEnd(): void
    {
        $this->isLoading = true;
        $this->loadDashboardData();
    }

    public function clearDateFilter(): void
    {
        $this->filterDate = null;
        $this->filterDateEnd = null;
        $this->isLoading = true;
        $this->loadDashboardData();
    }

    private function getDateRange(): array
    {
        if ($this->filterDate && $this->filterDateEnd) {
            return [
                Carbon::parse($this->filterDate)->startOfDay(),
                Carbon::parse($this->filterDateEnd)->endOfDay(),
            ];
        }

        if ($this->filterDate) {
            $date = Carbon::parse($this->filterDate);
            return [$date->copy()->startOfDay(), $date->copy()->endOfDay()];
        }

        return [null, null];
    }

    private function applyDateFilter($query, string $column = 'created_at')
    {
        [$from, $to] = $this->getDateRange();
        if ($from && $to) {
            $query->whereBetween($column, [$from, $to]);
        }
        return $query;
    }

    public function loadDashboardData(): void
    {
        $userId = Auth::id();
        if (!$userId) return;

        $this->loadStats($userId);
        $this->loadPipeline();
        $this->loadDailyImports($userId);
        $this->loadRecentValidations($userId);
        $this->loadRejectionTypes();
        $this->loadTopRejectedSkus();
        $this->loadTopRejectedStores();
        $this->loadImportSummary($userId);

        $this->isLoading = false;
    }

    private function loadStats(int $userId): void
    {
        $baseQuery = fn () => $this->applyDateFilter(VendorSalesOrderH::where('user_id', $userId));

        $totalImported = $baseQuery()->count();
        $totalImportedValue = $baseQuery()->sum('net_value');

        $soSubquery = function ($q) use ($userId) {
            $q->select('sales_order_number')->from('vendor_sales_order_h')->where('user_id', $userId);
            [$from, $to] = $this->getDateRange();
            if ($from && $to) {
                $q->whereBetween('created_at', [$from, $to]);
            }
        };

        $totalReady = InvoiceReadyH::whereIn('vendor_so_code', $soSubquery)->count();
        $totalReadyValue = InvoiceReadyH::whereIn('vendor_so_code', $soSubquery)->sum('net_value');

        $totalSent = InvoiceReadyH::where('status', 'sent')->whereIn('vendor_so_code', $soSubquery)->count();
        $totalSentValue = InvoiceReadyH::where('status', 'sent')->whereIn('vendor_so_code', $soSubquery)->sum('net_value');

        $totalPending = $baseQuery()->where('invoice_status', 'PENDING')->count();

        $totalClean = $baseQuery()
            ->whereNotNull('rec_areacode')->whereNotNull('validated_at')
            ->where('invoice_status', 'PENDING')
            ->where(fn ($q) => $q->where('is_retailer_valid', '!=', false)->orWhereNull('is_retailer_valid'))
            ->where(fn ($q) => $q->where('is_sku_valid', '!=', false)->orWhereNull('is_sku_valid'))
            ->where(fn ($q) => $q->where('is_stock_sufficient', '!=', false)->orWhereNull('is_stock_sufficient'))
            ->where(fn ($q) => $q->where('is_duplicate', false)->orWhereNull('is_duplicate'))
            ->where('net_value', '>=', 55000)
            ->where(fn ($q) => $q->where('has_deprecated_sku', false)->orWhereNull('has_deprecated_sku'))
            ->where(fn ($q) => $q->where('has_gantungan', false)->orWhereNull('has_gantungan'))
            ->count();

        $totalRejected = VendorSalesOrderDRejected::count();

        $this->stats = [
            'total_imported' => $totalImported, 'total_imported_value' => $totalImportedValue,
            'total_clean' => $totalClean, 'total_pending' => $totalPending,
            'total_ready' => $totalReady, 'total_ready_value' => $totalReadyValue,
            'total_sent' => $totalSent, 'total_sent_value' => $totalSentValue,
            'total_rejected' => $totalRejected,
        ];
    }

    private function loadPipeline(): void
    {
        $hasIssue = max($this->stats['total_pending'] - $this->stats['total_clean'], 0);

        $this->pipeline = [
            ['label' => 'Imported', 'count' => $this->stats['total_imported'], 'bg' => 'bg-blue-50 dark:bg-blue-900/10', 'text' => 'text-blue-700 dark:text-blue-300', 'bold' => 'text-blue-600 dark:text-blue-400'],
            ['label' => 'Aman Dikirim', 'count' => $this->stats['total_clean'], 'bg' => 'bg-green-50 dark:bg-green-900/10', 'text' => 'text-green-700 dark:text-green-300', 'bold' => 'text-green-600 dark:text-green-400'],
            ['label' => 'Ada Masalah', 'count' => $hasIssue, 'bg' => 'bg-amber-50 dark:bg-amber-900/10', 'text' => 'text-amber-700 dark:text-amber-300', 'bold' => 'text-amber-600 dark:text-amber-400'],
            ['label' => 'Invoice Ready', 'count' => $this->stats['total_ready'], 'bg' => 'bg-purple-50 dark:bg-purple-900/10', 'text' => 'text-purple-700 dark:text-purple-300', 'bold' => 'text-purple-600 dark:text-purple-400'],
            ['label' => 'Terkirim RCM', 'count' => $this->stats['total_sent'], 'bg' => 'bg-cyan-50 dark:bg-cyan-900/10', 'text' => 'text-cyan-700 dark:text-cyan-300', 'bold' => 'text-cyan-600 dark:text-cyan-400'],
        ];
    }

    private function loadDailyImports(int $userId): void
    {
        $this->dailyImports = [];
        $anchorDate = $this->filterDate ? Carbon::parse($this->filterDate) : now();
        for ($i = 6; $i >= 0; $i--) {
            $date = $anchorDate->copy()->subDays($i);
            $count = VendorSalesOrderH::where('user_id', $userId)->whereDate('created_at', $date->toDateString())->count();
            $value = VendorSalesOrderH::where('user_id', $userId)->whereDate('created_at', $date->toDateString())->sum('net_value');
            $this->dailyImports[] = [
                'label' => $date->format('d M'),
                'short' => $date->format('d'),
                'count' => $count,
                'value' => round($value / 1000000, 1),
            ];
        }
    }

    private function loadRecentValidations(int $userId): void
    {
        $query = VendorSalesOrderH::where('user_id', $userId)
            ->whereNotNull('validated_at')
            ->orderByDesc('validated_at')
            ->take(8);
        $this->applyDateFilter($query);
        $recentSos = $query->get(['sales_order_number', 'retailer_name', 'validated_at', 'is_retailer_valid', 'is_sku_valid', 'is_stock_sufficient', 'is_duplicate', 'has_deprecated_sku', 'has_gantungan', 'net_value', 'rec_areacode']);

        $this->recentValidations = $recentSos->map(function ($so) {
            $isClean = $so->rec_areacode
                && ($so->is_retailer_valid !== false)
                && ($so->is_sku_valid !== false)
                && ($so->is_stock_sufficient !== false)
                && ($so->is_duplicate !== true)
                && ($so->net_value >= 55000)
                && ($so->has_deprecated_sku !== true)
                && ($so->has_gantungan !== true);

            $issues = [];
            if (!$so->rec_areacode) $issues[] = 'No Area';
            if ($so->is_retailer_valid === false) $issues[] = 'Toko Invalid';
            if ($so->is_sku_valid === false) $issues[] = 'SKU Invalid';
            if ($so->is_stock_sufficient === false) $issues[] = 'Stock Kurang';
            if ($so->is_duplicate === true) $issues[] = 'Duplicate';
            if ($so->has_deprecated_sku === true) $issues[] = 'Deprecated';
            if ($so->has_gantungan === true) $issues[] = 'Gantungan';
            if ($so->net_value < 55000) $issues[] = '< Rp55rb';

            return [
                'so_number' => $so->sales_order_number,
                'retailer' => $so->retailer_name ?? '-',
                'validated_at' => $so->validated_at?->diffForHumans(),
                'is_clean' => $isClean,
                'issues' => $issues,
            ];
        })->toArray();
    }

    private function loadRejectionTypes(): void
    {
        $query = VendorSalesOrderDRejected::selectRaw('rejection_type, COUNT(*) as total');
        $this->applyDateFilter($query);
        $types = $query->groupBy('rejection_type')->orderByDesc('total')->get();

        $labelMap = [
            'sku_invalid' => 'SKU Tidak Valid', 'sku_deprecated' => 'SKU Deprecated',
            'sku_duplicate' => 'SKU Duplicate', 'stock_insufficient' => 'Stock Kurang',
            'manual_reject' => 'Manual Reject',
        ];
        $dotMap = [
            'sku_invalid' => 'bg-red-400', 'sku_deprecated' => 'bg-amber-400',
            'sku_duplicate' => 'bg-yellow-400', 'stock_insufficient' => 'bg-blue-400',
            'manual_reject' => 'bg-gray-400',
        ];

        $this->rejectionTypes = $types->map(fn ($t) => [
            'label' => $labelMap[$t->rejection_type] ?? $t->rejection_type,
            'count' => $t->total,
            'dot' => $dotMap[$t->rejection_type] ?? 'bg-gray-400',
        ])->toArray();
    }

    private function loadTopRejectedSkus(): void
    {
        $query = VendorSalesOrderDRejected::selectRaw('stock_keeping_unit, product_name_from_master, COUNT(*) as total');
        $this->applyDateFilter($query);
        $topSkus = $query->groupBy('stock_keeping_unit', 'product_name_from_master')
            ->orderByDesc('total')->limit(5)->get();

        // Batch fetch SKU descriptions from RCM
        $skuCodes = $topSkus->pluck('stock_keeping_unit')->filter()->unique()->toArray();
        $skuDescriptions = [];
        
        if (!empty($skuCodes)) {
            try {
                $rcmSkus = \Illuminate\Support\Facades\DB::connection('sqlsrv_tgu')
                    ->table('tgu_ms_product_Business')
                    ->whereIn('SKU_Business', $skuCodes)
                    ->select(['SKU_Business', 'SKU_description'])
                    ->get();
                
                foreach ($rcmSkus as $rcmSku) {
                    $skuDescriptions[$rcmSku->SKU_Business] = $rcmSku->SKU_description;
                }
            } catch (\Exception $e) {
                // Fallback to product_name_from_master if RCM query fails
            }
        }

        $this->topRejectedSkus = $topSkus->map(fn ($s) => [
            'sku' => $s->stock_keeping_unit,
            'name' => $skuDescriptions[$s->stock_keeping_unit] 
                ?? $s->product_name_from_master 
                ?? $s->stock_keeping_unit,
            'count' => $s->total,
        ])->toArray();
    }

    private function loadTopRejectedStores(): void
    {
        $query = VendorSalesOrderDRejected::selectRaw('retailer_code, retailer_name, COUNT(*) as total')
            ->whereNotNull('retailer_code');
        $this->applyDateFilter($query);
        $this->topRejectedStores = $query->groupBy('retailer_code', 'retailer_name')
            ->orderByDesc('total')->limit(5)->get()
            ->map(fn ($s) => [
                'code' => $s->retailer_code,
                'name' => $s->retailer_name ?? $s->retailer_code,
                'count' => $s->total,
            ])->toArray();
    }

    private function loadImportSummary(int $userId): void
    {
        $cleanRate = $this->stats['total_pending'] > 0
            ? round(($this->stats['total_clean'] / $this->stats['total_pending']) * 100, 1)
            : 0;

        $latestQuery = VendorSalesOrderH::where('user_id', $userId)->orderByDesc('created_at');
        $this->applyDateFilter($latestQuery);
        $latest = $latestQuery->first(['created_at', 'preferred_unit_bisnis']);

        $this->importSummary = [
            'clean_rate' => $cleanRate,
            'total_so' => $this->stats['total_imported'],
            'total_value' => $this->stats['total_imported_value'],
            'pending' => $this->stats['total_pending'],
            'clean' => $this->stats['total_clean'],
            'rejected' => $this->stats['total_rejected'],
            'latest_import' => $latest?->created_at?->format('d/m/Y H:i'),
            'unit_bisnis' => $latest?->preferred_unit_bisnis ?? '-',
        ];
    }
}