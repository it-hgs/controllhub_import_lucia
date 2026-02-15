<?php

namespace App\Filament\Pages;

use App\Services\DirectStockQueryService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use UnitEnum;

class SkuTracking extends Page implements HasForms
{
    use InteractsWithForms;
    
    protected string $view = 'filament.pages.sku-tracking';
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;
    protected static ?string $navigationLabel = 'SKU Tracking';
    protected static ?string $title = 'SKU Movement Tracking';
    protected static ?string $slug = 'sku-tracking';
    protected static string|UnitEnum|null $navigationGroup = 'Warehouse';
    protected static ?int $navigationSort = 3;
    protected Width|string|null $maxContentWidth = Width::Full;
    
    public ?string $sku = null;
    public ?string $areaFilter = null;
    public ?string $startDate = null;
    public ?string $endDate = null;
    public ?string $periodPreset = 'week';
    
    public function mount(): void
    {
        // Set default period to last 7 days
        $this->periodPreset = 'week';
        $this->applyPreset();
        
        // Check if SKU passed from URL  
        if (request()->query('sku')) {
            $this->sku = request()->query('sku');
        }
        
        if (request()->query('area')) {
            $this->areaFilter = request()->query('area');
        }
    }
    
    public function form(Schema $schema): Schema
    {
        $service = new DirectStockQueryService();
        $areas = $service->getAreaList();
        
        $areaOptions = $areas->mapWithKeys(fn($item) => [
            $item->area_code => $item->area_name . ' (' . $item->area_code . ')'
        ])->toArray();
        
        return $schema
            ->columns(3)
            ->components([
                TextInput::make('sku')
                    ->label('Kode SKU')
                    ->placeholder('Masukkan kode SKU...')
                    ->required()
                    ->live(onBlur: true),
                    
                Select::make('areaFilter')
                    ->label('Area/Gudang')
                    ->placeholder('-- Semua Area --')
                    ->options($areaOptions)
                    ->searchable()
                    ->preload()
                    ->native(false)
                    ->live(),
                    
                Select::make('periodPreset')
                    ->label('Periode')
                    ->options([
                        'today' => 'Hari Ini',
                        'week' => '7 Hari Terakhir',
                        'month' => '30 Hari Terakhir',
                        '3month' => '3 Bulan Terakhir',
                        'year' => '1 Tahun Terakhir',
                        'custom' => 'Custom Range',
                    ])
                    ->default('week')
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(fn() => $this->applyPreset()),
                    
                DatePicker::make('startDate')
                    ->label('Dari Tanggal')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->visible(fn() => $this->periodPreset === 'custom')
                    ->live(),
                    
                DatePicker::make('endDate')
                    ->label('Sampai Tanggal')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->visible(fn() => $this->periodPreset === 'custom')
                    ->live(),
            ]);
    }
    
    public function applyPreset(): void
    {
        $today = Carbon::today();
        
        switch ($this->periodPreset) {
            case 'today':
                $this->startDate = $today->format('Y-m-d');
                $this->endDate = $today->format('Y-m-d');
                break;
            case 'week':
                $this->startDate = $today->copy()->subDays(6)->format('Y-m-d');
                $this->endDate = $today->format('Y-m-d');
                break;
            case 'month':
                $this->startDate = $today->copy()->subDays(29)->format('Y-m-d');
                $this->endDate = $today->format('Y-m-d');
                break;
            case '3month':
                $this->startDate = $today->copy()->subMonths(3)->format('Y-m-d');
                $this->endDate = $today->format('Y-m-d');
                break;
            case 'year':
                $this->startDate = $today->copy()->subYear()->format('Y-m-d');
                $this->endDate = $today->format('Y-m-d');
                break;
            case 'custom':
                // Keep existing dates for custom
                break;
        }
    }
    
    /**
     * Get movement summary totals
     */
    public function getSummary(): ?object
    {
        if (!$this->sku) {
            return null;
        }
        
        $service = new DirectStockQueryService();
        return $service->getSkuMovementSummary(
            $this->sku,
            $this->areaFilter,
            $this->startDate,
            $this->endDate
        );
    }
    
    /**
     * Get daily movement tracking data
     */
    public function getTrackingData(): Collection
    {
        if (!$this->sku) {
            return collect();
        }
        
        $service = new DirectStockQueryService();
        return $service->getSkuMovementTracking(
            $this->sku,
            $this->areaFilter,
            $this->startDate,
            $this->endDate
        );
    }
    
    /**
     * Get movement detail transactions
     */
    public function getDetailData(): Collection
    {
        if (!$this->sku) {
            return collect();
        }
        
        $service = new DirectStockQueryService();
        return $service->getSkuMovementDetail(
            $this->sku,
            $this->areaFilter,
            $this->startDate,
            $this->endDate,
            200
        );
    }
    
    /**
     * Get product name
     */
    public function getProductName(): ?string
    {
        if (!$this->sku) {
            return null;
        }
        
        $service = new DirectStockQueryService();
        return $service->getProductName($this->sku);
    }
    
    /**
     * Get area name
     */
    public function getAreaName(): ?string
    {
        if (!$this->areaFilter) {
            return 'Semua Area';
        }
        
        $service = new DirectStockQueryService();
        $areas = $service->getAreaList();
        
        return $areas->firstWhere('area_code', $this->areaFilter)?->area_name ?? $this->areaFilter;
    }
    
    /**
     * Get chart data for visualization  
     */
    public function getChartData(): array
    {
        $tracking = $this->getTrackingData();
        
        if ($tracking->isEmpty()) {
            return ['labels' => [], 'in' => [], 'out' => []];
        }
        
        $sorted = $tracking->sortBy('movement_date');
        
        return [
            'labels' => $sorted->pluck('movement_date')->map(fn($d) => Carbon::parse($d)->format('d/m'))->values()->toArray(),
            'in' => $sorted->pluck('total_in')->values()->toArray(),
            'out' => $sorted->pluck('total_out')->values()->toArray(),
        ];
    }
}
