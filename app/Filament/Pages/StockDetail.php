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
        // Query matches Stock Realtime logic for consistency
        $result = DB::connection('sqlsrv_tgu')
            ->selectOne("
                SELECT 
                    product_code,
                    area_code,
                    MAX(area_name) as area_name,
                    SUM(Stock_akhir) as current_stock,
                    COUNT(DISTINCT rack_code) as rack_count,
                    MAX(last_updated) as last_updated
                FROM (
                    SELECT 
                        racksku.ms_product_business_order_code as product_code,
                        racksku.rec_areacode as area_code,
                        racksku.rec_comcode as area_name,
                        racksku.ms_rack_code as rack_code,
                        racksku.Stock_akhir,
                        racksku.rec_dateupdate as last_updated
                    FROM (
                        SELECT
                            rack.ms_rack_code,
                            rack.ms_product_business_code,
                            rack.ms_product_business_order_code,
                            rack.ms_product_code,
                            rack.rec_areacode,
                            rack.rec_comcode,
                            rack.Stock_akhir,
                            rack.rec_dateupdate,
                            ROW_NUMBER() OVER (
                                PARTITION BY rack.ms_product_business_code, rack.ms_product_business_order_code, rack.ms_product_code, rack.ms_rack_code
                                ORDER BY rack.rec_dateupdate DESC
                            ) AS RN
                        FROM TGU_tr_inv_main_mutasi_rack rack WITH (NOLOCK)
                        WHERE rack.ms_product_business_order_code = ?
                          AND rack.rec_areacode = ?
                          AND rack.ms_rack_code != 'Transit'
                    ) racksku
                    INNER JOIN tgu_ms_rack_internal orackinternal 
                        ON racksku.ms_rack_code = orackinternal.rack_internal_code
                        AND orackinternal.rack_active != 0
                        AND orackinternal.rack_branch = ?
                    INNER JOIN (
                        SELECT 
                            SKU_Business,
                            SKU_default,
                            SKU_description,
                            ROW_NUMBER() OVER (PARTITION BY SKU_Business ORDER BY SKU_description) AS ProductRN
                        FROM tgu_ms_product_Business WITH (NOLOCK)
                    ) oproduct 
                        ON racksku.ms_product_business_code = oproduct.SKU_default
                        AND racksku.ms_product_business_order_code = oproduct.SKU_Business
                        AND oproduct.ProductRN = 1
                    WHERE racksku.RN = 1
                      AND racksku.Stock_akhir != 0
                ) rack_stock
                GROUP BY product_code, area_code
            ", [$this->sku, $this->area, $this->area]);
            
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
