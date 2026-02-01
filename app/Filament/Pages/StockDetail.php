<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Services\DirectStockQueryService;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\DB;

class StockDetail extends Page
{
    protected string $view = 'filament.pages.stock-detail';
    protected static ?string $slug = 'stock-detail';
    protected static bool $shouldRegisterNavigation = false;
    protected Width|string|null $maxContentWidth = Width::Full;
    
    public ?string $sku = null;
    public ?string $area = null;
    public ?object $stockData = null;
    public ?object $product = null;
    
    public function mount(): void
    {
        $this->sku = request()->query('sku');
        $this->area = request()->query('area');
        
        if (!$this->sku || !$this->area) {
            abort(404);
        }
        
        $this->loadStockData();
    }
    
    protected function loadStockData(): void
    {
        // Get stock data from RCM (exclude Transit location)
        $result = DB::connection('sqlsrv_tgu')
            ->selectOne("
                SELECT 
                    sub.ms_product_business_order_code as product_code,
                    sub.rec_areacode as area_code,
                    MAX(sub.rec_comcode) as area_name,
                    SUM(sub.Stock_akhir) as current_stock,
                    COUNT(DISTINCT sub.ms_rack_code) as rack_count,
                    MAX(sub.rec_dateupdate) as last_updated
                FROM (
                    SELECT
                        rack.ms_product_business_order_code,
                        rack.rec_areacode,
                        rack.rec_comcode,
                        rack.ms_rack_code,
                        rack.Stock_akhir,
                        rack.rec_dateupdate,
                        ROW_NUMBER() OVER (
                            PARTITION BY rack.ms_product_business_order_code, rack.rec_areacode, rack.ms_rack_code
                            ORDER BY rack.rec_dateupdate DESC
                        ) AS RN
                    FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                    WHERE rack.rec_status = '1'
                      AND rack.ms_product_business_order_code = ?
                      AND rack.rec_areacode = ?
                      AND rack.ms_rack_code NOT LIKE '%Transit%'
                ) sub
                WHERE sub.RN = 1 AND sub.Stock_akhir > 0
                GROUP BY sub.ms_product_business_order_code, sub.rec_areacode
            ", [$this->sku, $this->area]);
            
        $this->stockData = $result;
        
        // Get product info from local DB
        $this->product = Product::where('sku_code', $this->sku)->first();
    }
    
    public function getTitle(): string
    {
        return 'Detail Stock: ' . ($this->sku ?? '-');
    }
    
    public function getBreadcrumbs(): array
    {
        return [
            route('filament.admin.pages.stock-realtime') => 'Stock Realtime',
            '#' => 'Detail',
        ];
    }
    
    public function getRecentMovements(): \Illuminate\Support\Collection
    {
        $service = new DirectStockQueryService();
        return $service->getRecentMovements($this->sku, $this->area, 50);
    }
}
