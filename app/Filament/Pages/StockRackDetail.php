<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Services\DirectStockQueryService;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Collection;

class StockRackDetail extends Page implements HasForms
{
    use InteractsWithForms;
    
    protected string $view = 'filament.pages.stock-rack-detail';
    protected static ?string $slug = 'stock-rack-detail';
    protected static bool $shouldRegisterNavigation = false;
    protected Width|string|null $maxContentWidth = Width::Full;
    
    public ?string $sku = null;
    public ?string $area = null;
    public ?object $product = null;
    public ?string $selectedBisnis = null;
    
    public function mount(): void
    {
        $this->sku = request()->query('sku');
        $this->area = request()->query('area');
        
        if (!$this->sku || !$this->area) {
            abort(404);
        }
        
        // Get product info from local DB
        $this->product = Product::where('sku_code', $this->sku)->first();
    }
    
    public function getTitle(): string
    {
        return 'Stock per Rack & Unit Bisnis: ' . ($this->sku ?? '-');
    }
    
    public function getBreadcrumbs(): array
    {
        return [
            route('filament.admin.pages.stock-realtime') => 'Stock Realtime',
            route('filament.admin.pages.stock-detail', ['sku' => $this->sku, 'area' => $this->area]) => 'Detail Stock',
            '#' => 'Stock per Rack',
        ];
    }
    
    public function form(Schema $schema): Schema
    {
        $options = $this->getAvailableBisnis()
            ->mapWithKeys(fn($item) => [
                $item->bisnis_code => $item->bisnis_code . ' (' . number_format($item->total_stock, 0, ',', '.') . ')'
            ])
            ->toArray();
            
        return $schema
            ->components([
                Select::make('selectedBisnis')
                    ->label('Filter Unit Bisnis')
                    ->placeholder('-- Semua Unit Bisnis --')
                    ->options($options)
                    ->live()
                    ->native(false)
                    ->searchable()
                    ->preload(),
            ]);
    }
    
    public function resetFilter(): void
    {
        $this->selectedBisnis = null;
    }
    
    /**
     * Get stock detail per rack per unit bisnis
     */
    public function getRackStockData(): Collection
    {
        $service = new DirectStockQueryService();
        $data = $service->getStockByRackAndBisnis($this->sku, $this->area);
        
        // Filter by selected bisnis if set
        if ($this->selectedBisnis) {
            $data = $data->filter(fn($item) => $item->bisnis_code === $this->selectedBisnis);
        }
        
        return $data;
    }
    
    /**
     * Get summary by unit bisnis
     */
    public function getBisnisSummary(): Collection
    {
        $service = new DirectStockQueryService();
        $data = $service->getStockSummaryByBisnis($this->sku, $this->area);
        
        // Filter by selected bisnis if set
        if ($this->selectedBisnis) {
            $data = $data->filter(fn($item) => $item->bisnis_code === $this->selectedBisnis);
        }
        
        return $data;
    }
    
    /**
     * Get list of available unit bisnis for filter dropdown
     */
    public function getAvailableBisnis(): Collection
    {
        $service = new DirectStockQueryService();
        return $service->getStockSummaryByBisnis($this->sku, $this->area);
    }
    
    /**
     * Get total stock across all unit bisnis
     */
    public function getTotalStock(): int
    {
        return $this->getBisnisSummary()->sum('total_stock');
    }
    
    /**
     * Get area name
     */
    public function getAreaName(): string
    {
        $service = new DirectStockQueryService();
        $areas = $service->getAreaList();
        
        return $areas->firstWhere('area_code', $this->area)?->area_name ?? $this->area;
    }
}
