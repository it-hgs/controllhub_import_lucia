<?php

namespace App\Filament\Widgets\Analytics;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;

class TopProductsWidget extends Widget
{
    protected int|string|array $columnSpan = 1;

    protected string $view = 'filament.widgets.analytics.top-products-widget';

    #[Computed]
    public function products(): array
    {
        try {
            // Query dengan JOIN ke tgu_ms_product_Business untuk mendapatkan SKU_description
            return DB::connection('sqlsrv_tgu')
                ->table('TGU_tr_ordertake_sales_h as h')
                ->join('TGU_tr_ordertake_sales_d as d', 'h.order_code_h', '=', 'd.order_code_h')
                ->join('TGU_tr_ordertake_prod_d as p', 'd.order_code_d', '=', 'p.order_code_d')
                ->leftJoin('tgu_ms_product_Business as pb', 'p.order_prod_code', '=', 'pb.SKU_Business')
                ->select([
                    'p.order_prod_code as product_code',
                ])
                // Fallback: order_ms_prod -> SKU_description -> "SKU-code"
                ->selectRaw("COALESCE(NULLIF(p.order_ms_prod, ''), pb.SKU_description, CONCAT('SKU-', p.order_prod_code)) as product_name")
                ->selectRaw('SUM(p.order_qty_pcs) as total_qty')
                ->selectRaw('SUM(p.order_total_value_after_disc_ppn) as total_sales')
                ->whereRaw('h.so_date >= DATEADD(day, -90, GETDATE())')
                ->groupByRaw("p.order_prod_code, COALESCE(NULLIF(p.order_ms_prod, ''), pb.SKU_description, CONCAT('SKU-', p.order_prod_code))")
                ->orderByRaw('SUM(p.order_total_value_after_disc_ppn) DESC')
                ->limit(10)
                ->get()
                ->toArray();
        } catch (\Throwable $e) {
            \Log::error('TopProductsWidget Error: ' . $e->getMessage());
            return [];
        }
    }
}


