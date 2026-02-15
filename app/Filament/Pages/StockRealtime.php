<?php

namespace App\Filament\Pages;

use App\Services\DirectStockQueryService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use UnitEnum;

class StockRealtime extends Page
{
    use WithPagination;
    
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cube';
    protected static ?string $navigationLabel = 'Stock Realtime';
    protected static ?string $title = 'Stock Realtime dari RCM';
    protected static string|UnitEnum|null $navigationGroup = 'Warehouse';
    protected static ?int $navigationSort = 1;
    
    protected string $view = 'filament.pages.stock-realtime';
    protected Width|string|null $maxContentWidth = Width::Full;
    
    #[Url]
    public ?string $areaFilter = null;
    
    #[Url]
    public string $searchSku = '';
    
    #[Url]
    public int $perPage = 25;
    
    public function getStockData(): ?LengthAwarePaginator
    {
        // Require area filter to prevent full table scan (5.7M+ rows)
        if (empty($this->areaFilter)) {
            return null;
        }
        
        $service = new DirectStockQueryService();
        
        $page = $this->getPage();
        $offset = ($page - 1) * $this->perPage;
        
        $records = $service->getAllStockSummaries(
            $this->areaFilter,
            $this->searchSku ?: null,
            $this->perPage,
            $offset
        );
        
        $total = $service->countStockSummaries($this->areaFilter, $this->searchSku ?: null);
        
        return new LengthAwarePaginator(
            $records,
            $total,
            $this->perPage,
            $page,
            ['path' => request()->url()]
        );
    }
    
    /**
     * Check if area is selected (required for performance)
     */
    public function isAreaSelected(): bool
    {
        return !empty($this->areaFilter);
    }
    
    public function getAreaOptions(): array
    {
        $service = new DirectStockQueryService();
        $areas = $service->getAreaList();
        
        return $areas->pluck('area_name', 'area_code')->toArray();
    }
    
    public function updatedAreaFilter(): void
    {
        $this->resetPage();
    }
    
    public function updatedSearchSku(): void
    {
        $this->resetPage();
    }
    
    public function updatedPerPage(): void
    {
        $this->resetPage();
    }
    
    public function resetFilters(): void
    {
        $this->areaFilter = null;
        $this->searchSku = '';
        $this->perPage = 25;
        $this->resetPage();
    }
    
    public function viewDetail(string $sku, string $areaCode): void
    {
        $this->redirect(route('filament.admin.pages.stock-detail', [
            'sku' => $sku,
            'area' => $areaCode,
        ]));
    }
    
    public function viewRackDetail(string $sku, string $areaCode): void
    {
        $this->redirect(route('filament.admin.pages.stock-rack-detail', [
            'sku' => $sku,
            'area' => $areaCode,
        ]));
    }
}
